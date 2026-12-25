# Humanity for Palestine – API (Laravel + MySQL)

هاد الـ API بدل Supabase. الواجهة (React) ما تغيّر فيها غير ملف واحد: `src/lib/supabase.ts`، صار يحكي مع هاد الـ API بنفس الأوامر اللي الصفحات بتستخدمها.

## شو فيه

| الجزء | الملف |
|---|---|
| الجداول الـ 12 | `database/migrations/2026_12_25_120000_create_site_tables.php` |
| مين بيقدر يقرأ ويكتب بكل جدول | `config/tables.php` |
| قراءة وإضافة وتعديل وحذف | `app/Http/Controllers/Api/TableController.php` (`/api/db/{table}`) |
| دخول الأدمن (Sanctum token) | `app/Http/Controllers/Api/AuthController.php` (`/api/auth/login`) |
| رفع الصور | `app/Http/Controllers/Api/StorageController.php` (بتنحفظ بـ `public/uploads/{bucket}/`) |

الحماية:
- الزوار بيقدروا يقرأوا المحتوى العام بس، ويبعتوا رسالة تواصل (الاسم، الإيميل، الجوال، الرسالة بس).
- الرسائل والمشتركين ما بيشوفهم غير الأدمن.
- أي إضافة أو تعديل أو حذف أو رفع صور بدّه دخول أدمن.
- الأدمن هو اللي اسمه بجدول `admin_users`، وما في تسجيل حسابات من الموقع.

## تشغيل على جهازك

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
# مع XAMPP: اعملي داتابيس humanity_db من phpMyAdmin، والـ .env جاهز (root بدون كلمة سر)
# على هوستنجر: غيّري DB_DATABASE و DB_USERNAME و DB_PASSWORD
php artisan migrate
php artisan admin:create your-email@example.org   # بيسألك عن كلمة السر
php artisan serve
```

وبالواجهة (مجلد المشروع الرئيسي) اعملي ملف `.env` فيه:

```
VITE_API_URL=http://localhost:8000/api
```

وبعدين `npm run dev`.

## نقل الداتا من Supabase

**الطريقة الأسهل: ملف JSON واحد** (فيه كل الجداول، مثلاً `{"projects": [...], "services": [...]}`):

1. حطي الملف بـ `backend/storage/app/import/supabase-export.json` (المجلد ما بينرفع على GitHub).
2. جربي أول بدون حفظ، وبعدين الاستيراد الفعلي:
   ```bash
   php artisan supabase:import-json --dry-run
   php artisan supabase:import-json
   ```
   بيطلعلك عدد الصفوف لكل جدول، وأي عمود ما إله مكان بـ MySQL. لو شغّلتيه مرتين ما بيكرر إشي: الصف الموجود بيتحدّث.

**أو ملفات CSV:** من Supabase **Table Editor** ← **Export to CSV** لكل جدول، وسمّي الملف باسم الجدول (`projects.csv`)، وحطيهم بنفس المجلد، وشغّلي `php artisan supabase:import-csv --dry-run` وبعدين بدون `--dry-run`.

**الصور:** هالأمر بينزّل كل صورة رابطها لسا على Supabase Storage، وبيحفظها بـ `public/uploads`، وبيغيّر الرابط بالداتا. لو صورة ما نزلت بيضل رابطها زي ما هو، وبتقدري تعيدي الأمر:
```bash
php artisan supabase:import-images --dry-run
php artisan supabase:import-images
```
لازم مشروع Supabase يضل شغّال لحد ما يخلص هاد الأمر.

**الأدمن:** `php artisan admin:create your-email@example.org`. حسابات Supabase القديمة ما بتنتقل.

**لما تنقلي الداتابيس من جهازك للسيرفر:** روابط الصور محفوظة وقدامها عنوان الـ API (`APP_URL`). غيّريه مرة وحدة على السيرفر:
```bash
php artisan uploads:change-url http://localhost:8000 https://api.your-domain.com
```

## الرفع على هوستنجر

الفكرة: الموقع على الدومين الرئيسي، والـ API على دومين فرعي، مثلاً `api.example.org`.

### الـ API
1. من hPanel: اعملي قاعدة MySQL (اسم القاعدة، المستخدم، كلمة السر).
2. اعملي دومين فرعي `api` واختاري PHP 8.2 أو أحدث (Laravel 12 بدّه 8.2).
3. ارفعي محتوى مجلد `backend` كله على مجلد الدومين الفرعي. ملف `.htaccess` اللي بأول المجلد بيوجّه كل الطلبات لـ `public/`، فملف `.env` والكود ما بينفتحوا من المتصفح.
4. إذا خطتك فيها SSH:
   ```bash
   composer install --no-dev --optimize-autoloader
   cp .env.example .env
   php artisan key:generate
   ```
   إذا ما في SSH: اعملي `composer install --no-dev` على جهازك، وارفعي مجلد `vendor` كمان.
5. بالـ `.env` على السيرفر:
   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://api.example.org
   CORS_ALLOWED_ORIGINS=https://example.org,https://www.example.org
   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_DATABASE=...
   DB_USERNAME=...
   DB_PASSWORD=...
   ```
6. ```bash
   php artisan migrate --force
   php artisan admin:create your-email@example.org
   php artisan config:cache
   php artisan route:cache
   ```
7. تأكدي إنه مجلدات `storage` و `bootstrap/cache` و `public/uploads` السيرفر بيقدر يكتب فيهم.
8. جربي: `https://api.example.org/api/db/services` لازم يرجّع JSON.

### الواجهة
1. بمجلد المشروع الرئيسي اعملي `.env.production`:
   ```
   VITE_API_URL=https://api.example.org/api
   ```
2. `npm install` وبعدين `npm run build`.
3. ارفعي محتوى مجلد `dist` على `public_html` تبع الدومين الرئيسي. ملف `.htaccess` (جاي من `public/`) بيخلي روابط مثل `/admin` و `/projects/...` تشتغل لما تعملي refresh.

## ملاحظات
- ما في تسجيل حسابات من الموقع. أي أدمن جديد بينعمل بـ `php artisan admin:create`.
- دخول الأدمن بيضل 7 أيام (`SANCTUM_TOKEN_MINUTES`).
- الصور المسموحة: jpg, jpeg, png, gif, webp, svg, avif, ico لحد 20MB.
