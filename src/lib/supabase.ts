/*
 * Data client for the Laravel API (backend/ folder), which replaced Supabase.
 *
 * It keeps the same calls the pages already use, so no page had to change:
 *   supabase.from('projects').select('*').eq('id', id).single()
 *   supabase.storage.from('project-images').upload(path, file)
 *   supabase.auth.signInWithPassword({ email, password })
 *
 * Settings (in .env):
 *   VITE_API_URL      e.g. https://api.example.org/api
 *   VITE_UPLOADS_URL  optional, defaults to the API address + /uploads
 */

const API_URL = String(import.meta.env.VITE_API_URL || '/api').replace(/\/+$/, '');

const UPLOADS_URL = String(
  import.meta.env.VITE_UPLOADS_URL || `${API_URL.replace(/\/api$/, '')}/uploads`
).replace(/\/+$/, '');

const SESSION_KEY = 'hfp_admin_session';

/* ---------------- shared types ---------------- */

export type ApiError = {
  message: string;
  code?: string;
  status?: number;
};

// eslint-disable-next-line @typescript-eslint/no-explicit-any
type ApiResult<T = any> = {
  data: T;
  error: ApiError | null;
  count?: number | null;
};

type Session = {
  access_token: string;
  user: { id: string; email: string };
};

type AuthEvent = 'INITIAL_SESSION' | 'SIGNED_IN' | 'SIGNED_OUT';
type AuthListener = (event: AuthEvent, session: Session | null) => void;

/* ---------------- session storage ---------------- */

function readSession(): Session | null {
  try {
    const raw = localStorage.getItem(SESSION_KEY);
    return raw ? (JSON.parse(raw) as Session) : null;
  } catch {
    return null;
  }
}

function writeSession(session: Session | null) {
  try {
    if (session) localStorage.setItem(SESSION_KEY, JSON.stringify(session));
    else localStorage.removeItem(SESSION_KEY);
  } catch {
    /* private mode: the session lasts until the tab closes */
  }
}

const listeners = new Set<AuthListener>();

function emit(event: AuthEvent, session: Session | null) {
  listeners.forEach((listener) => {
    try {
      listener(event, session);
    } catch (err) {
      console.error('AUTH LISTENER ERROR:', err);
    }
  });
}

/* ---------------- HTTP ---------------- */

// eslint-disable-next-line @typescript-eslint/no-explicit-any
async function request<T = any>(
  method: string,
  path: string,
  options: { query?: URLSearchParams; body?: unknown; form?: FormData } = {}
): Promise<ApiResult<T>> {
  const session = readSession();
  const headers: Record<string, string> = { Accept: 'application/json' };

  if (session) headers.Authorization = `Bearer ${session.access_token}`;
  if (options.body !== undefined) headers['Content-Type'] = 'application/json';

  const query = options.query?.toString();
  const url = `${API_URL}${path}${query ? `?${query}` : ''}`;

  let response: Response;
  try {
    response = await fetch(url, {
      method,
      headers,
      body: options.form ?? (options.body !== undefined ? JSON.stringify(options.body) : undefined),
    });
  } catch (err) {
    return {
      data: null as T,
      error: { message: err instanceof Error ? err.message : 'Network error' },
    };
  }

  // eslint-disable-next-line @typescript-eslint/no-explicit-any
  let json: any = null;
  try {
    json = await response.json();
  } catch {
    json = null;
  }

  if (!response.ok) {
    // An expired or removed login: forget it so the admin is sent to the login page.
    if (response.status === 401 && session && path !== '/auth/login') {
      writeSession(null);
      emit('SIGNED_OUT', null);
    }

    return {
      data: null as T,
      error: {
        message: json?.error?.message || json?.message || `Request failed (${response.status})`,
        code: json?.error?.code,
        status: response.status,
      },
    };
  }

  return { data: json?.data ?? null, error: null, count: json?.count ?? null };
}

/* ---------------- tables ---------------- */

type Action = 'select' | 'insert' | 'update' | 'delete' | 'upsert';

class QueryBuilder implements PromiseLike<ApiResult> {
  private action: Action = 'select';
  private columns = '*';
  private countMode: 'exact' | null = null;
  private headOnly = false;
  private eqFilters: Record<string, unknown> = {};
  private inFilters: Record<string, unknown[]> = {};
  private orders: string[] = [];
  private limitValue: number | null = null;
  private offsetValue: number | null = null;
  private payload: unknown = null;
  private conflict: string | null = null;
  private wantRows = false;
  private singleMode: 'single' | 'maybe' | null = null;

