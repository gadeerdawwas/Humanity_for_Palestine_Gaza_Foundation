import { useEffect, useState } from 'react';

import { supabase, type Service } from '@/lib/supabase';

type AboutProps = {
  copy: any;
  language: 'ar' | 'en';
};

const stitchPath =
  'M24 0L29 5M29 0L24 5M18 6L23 11M23 6L18 11M30 6L35 11M35 6L30 11M12 12L17 17M17 12L12 17M24 12L29 17M29 12L24 17M36 12L41 17M41 12L36 17M6 18L11 23M11 18L6 23M18 18L23 23M23 18L18 23M30 18L35 23M35 18L30 23M42 18L47 23M47 18L42 23M0 24L5 29M5 24L0 29M12 24L17 29M17 24L12 29M24 24L29 29M29 24L24 29M36 24L41 29M41 24L36 29M48 24L53 29M53 24L48 29M6 30L11 35M11 30L6 35M18 30L23 35M23 30L18 35M30 30L35 35M35 30L30 35M42 30L47 35M47 30L42 35M12 36L17 41M17 36L12 41M24 36L29 41M29 36L24 41M36 36L41 41M41 36L36 41M18 42L23 47M23 42L18 47M30 42L35 47M35 42L30 47M24 48L29 53M29 48L24 53';

// Patch looks cycle by card position (not by services.accent_color).
const patchVariants = [
  {
    card: 'bg-[#FBF7EE] text-[#1F2A24] outline-[#A84A3A]',
    stroke: '#A84A3A',
    desc: 'text-[#56646A]',
  },
  {
    card: 'bg-[#FBF7EE] text-[#1F2A24] outline-[#7A8061]',
    stroke: '#7A8061',
    desc: 'text-[#56646A]',
  },
  {
    card: 'bg-[#1F2A24] text-[#F3EFE5] outline-[#F3EFE5]',
    stroke: '#F3EFE5',
    desc: 'text-[rgba(243,239,229,0.7)]',
  },
  {
    card: 'bg-[#FBF7EE] text-[#1F2A24] outline-[#A84A3A]',
    stroke: '#A84A3A',
    desc: 'text-[#56646A]',
  },
];

export function About({ copy, language }: AboutProps) {
  const isRtl = language === 'ar';

  const [settings, setSettings] = useState<Record<string, string>>({});
  const [services, setServices] = useState<Service[]>([]);

  useEffect(() => {
    const loadAbout = async () => {
      const { data, error } = await supabase
        .from('site_settings')
        .select('key,value')
        .in('key', [
          'about_title_ar',
          'about_title_en',
          'about_description_ar',
          'about_description_en',
        ]);

      if (error) {
        console.error('LOAD ABOUT ERROR:', error);
        return;
      }

      const map: Record<string, string> = {};

      (data || []).forEach((item: { key: string; value: string | null }) => {
        map[item.key] = item.value || '';
      });

      setSettings(map);
    };

    const loadServices = async () => {
      const { data, error } = await supabase
        .from('services')
        .select('*')
        .order('display_order', { ascending: true });

      if (error || !data) {
        console.error('LOAD ABOUT SERVICES ERROR:', error);
        setServices([]);
        return;
      }

      setServices(data as Service[]);
    };

    loadAbout();
    loadServices();
  }, []);

  const title =
    (isRtl ? settings.about_title_ar : settings.about_title_en) ||
    copy.about.title;

  const description =
    (isRtl
      ? settings.about_description_ar
      : settings.about_description_en) || copy.about.body;

  return (
    <section
      id="about"
      dir={isRtl ? 'rtl' : 'ltr'}
      className="relative box-border flex flex-wrap items-center gap-12 overflow-hidden bg-[#F3EFE5] px-[clamp(20px,5vw,72px)] py-[72px] font-['IBM_Plex_Sans_Arabic','Manrope',sans-serif] text-[#1F2A24] md:min-h-[720px]"
    >
      {/* Text column */}
      <div className="min-w-0 flex-[1_1_500px]">
        <svg
          aria-hidden="true"
          width="82"
          height="10"
          viewBox="0 0 82 10"
          fill="none"
          stroke="#A84A3A"
          strokeWidth="1.6"
          strokeLinecap="round"
        >
          <path d="M2 2l6 6M8 2L2 8M16 2l6 6M22 2l-6 6M30 2l6 6M36 2l-6 6M44 2l6 6M50 2l-6 6M58 2l6 6M64 2l-6 6M72 2l6 6M78 2l-6 6" />
        </svg>

        <h2 className="mb-0 mt-[18px] text-[clamp(44px,5.5vw,68px)] font-bold leading-[1.05]">
          {title}
        </h2>

        <p className="mb-0 mt-7 max-w-[620px] text-[clamp(17px,1.6vw,21px)] font-medium leading-[1.85]">
          {description}
        </p>

        <svg
          aria-hidden="true"
          viewBox="0 0 560 30"
          preserveAspectRatio="none"
          className={`mt-7 block h-[30px] w-[min(560px,100%)] ${
            isRtl ? '' : '-scale-x-100'
          }`}
        >
          <path
            d="M558 15 C 500 2, 460 28, 400 15 S 300 2, 240 15 S 140 28, 80 15 S 20 4, 2 15"
            fill="none"
            stroke="#A84A3A"
            strokeWidth="2.4"
            strokeLinecap="round"
            strokeDasharray="12 9"
            className="[animation:tz-stitch_2.6s_ease-out_both] motion-reduce:[animation:none]"
          />
        </svg>
      </div>

      {/* Patches: one per service, in display_order */}
      {services.length > 0 && (
        <div className="grid min-w-0 flex-[1_1_440px] grid-cols-1 gap-[18px] min-[420px]:grid-cols-2">
          {services.map((service, i) => {
            const variant = patchVariants[i % patchVariants.length];

            return (
              <article
                key={service.id}
                className={`relative box-border min-h-[168px] rounded-[18px] px-6 py-[26px] outline-dashed outline-[1.5px] -outline-offset-[10px] transition-[transform,box-shadow] duration-[400ms] ease-[cubic-bezier(0.3,1.5,0.5,1)] hover:-translate-y-1.5 hover:-rotate-[1.2deg] hover:shadow-[0_18px_30px_-18px_rgba(31,42,36,0.5)] motion-reduce:transition-none motion-reduce:hover:transform-none ${variant.card}`}
              >
                <svg
                  aria-hidden="true"
                  width="40"
                  height="40"
                  viewBox="0 0 54 54"
                  fill="none"
                  stroke={variant.stroke}
                  strokeWidth="2"
                  strokeLinecap="round"
                >
                  <path d={stitchPath} />
                </svg>

                <h3 className="mb-1.5 mt-4 text-[21px] font-bold">
                  {isRtl ? service.title_ar : service.title_en}
                </h3>

                <p
                  className={`m-0 text-sm leading-[1.6] ${variant.desc}`}
                >
                  {isRtl
                    ? service.description_ar
                    : service.description_en}
                </p>
              </article>
            );
          })}
        </div>
      )}
    </section>
  );
}
