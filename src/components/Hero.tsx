import { useEffect, useRef, useState } from 'react';
import { ArrowLeft, ArrowRight } from 'lucide-react';

import { supabase } from '@/lib/supabase';

type HeroProps = {
  copy: any;
  language: 'ar' | 'en';
};

// Arabic text comes from the "tatreez thread" reference design,
// English text comes from copy.hero (see getText below).
const arText = {
  eyebrow: 'مبادرة إنسانية تطوعية غير ربحية',
  lineOne: 'نُغيث اليوم...',
  lineTwo: 'لنُمكّن الغد',
  description:
    'مبادرة إنسانية تطوعية غير ربحية تدعم أهل فلسطين، وبشكل خاص المتضررين في قطاع غزة، من خلال الاستجابة للاحتياجات العاجلة وبناء برامج مستدامة للتمكين والتعليم والصحة.',
  donate: 'تبرّع الآن',
  principles: 'تعرّف على مبادئنا',
  stats: ['أسرة وصلناها', 'طالب في برامج التعليم', 'مبادرة منفّذة'],
  tags: ['استجابة عاجلة', 'تعليم', 'صحة', 'تمكين'],
};

const enExtra = {
  stats: ['Families reached', 'Students in education programs', 'Initiatives delivered'],
  tags: ['Urgent response', 'Education', 'Health', 'Empowerment'],
};

// Numbers stay as placeholders until the real figures are provided.
const statValues = ['000+', '000', '000'];

// Parallax depth (px at the edge of the stage) for: arch, circle, blob.
const parallaxDepth = [10, -16, 20];

const photoBase =
  'absolute bg-[#7A8061] bg-no-repeat tz-pic';

const tagBase =
  'absolute rounded-[10px] px-[14px] py-2 text-sm font-semibold tz-tag';