  constructor(private table: string) {}

  select(columns = '*', options: { count?: 'exact'; head?: boolean } = {}) {
    if (this.action === 'select') {
      this.columns = columns;
      this.countMode = options.count ?? null;
      this.headOnly = !!options.head;
    } else {
      // .insert(...).select() / .update(...).select(): return the saved rows.
      this.wantRows = true;
    }
    return this;
  }

  insert(rows: unknown) {
    this.action = 'insert';
    this.payload = rows;
    return this;
  }

  upsert(rows: unknown, options: { onConflict?: string } = {}) {
    this.action = 'upsert';
    this.payload = rows;
    this.conflict = options.onConflict ?? 'id';
    return this;
  }

  update(values: unknown) {
    this.action = 'update';
    this.payload = values;
    return this;
  }

  delete() {
    this.action = 'delete';
    return this;
  }

  eq(column: string, value: unknown) {
    this.eqFilters[column] = value;
    return this;
  }

  in(column: string, values: unknown[]) {
    this.inFilters[column] = values;
    return this;
  }

  order(column: string, options: { ascending?: boolean } = {}) {
    this.orders.push(`${column}:${options.ascending === false ? 'desc' : 'asc'}`);
    return this;
  }

  limit(count: number) {
    this.limitValue = count;
    return this;
  }

  range(from: number, to: number) {
    this.offsetValue = from;
    this.limitValue = to - from + 1;
    return this;
  }

  single() {
    this.singleMode = 'single';
    return this;
  }

  maybeSingle() {
    this.singleMode = 'maybe';
    return this;
  }

  /** Filter values are JSON-encoded so true/false and numbers keep their type. */
  private filtersForBody() {
    const eq: Record<string, string> = {};
    const inList: Record<string, string> = {};
    Object.entries(this.eqFilters).forEach(([k, v]) => (eq[k] = JSON.stringify(v)));
    Object.entries(this.inFilters).forEach(([k, v]) => (inList[k] = JSON.stringify(v)));
    return { eq, in: inList };
  }

  private async run(): Promise<ApiResult> {
    const path = `/db/${encodeURIComponent(this.table)}`;
    let result: ApiResult;

    if (this.action === 'select') {
      const query = new URLSearchParams();
      if (this.columns && this.columns !== '*') query.set('select', this.columns.replace(/\s+/g, ''));
      Object.entries(this.eqFilters).forEach(([k, v]) => query.set(`eq[${k}]`, JSON.stringify(v)));
      Object.entries(this.inFilters).forEach(([k, v]) => query.set(`in[${k}]`, JSON.stringify(v)));
      if (this.orders.length) query.set('order', this.orders.join(','));
      if (this.limitValue !== null) query.set('limit', String(this.limitValue));
      if (this.offsetValue !== null) query.set('offset', String(this.offsetValue));
      if (this.countMode) query.set('count', this.countMode);
      if (this.headOnly) query.set('head', '1');
      result = await request('GET', path, { query });
    } else if (this.action === 'insert' || this.action === 'upsert') {
      result = await request('POST', path, {
        body: {
          rows: Array.isArray(this.payload) ? this.payload : [this.payload],
          on_conflict: this.action === 'upsert' ? this.conflict : null,
          returning: this.wantRows || this.singleMode !== null,
        },
      });
    } else if (this.action === 'update') {
      result = await request('PATCH', path, {
        body: {
          values: this.payload,
          ...this.filtersForBody(),
          returning: this.wantRows || this.singleMode !== null,
        },
      });
    } else {
      result = await request('DELETE', path, { body: this.filtersForBody() });
    }

    if (result.error || this.singleMode === null) return result;

    const rows = Array.isArray(result.data) ? result.data : [];
    if (rows.length === 1) return { ...result, data: rows[0] };
    if (rows.length === 0 && this.singleMode === 'maybe') return { ...result, data: null };

    return {
      data: null,
      error: {
        message: 'JSON object requested, multiple (or no) rows returned',
        code: 'PGRST116',
      },
      count: result.count,
    };
  }