export function Hero({ copy, language }: HeroProps) {
  const isRtl = language === 'ar';
  const Arrow = isRtl ? ArrowLeft : ArrowRight;

  const [heroImage, setHeroImage] = useState('');
  const picRefs = useRef<(HTMLDivElement | null)[]>([]);

  useEffect(() => {
    const loadHeroImage = async () => {
      const { data, error } = await supabase
        .from('site_settings')
        .select('value')
        .eq('key', 'hero_image_url')
        .maybeSingle();

      if (error) {
        console.error('LOAD HERO IMAGE ERROR:', error);
        return;
      }

      const savedImage = data?.value?.trim();

      if (savedImage) {
        setHeroImage(savedImage);
      }
    };

    loadHeroImage();
  }, []);

  const reducedMotion = () =>
    typeof window !== 'undefined' &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  const movePhotos = (x: number, y: number) => {
    picRefs.current.forEach((el, i) => {
      if (!el) return;
      el.style.transform = `translate(${(x * parallaxDepth[i]).toFixed(1)}px, ${(
        y * parallaxDepth[i]
      ).toFixed(1)}px)`;
    });
  };

  const handleMouseMove = (e: React.MouseEvent<HTMLDivElement>) => {
    if (reducedMotion()) return;

    const rect = e.currentTarget.getBoundingClientRect();
    const x = ((e.clientX - rect.left) / rect.width - 0.5) * 2;
    const y = ((e.clientY - rect.top) / rect.height - 0.5) * 2;

    movePhotos(x, y);
  };

  const handleMouseLeave = () => movePhotos(0, 0);

  const text = isRtl
    ? arText
    : {
        eyebrow: copy.hero.eyebrow,
        lineOne: copy.hero.lineOne,
        lineTwo: copy.hero.lineTwo,
        description: copy.hero.description,
        donate: copy.hero.donate,
        principles: copy.hero.services,
        stats: enExtra.stats,
        tags: enExtra.tags,
      };

  const photoImage = heroImage ? `url("${heroImage}")` : 'none';

  return (
    <section
      id="home"
      dir={isRtl ? 'rtl' : 'ltr'}
      className="relative box-border flex min-h-[760px] flex-wrap items-center gap-6 overflow-hidden bg-[#F3EFE5] px-[clamp(20px,5vw,72px)] pb-16 pt-12 font-['IBM_Plex_Sans_Arabic','Manrope',sans-serif] text-[#1F2A24]"
    >
      {/* Text column */}
      <div className="relative z-[2] min-w-0 flex-[1_1_440px]">
        <div className="tz-rise flex items-center gap-3 text-[15px] font-medium text-[#A84A3A]">
          <svg
            aria-hidden="true"
            width="54"
            height="10"
            viewBox="0 0 54 10"
            fill="none"
            stroke="#A84A3A"
            strokeWidth="1.6"
            strokeLinecap="round"
          >
            <path d="M2 2l6 6M8 2L2 8M16 2l6 6M22 2l-6 6M30 2l6 6M36 2l-6 6M44 2l6 6M50 2l-6 6" />
          </svg>
          <span>{text.eyebrow}</span>
        </div>

        <h1
          className="tz-rise mb-0 mt-[22px] text-[clamp(38px,7vw,92px)] font-bold leading-[1.08] tracking-[-0.01em] [animation-delay:.1s]"
        >
          <span className="block">{text.lineOne}</span>
          <span className="block text-[#A84A3A]">{text.lineTwo}</span>
        </h1>

        <svg
          aria-hidden="true"
          viewBox="0 0 520 28"
          preserveAspectRatio="none"
          className="mt-1.5 block h-7 w-[min(520px,100%)]"
        >
          <path
            className="tz-run"
            d="M518 14 C 470 2, 430 26, 380 14 S 290 2, 240 14 S 150 26, 100 14 S 30 4, 4 14"
            fill="none"
            stroke="#A84A3A"
            strokeWidth="2.4"
            strokeLinecap="round"
            strokeDasharray="12 9"
          />
        </svg>

        <p className="tz-rise mb-0 mt-[22px] max-w-[520px] text-lg leading-[1.8] text-[#56646A] [animation-delay:.22s]">
          {text.description}
        </p>

        <div className="tz-rise mt-[34px] flex flex-wrap gap-[14px] [animation-delay:.34s]">
          <a
            href="#support"
            className="inline-flex min-h-[52px] items-center gap-2.5 rounded-[14px] bg-[#A84A3A] px-7 text-base font-semibold text-[#F3EFE5] no-underline shadow-[0_10px_24px_-12px_rgba(168,74,58,0.8)] transition-colors hover:bg-[#8f3d2f]"
          >
            {text.donate}
            <Arrow size={18} strokeWidth={2} aria-hidden="true" />
          </a>

          <a
            href="#initiatives"
            className="inline-flex min-h-[52px] items-center rounded-[14px] border-[1.5px] border-solid border-[#1F2A24] px-[26px] text-base font-medium text-[#1F2A24] no-underline transition-colors hover:bg-[#1F2A24] hover:text-[#F3EFE5]"
          >
            {text.principles}
          </a>
        </div>

        <div className="mt-10 flex flex-wrap gap-x-9 gap-y-2.5 text-sm text-[#56646A]">
          {statValues.map((value, i) => (
            <div key={i}>
              <b className="block font-['Manrope',sans-serif] text-[28px] font-bold text-[#7A8061]">
                {value}
              </b>
              {text.stats[i]}
            </div>
          ))}
        </div>
      </div>

      {/* Visual column */}
      <div
        className="relative h-[480px] w-full min-w-0 max-w-[620px] flex-[1_1_460px] md:h-[600px]"
        onMouseMove={handleMouseMove}
        onMouseLeave={handleMouseLeave}
      >
        {/* Arch */}
        <div
          ref={(el) => (picRefs.current[0] = el)}
          className={`${photoBase} start-[4%] top-[8%] h-[70%] w-[52%] rounded-[999px_999px_20px_20px] bg-cover bg-center shadow-[0_30px_60px_-30px_rgba(31,42,36,0.6)]`}
          style={{ backgroundImage: photoImage }}
        />

        {/* Circle */}
        <div
          ref={(el) => (picRefs.current[1] = el)}
          className={`${photoBase} end-[4%] top-[3%] aspect-square w-[36%] rounded-full border-[6px] border-solid border-[#F3EFE5] outline-dashed outline-[1.5px] outline-offset-[6px] outline-[#A84A3A]`}
          style={{
            backgroundImage: photoImage,
            backgroundPosition: '88% 45%',
            backgroundSize: '260%',
          }}
        />

        {/* Free-form blob */}
        <div
          ref={(el) => (picRefs.current[2] = el)}
          className={`${photoBase} bottom-[5%] end-[8%] h-[28%] w-[42%] rounded-[58%_42%_52%_48%/46%_58%_42%_54%]`}
          style={{
            backgroundImage: photoImage,
            backgroundPosition: '20% 85%',
            backgroundSize: '220%',
          }}
        />

        {/* Red embroidery thread (self-drawing) */}
        <svg
          aria-hidden="true"
          viewBox="0 0 560 600"
          preserveAspectRatio="none"
          className={`pointer-events-none absolute inset-0 h-full w-full overflow-visible ${
            isRtl ? '' : '-scale-x-100'
          }`}
        >
          <path
            className="tz-thread"
            vectorEffect="non-scaling-stroke"
            d="M600 30 C 500 60, 440 0, 380 40 C 300 96, 210 10, 150 58 C 70 120, 50 230, 150 236 C 262 244, 310 330, 246 384 C 180 440, 334 468, 322 540 C 316 578, 278 590, 268 568"
            fill="none"
            stroke="#A84A3A"
            strokeWidth="2.6"
            strokeLinecap="round"
          />
        </svg>

        {/* Cross-stitch patch */}
        <svg
          aria-hidden="true"
          width="54"
          height="54"
          viewBox="0 0 54 54"
          fill="none"
          stroke="#A84A3A"
          strokeWidth="1.5"
          strokeLinecap="round"
          className="absolute bottom-[6%] start-[6%]"
        >
          <path d="M24 0L29 5M29 0L24 5M18 6L23 11M23 6L18 11M30 6L35 11M35 6L30 11M12 12L17 17M17 12L12 17M24 12L29 17M29 12L24 17M36 12L41 17M41 12L36 17M6 18L11 23M11 18L6 23M18 18L23 23M23 18L18 23M30 18L35 23M35 18L30 23M42 18L47 23M47 18L42 23M0 24L5 29M5 24L0 29M12 24L17 29M17 24L12 29M24 24L29 29M29 24L24 29M36 24L41 29M41 24L36 29M48 24L53 29M53 24L48 29M6 30L11 35M11 30L6 35M18 30L23 35M23 30L18 35M30 30L35 35M35 30L30 35M42 30L47 35M47 30L42 35M12 36L17 41M17 36L12 41M24 36L29 41M29 36L24 41M36 36L41 41M41 36L36 41M18 42L23 47M23 42L18 47M30 42L35 47M35 42L30 47M24 48L29 53M29 48L24 53" />
        </svg>

        {/* Floating tags */}
        <span
          className={`${tagBase} end-[34%] top-[2%] border-[1.5px] border-dashed border-[#A84A3A] bg-[#F3EFE5] [animation-delay:1.2s]`}
        >
          {text.tags[0]}
        </span>
        <span
          className={`${tagBase} start-0 top-[52%] bg-[#1F2A24] text-[#F3EFE5] [animation-delay:1.8s]`}
        >
          {text.tags[1]}
        </span>
        <span
          className={`${tagBase} end-0 top-[60%] border-[1.5px] border-dashed border-[#A84A3A] bg-[#F3EFE5] [animation-delay:2.3s]`}
        >
          {text.tags[2]}
        </span>
        <span
          className={`${tagBase} bottom-0 left-1/2 bg-[#7A8061] text-[#F3EFE5] [animation-delay:2.8s]`}
        >
          {text.tags[3]}
        </span>
      </div>

      {/* Cross-stitch row along the bottom edge */}
      <svg
        aria-hidden="true"
        className="absolute bottom-[14px] left-0 right-0 h-[14px] w-full"
      >
        <defs>
          <pattern id="tz-xrow" width="22" height="14" patternUnits="userSpaceOnUse">
            <path
              d="M5 3l8 8M13 3l-8 8"
              stroke="#A84A3A"
              strokeWidth="1.4"
              strokeLinecap="round"
              opacity=".55"
            />
          </pattern>
        </defs>
        <rect width="100%" height="14" fill="url(#tz-xrow)" />
      </svg>
    </section>
  );
}