  then<TResult1 = ApiResult, TResult2 = never>(
    onfulfilled?: ((value: ApiResult) => TResult1 | PromiseLike<TResult1>) | null,
    onrejected?: ((reason: unknown) => TResult2 | PromiseLike<TResult2>) | null
  ): PromiseLike<TResult1 | TResult2> {
    return this.run().then(onfulfilled, onrejected);
  }
}

/* ---------------- storage (image uploads) ---------------- */

function bucketClient(bucket: string) {
  return {
    async upload(
      path: string,
      file: File | Blob,
      options: { upsert?: boolean; contentType?: string; cacheControl?: string } = {}
    ) {
      const form = new FormData();
      form.append('path', path);
      form.append('file', file);
      if (options.upsert) form.append('upsert', '1');

      const result = await request<{ path: string; url: string }>(
        'POST',
        `/storage/${encodeURIComponent(bucket)}`,
        { form }
      );

      return result.error
        ? { data: null, error: result.error }
        : { data: { path: result.data.path, fullPath: `${bucket}/${result.data.path}` }, error: null };
    },

    getPublicUrl(path: string) {
      const clean = path.replace(/^\/+/, '');
      return { data: { publicUrl: `${UPLOADS_URL}/${bucket}/${clean}` } };
    },

    async remove(paths: string[]) {
      return request<string[]>('POST', `/storage/${encodeURIComponent(bucket)}/remove`, {
        body: { paths },
      });
    },
  };
}

/* ---------------- auth (admin login) ---------------- */

let checkedSession: Promise<Session | null> | null = null;

/** Confirm a saved login with the server once per page load. */
function validatedSession(): Promise<Session | null> {
  if (!readSession()) return Promise.resolve(null);

  if (!checkedSession) {
    checkedSession = request('GET', '/auth/me').then((result) => {
      // Drop the saved login if the server refused it; keep it if the server could not be reached.
      if (result.error?.status === 401) {
        writeSession(null);
        return null;
      }
      return readSession();
    });
  }

  return checkedSession;
}

const auth = {
  async signInWithPassword({ email, password }: { email: string; password: string }) {
    const result = await request<{ user: Session['user']; access_token: string }>('POST', '/auth/login', {
      body: { email, password },
    });

    if (result.error || !result.data) {
      return {
        data: { user: null, session: null },
        error: result.error ?? { message: 'Login failed' },
      };
    }

    const session: Session = { access_token: result.data.access_token, user: result.data.user };
    writeSession(session);
    checkedSession = Promise.resolve(session);
    emit('SIGNED_IN', session);

    return { data: { user: session.user, session }, error: null };
  },

  async getSession() {
    const session = await validatedSession();
    return { data: { session }, error: null };
  },

  onAuthStateChange(callback: AuthListener) {
    listeners.add(callback);
    validatedSession().then((session) => {
      if (listeners.has(callback)) callback('INITIAL_SESSION', session);
    });

    return {
      data: {
        subscription: {
          unsubscribe: () => {
            listeners.delete(callback);
          },
        },
      },
    };
  },

  async signOut() {
    if (readSession()) await request('POST', '/auth/logout');
    writeSession(null);
    checkedSession = Promise.resolve(null);
    emit('SIGNED_OUT', null);
    return { error: null };
  },
};

/* ---------------- the client ---------------- */

export const supabase = {
  from: (table: string) => new QueryBuilder(table),
  storage: { from: (bucket: string) => bucketClient(bucket) },
  auth,
};

/* ---------------- row types (unchanged) ---------------- */

export type ContactMessage = {
  id: string;
  name: string;
  email: string;
  phone: string | null;
  message: string;
  created_at: string;
  status: 'new' | 'read' | 'replied';
};

export type NewsletterSubscriber = {
  id: string;
  email: string;
  created_at: string;
};

export type Project = {
  id: string;
  title_ar: string;
  title_en: string;
  description_ar: string;
  description_en: string;
  category: 'women_child' | 'relief' | 'education' | 'health';
  status: 'ongoing' | 'completed';
  cover_image_url: string;
  display_order: number;
  created_at: string;
};

export type GalleryImage = {
  id: string;
  image_url: string;
  caption_ar: string | null;
  caption_en: string | null;
  display_order: number;
  created_at: string;
};

export type Service = {
  id: string;
  number: number;
  title_ar: string;
  title_en: string;
  description_ar: string;
  description_en: string;
  accent_color: string;
  icon_name: string;
  display_order: number;
};
