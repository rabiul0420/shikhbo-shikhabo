@extends('layouts.app', [
    'title' => __('site.home.seo_title', ['site_name' => site_name()]),
    'description' => __('site.home.seo_description', ['site_name' => site_name()]),
    'keywords' => __('site.home.seo_keywords', ['site_name' => site_name()]),
    'canonical' => route('home'),
    'robots' => 'index, follow',
])

@push('styles')
    <style>

        .home-hero {
            position: relative;
            overflow: hidden;
            min-height: 0;
            display: grid;
            align-items: center;
            color: #fff;
            background:
                radial-gradient(circle at 18% 20%, rgba(14, 165, 233, .45), transparent 36%),
                radial-gradient(circle at 82% 18%, rgba(52, 211, 153, .35), transparent 34%),
                linear-gradient(145deg, #0b1f3a 0%, #0f3d6e 42%, #065f46 100%);
        }

        .home-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background:
                linear-gradient(180deg, rgba(15, 23, 42, .18), rgba(15, 23, 42, .55)),
                url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            pointer-events: none;
        }

        .home-hero-orb {
            position: absolute;
            width: 420px;
            height: 420px;
            border-radius: 50%;
            filter: blur(10px);
            opacity: .35;
            animation: floatOrb 10s ease-in-out infinite;
        }

        .home-hero-orb.one {
            top: -120px;
            right: -80px;
            background: radial-gradient(circle, #0ea5e9, transparent 70%);
        }

        .home-hero-orb.two {
            bottom: -160px;
            left: -100px;
            background: radial-gradient(circle, #34d399, transparent 70%);
            animation-delay: -4s;
        }

        @keyframes floatOrb {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-18px) scale(1.05); }
        }

        .home-hero-inner {
            position: relative;
            z-index: 1;
            display: grid;
            grid-template-columns: minmax(0, 1.15fr) minmax(240px, .85fr);
            gap: 24px;
            align-items: center;
            padding: 36px 0 32px;
        }

        .home-hero-copy {
            display: grid;
            gap: 12px;
            animation: riseIn .7s ease both;
        }

        .home-brand-mark {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            width: fit-content;
        }

        .home-brand-mark img {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            box-shadow: 0 12px 28px rgba(0, 0, 0, .28);
        }

        .home-brand-mark strong {
            font-family: var(--font-display);
            font-size: clamp(22px, 3.2vw, 30px);
            line-height: 1.15;
            letter-spacing: -.02em;
        }

        .home-hero h1 {
            max-width: 16em;
            font-size: clamp(26px, 4.2vw, 40px);
            line-height: 1.2;
            color: #fff;
        }

        .home-hero p {
            max-width: 48ch;
            margin: 0;
            color: rgba(255, 255, 255, .86);
            font-size: 16px;
            line-height: 1.65;
        }

        .home-hero-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 4px;
        }

        .home-hero-actions .button {
            min-height: 44px;
            padding-inline: 18px;
        }

        .home-hero-actions .button.ghost {
            background: transparent;
            border-color: rgba(255, 255, 255, .35);
            color: #fff;
            box-shadow: none;
        }

        .home-hero-actions .button.ghost:hover {
            background: rgba(255, 255, 255, .1);
            border-color: #fff;
            color: #fff;
        }

        .home-hero-visual {
            position: relative;
            min-height: 0;
            animation: riseIn .9s ease both .12s;
        }

        .hero-video {
            position: relative;
            aspect-ratio: 16 / 9;
            width: 100%;
            overflow: hidden;
            border-radius: 20px;
            background: #0b1220;
            box-shadow: 0 24px 48px rgba(0, 0, 0, .35);
            border: 1px solid rgba(255, 255, 255, .16);
        }

        .hero-video iframe,
        .hero-video-thumb {
            display: block;
            width: 100%;
            height: 100%;
            border: 0;
            object-fit: cover;
        }

        .hero-video iframe {
            position: absolute;
            inset: 0;
        }

        .hero-video-trigger {
            position: relative;
            display: block;
            width: 100%;
            height: 100%;
            padding: 0;
            border: 0;
            cursor: pointer;
            background: transparent;
            color: inherit;
        }

        .hero-video-trigger:focus-visible {
            outline: 3px solid #7dd3fc;
            outline-offset: 3px;
        }

        .hero-video-play {
            position: absolute;
            inset: 0;
            display: grid;
            place-items: center;
            background: linear-gradient(180deg, rgba(0, 0, 0, .08), rgba(0, 0, 0, .42));
            transition: background .2s ease;
        }

        .hero-video-play svg {
            width: 72px;
            height: 72px;
            filter: drop-shadow(0 8px 16px rgba(0, 0, 0, .45));
            transition: transform .2s ease;
        }

        .hero-video-trigger:hover .hero-video-play,
        .hero-video-trigger:focus-visible .hero-video-play {
            background: linear-gradient(180deg, rgba(0, 0, 0, .04), rgba(0, 0, 0, .5));
        }

        .hero-video-trigger:hover .hero-video-play svg,
        .hero-video-trigger:focus-visible .hero-video-play svg {
            transform: scale(1.08);
        }

        @keyframes riseIn {
            from { opacity: 0; transform: translateY(18px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .home-section {
            padding: 52px 0;
        }

        .prize-opportunities { background: linear-gradient(180deg, #fffbeb, #fff); border-top: 1px solid #f3d995; border-bottom: 1px solid #f3d995; }
        .prize-opportunities .exam-card-class { color: #854d0e; font-size: 15px; line-height: 1.5; overflow-wrap: anywhere; }
        .prize-opportunities .section-intro { margin-bottom: 0; }
        .prize-opportunities .status-section-head { margin-bottom: 20px; }

        .home-section-alt {
            background:
                linear-gradient(180deg, rgba(14, 165, 233, .05), rgba(5, 150, 105, .05)),
                #ffffff;
        }

        .section-intro {
            display: grid;
            gap: 10px;
            max-width: 640px;
            margin-bottom: 34px;
        }

        .section-intro h2 {
            font-size: clamp(26px, 4vw, 36px);
        }

        .section-intro p {
            margin: 0;
            color: var(--muted);
            font-size: 16px;
        }

        .why-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
        }

        .why-item {
            display: grid;
            gap: 12px;
            padding: 8px 4px;
            animation: riseIn .6s ease both;
        }

        .why-item:nth-child(2) { animation-delay: .08s; }
        .why-item:nth-child(3) { animation-delay: .16s; }
        .why-item:nth-child(4) { animation-delay: .24s; }

        .why-icon {
            width: 48px;
            height: 48px;
            display: grid;
            place-items: center;
            border-radius: 14px;
            background: linear-gradient(135deg, rgba(14, 165, 233, .16), rgba(5, 150, 105, .16));
            color: var(--primary);
            font-family: var(--font-display);
            font-weight: 800;
            font-size: 18px;
        }

        .why-item h3 {
            margin: 0;
            font-family: var(--font-display);
            font-size: 18px;
        }

        .why-item p {
            margin: 0;
            color: var(--muted);
            font-size: 14px;
        }

        .exam-toolbar {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 28px;
            flex-wrap: wrap;
            padding: 22px 24px;
            border: 1px solid rgba(14, 165, 233, .18);
            border-radius: 22px;
            background:
                radial-gradient(circle at 10% 20%, rgba(14, 165, 233, .16), transparent 45%),
                radial-gradient(circle at 90% 80%, rgba(5, 150, 105, .14), transparent 42%),
                linear-gradient(135deg, #e0f2fe 0%, #ecfdf5 100%);
        }

        .exam-summary {
            display: grid;
            grid-template-columns: repeat(4, minmax(88px, 1fr));
            gap: 10px;
            min-width: min(100%, 420px);
        }

        .exam-summary-item {
            padding: 12px 14px;
            border: 1px solid var(--line);
            border-radius: 16px;
            background: rgba(255, 255, 255, .9);
        }

        .exam-summary-item strong {
            display: block;
            color: var(--text);
            font-family: var(--font-display);
            font-size: 24px;
            line-height: 1;
            margin-bottom: 5px;
        }

        .exam-summary-item span {
            color: var(--muted);
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .04em;

        }

        .class-exam-list { display: grid; gap: 28px; }

        .status-section { display: grid; gap: 14px; }

        .status-section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
        }

        .status-section h2 { font-size: 24px; }

        .class-section {
            border: 1px solid var(--line);
            border-radius: 22px;
            background: #ffffff;
            overflow: hidden;
            box-shadow: 0 8px 24px rgba(15, 23, 42, .04);
        }

        .class-section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 16px 18px;
            border-bottom: 1px solid #e8eef5;
            background:
                linear-gradient(90deg, rgba(14, 165, 233, .08), rgba(5, 150, 105, .06));
        }

        .class-title {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .class-mark {
            display: inline-grid;
            place-items: center;
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: linear-gradient(135deg, #0ea5e9, #059669);
            color: #ffffff;
            font-weight: 900;
        }

        .class-section h2 { font-size: 22px; }
        .class-section .muted { margin-bottom: 0; }
        .class-count { background: #eef6ff; color: #1d4ed8; }
        .status-running { background: #ecfdf5; color: #047857; }
        .status-upcoming { background: #eff6ff; color: #1d4ed8; }
        .status-expired { background: #fef2f2; color: #b91c1c; }

        .exam-card-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
            padding: 16px;
        }

        .class-section-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .class-section-footer {
            display: flex;
            justify-content: center;
            padding: 4px 16px 20px;
        }

        .button.class-view-all {
            min-height: 36px;
            padding: 8px 16px;
            border: 0;
            border-radius: 999px;
            background: linear-gradient(135deg, #0ea5e9, #059669);
            color: #fff;
            box-shadow: 0 10px 22px rgba(5, 150, 105, .22);
            white-space: normal;
            text-align: center;
        }

        .button.class-view-all:hover {
            background: linear-gradient(135deg, #0284c7, #047857);
            color: #fff;
            transform: translateY(-1px);
        }

        .exam-card {
            display: grid;
            gap: 14px;
            min-height: 210px;
            padding: 16px;
            border: 1px solid var(--line);
            border-radius: 18px;
            border-top: 4px solid #2563eb;
            background: #ffffff;
            transition: transform .18s ease, box-shadow .18s ease;
        }

        .exam-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 16px 30px rgba(37, 99, 235, .1);
        }

        .exam-card-head { display: grid; gap: 8px; }
        .exam-card h3 { margin: 0; font-size: 19px; line-height: 1.22; }
        .exam-meta {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }

        .exam-meta-item {
            padding: 10px;
            border: 1px solid #e1e7ee;
            border-radius: 12px;
            background: #f8fafc;
        }

        .exam-meta-item span {
            display: block;
            color: #6c757d;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .exam-meta-item strong {
            color: #1f2d3d;
            font-size: 14px;
        }

        .offer-tooltip {
            position: relative;
            cursor: help;
            border-color: #f59e0b;
            background: linear-gradient(135deg, rgba(255, 247, 237, .96), rgba(236, 253, 245, .96));
            box-shadow: inset 4px 0 0 #f59e0b;
            transition: border-color .16s ease, box-shadow .16s ease, transform .16s ease;
        }

        .offer-tooltip:hover,
        .offer-tooltip:focus {
            border-color: #d97706;
            box-shadow: inset 4px 0 0 #f59e0b, 0 12px 24px rgba(245, 158, 11, .18);
            transform: translateY(-1px);
        }

        .offer-tooltip > span { color: #9a3412; }

        .offer-tooltip > strong {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: #0f172a;
        }

        .offer-tooltip > strong::before {
            content: "{{ __('site.exam.gift') }}";
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 22px;
            padding: 3px 7px;
            border-radius: 999px;
            background: #f59e0b;
            color: #ffffff;
            font-size: 11px;
            line-height: 1;
        }

        .offer-tooltip-popover {
            position: absolute;
            left: 0;
            bottom: calc(100% + 10px);
            z-index: 20;
            display: grid;
            gap: 8px;
            width: min(260px, 80vw);
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 14px;
            background: #ffffff;
            box-shadow: 0 16px 34px rgba(15, 23, 42, .18);
            opacity: 0;
            pointer-events: none;
            transform: translateY(6px);
            transition: opacity .16s ease, transform .16s ease;
        }

        .offer-tooltip:hover .offer-tooltip-popover,
        .offer-tooltip:focus .offer-tooltip-popover,
        .offer-tooltip:focus-within .offer-tooltip-popover {
            opacity: 1;
            transform: translateY(0);
        }

        .offer-tooltip-popover::after {
            content: "";
            position: absolute;
            left: 18px;
            bottom: -7px;
            width: 12px;
            height: 12px;
            border-right: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
            background: #ffffff;
            transform: rotate(45deg);
        }

        .offer-tooltip-row {
            display: grid;
            grid-template-columns: 42px minmax(0, 1fr);
            gap: 8px;
            align-items: start;
        }

        .offer-tooltip-row span {
            display: inline-flex;
            justify-content: center;
            min-height: 24px;
            padding: 3px 7px;
            border-radius: 999px;
            background: #ecfdf5;
            color: #047857;
            font-size: 12px;
            font-weight: 900;
        }

        .offer-tooltip-row strong {
            color: #1f2d3d;
            font-size: 13px;
            line-height: 1.35;
        }

        .exam-card-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: auto;
        }


        .exam-card-actions .button,
        .exam-card-actions .pill {
            min-height: 26px;
            padding: 4px 9px;
            font-size: 12px;
            font-weight: 800;
            line-height: 1.2;
            box-shadow: none;
        }

        .exam-card-actions .button {
            min-width: 0;
            transform: none;
        }

        .exam-card-actions .button:hover {
            transform: none;

        }

        .empty-exam-panel {
            display: grid;
            gap: 10px;
            justify-items: start;
            padding: 28px;
            border: 1px dashed #b8c4d1;
            border-radius: 18px;
            background: #ffffff;
        }

        .site-carousel {
            position: relative;
            display: grid;
            gap: 16px;
        }

        .site-carousel-track {
            display: flex;
            gap: 16px;
            overflow-x: auto;
            scroll-snap-type: x mandatory;
            scroll-behavior: smooth;
            scrollbar-width: none;
            -ms-overflow-style: none;
            padding: 4px 2px 8px;
        }

        .site-carousel-track::-webkit-scrollbar { display: none; }

        .site-carousel-slide {
            flex: 0 0 100%;
            scroll-snap-align: start;
            min-width: 0;
        }

        .site-carousel-controls {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .site-carousel-btn {
            width: 42px;
            height: 42px;
            min-height: 42px;
            padding: 0;
            border: 0;
            border-radius: 50%;
            background: linear-gradient(135deg, #0ea5e9, #059669);
            color: #fff;
            box-shadow: 0 8px 18px rgba(37, 99, 235, .22);
            font-size: 18px;
            line-height: 1;
        }

        .site-carousel-btn:hover {
            background: linear-gradient(135deg, #0284c7, #047857);
            transform: translateY(-1px);
            color: #fff;
        }

        .site-carousel-btn:disabled {
            opacity: .45;
            cursor: default;
            transform: none;
            box-shadow: none;
        }

        .site-carousel-dots {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .site-carousel-dot {
            width: 9px;
            height: 9px;
            padding: 0;
            min-height: 0;
            border: 0;
            border-radius: 999px;
            background: #cbd5e1;
            box-shadow: none;
        }

        .site-carousel-dot.is-active {
            width: 22px;
            background: linear-gradient(135deg, #0ea5e9, #059669);
        }

        .testimonial {
            display: grid;
            gap: 18px;
            height: 100%;
            padding: 22px;
            border: 1px solid var(--line);
            border-radius: 20px;
            background: #fff;
            box-shadow: 0 10px 24px rgba(15, 23, 42, .05);
        }

        .testimonial blockquote {
            margin: 0;
            font-size: 16px;
            line-height: 1.7;
            color: var(--text);
        }

        .testimonial-author {
            display: grid;
            gap: 2px;
            margin-top: auto;
        }

        .testimonial-author strong {
            font-family: var(--font-display);
            font-size: 15px;
        }

        .testimonial-author span {
            color: var(--muted);
            font-size: 13px;
        }

        .faq-list {
            display: grid;
            gap: 10px;
            width: min(820px, 100%);
            margin-inline: auto;
        }

        #faq .section-intro {
            margin-inline: auto;
            text-align: center;
        }

        .faq-item {
            border: 1px solid var(--line);
            border-radius: 16px;
            background: #fff;
            overflow: hidden;
        }

        .faq-item summary {
            cursor: pointer;
            list-style: none;
            padding: 16px 18px;
            font-family: var(--font-display);
            font-weight: 700;
            font-size: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .faq-item summary::-webkit-details-marker { display: none; }

        .faq-item summary::after {
            content: "+";
            color: var(--primary);
            font-size: 22px;
            line-height: 1;
            font-weight: 500;
        }

        .faq-item[open] summary::after { content: "–"; }

        .faq-item p {
            margin: 0;
            padding: 0 18px 18px;
            color: var(--muted);
        }

        .gift-winners-section {
            display: grid;
            gap: 18px;
            margin-top: 36px;
            padding: clamp(16px, 3vw, 28px);
            border: 1px solid #e4b65e;
            border-top: 4px solid #d3982c;
            border-radius: 22px;
            background: linear-gradient(135deg, #fff1d1, #fffaf0 55%, #edf8f2);
            box-shadow: 0 10px 28px rgba(128, 87, 24, .10);
        }

        .gift-winners-section .eyebrow { color: #875014; }

        .gift-winners-section h2 {
            color: #392509;
            font-size: clamp(22px, 3vw, 28px);
        }

        .gift-winners-section .status-running {
            border: 1px solid #efcd87;
            background: #ffedbf;
            color: #6b3908;
        }

        .gift-winners-section .site-carousel-slide {
            display: flex;
            flex-basis: 100%;
        }

        .gift-winners-section .site-carousel-controls[hidden] { display: none; }

        @media (min-width: 760px) {
            .gift-winners-section .site-carousel-slide:not(:only-child) {
                flex-basis: calc((100% - 16px) / 2);
            }
        }

        .gift-winner-card {
            display: grid;
            grid-template-rows: auto auto 1fr auto;
            gap: 14px;
            width: 100%;
            min-width: 0;
            padding: clamp(14px, 2vw, 20px);
            border: 1px solid #e9dfcd;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 3px 8px rgba(70, 52, 25, .06);
            overflow-wrap: anywhere;
        }

        .gift-winner-meta,
        .gift-winner-head {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .gift-winner-meta { flex-wrap: wrap; }
        .gift-winner-head > div { min-width: 0; }

        .gift-winner-photo {
            display: grid;
            flex: 0 0 56px;
            place-items: center;
            width: 56px;
            height: 56px;
            overflow: hidden;
            border: 1px solid #f0d9ae;
            border-radius: 50%;
            background: #fff4dc;
            color: #875014;
            font-size: 22px;
            font-weight: 800;
        }

        .gift-winner-photo img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .gift-winner-card h3 {
            margin: 0;
            color: #182638;
            font-size: 19px;
            line-height: 1.35;
        }

        .gift-winner-meta .gift-position-pill {
            background: #fff4dc;
            color: #875014;
        }

        .gift-winner-meta .gift-given-pill {
            background: #e8f7ee;
            color: #166441;
        }

        .gift-winner-card .gift-school,
        .gift-winner-card .gift-winner-details {
            margin: 0;
            font-size: 14px;
            line-height: 1.55;
        }

        .gift-winner-card .gift-school { margin-top: 3px; }

        .gift-winner-card .gift-winner-details {
            padding-top: 12px;
            border-top: 1px solid #eee8de;
        }

        .gift-winner-card .gift-name {
            justify-self: start;
            max-width: 100%;
            margin: 0;
            padding: 7px 12px;
            border: 1px solid #eab752;
            border-radius: 8px;
            background: linear-gradient(135deg, #ffe3a0, #ffefc7);
            color: #6b3908;
            font-size: 15px;
            font-weight: 800;
        }

        @media (max-width: 1020px) {
            .exam-card-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (min-width: 760px) {
            .site-carousel-slide {
                flex-basis: calc((100% - 32px) / 3);
            }
        }

        @media (max-width: 980px) {
            .home-hero-inner { grid-template-columns: 1fr; padding: 28px 0 24px; }
            .home-hero-visual { order: -1; }
            .hero-video { border-radius: 16px; }
            .hero-video-play svg { width: 60px; height: 60px; }
            .why-grid { grid-template-columns: 1fr 1fr; }
        }

        @media (max-width: 760px) {

            .home-hero { min-height: auto; }
            .home-section { padding: 40px 0; }
            .why-grid, .exam-summary { grid-template-columns: 1fr; }
            .status-section-head,
            .class-section-head,
            .exam-toolbar,
            .class-section-actions { align-items: flex-start; flex-direction: column; }
            .exam-meta { grid-template-columns: 1fr; }
            .home-brand-mark strong { font-size: 22px; }
            .home-hero h1 { max-width: none; font-size: 26px; }
            .site-carousel-slide { flex-basis: 85%; }

        }
        .home-referral {
            padding-block: clamp(24px, 4vw, 44px);
            background: #ecfdf5;
            color: #064e3b;
            border-bottom: 1px solid #a7f3d0;
            scroll-margin-top: 6rem;
        }
        .home-referral h2 { margin: 0 0 8px; }
        .home-referral p { max-width: 62ch; margin: 0 0 18px; }
        .home-referral-actions { display: flex; flex-wrap: wrap; gap: 10px; }
    </style>
@endpush

@section('content')
    @php
        $examGroups = collect(['running', 'upcoming'])
            ->mapWithKeys(fn ($status) => [$status => $exams->filter(fn ($exam) => $status === 'running' ? $exam->isCurrentlyRunning() : $exam->scheduleStatus() === $status)]);
        $statusLabels = [
            'running' => __('site.home.running'),
            'upcoming' => __('site.home.upcoming'),
        ];
        $featuredStatuses = ['running', 'upcoming'];
        $prizeExams = $examGroups['running']->concat($examGroups['upcoming'])
            ->filter(fn ($exam) => $exam->hasPrizes() && (! $exam->ends_at || $exam->ends_at->gte(today())));
        $whyNumbers = app()->getLocale() === 'bn'
            ? ['০১', '০২', '০৩', '০৪']
            : ['01', '02', '03', '04'];
    @endphp


    <section class="home-hero" aria-labelledby="home-hero-title">
        <div class="home-hero-orb one" aria-hidden="true"></div>
        <div class="home-hero-orb two" aria-hidden="true"></div>
        <div class="shell home-hero-inner">
            <div class="home-hero-copy">
                <div class="home-brand-mark">
                    <img src="{{ asset('logo.svg') }}" alt="" aria-hidden="true">
                    <strong>{{ site_name() }}</strong>
                </div>
                <h1 id="home-hero-title">{{ __('site.home.hero_title') }}</h1>
                <p>{{ __('site.home.hero_text') }}</p>
                <div class="home-hero-actions">
                    <a class="button" href="{{ route('exams.directory') }}">{{ __('site.home.browse_exams') }}</a>
                    @auth
                        @if (auth()->user()->is_admin)
                            <a class="button ghost" href="{{ route('admin.exams.index') }}">{{ __('site.home.manage_exams') }}</a>
                        @else
                            <a class="button ghost" href="{{ route('custom-exams.create') }}">{{ __('site.home.custom_exam') }}</a>
                            <a class="button referral-earn" href="{{ route('profile.referrals') }}">{{ __('referrals.earn') }}</a>
                        @endif
                    @else
                        <a class="button ghost" href="{{ route('register') }}">{{ __('site.home.create_account') }}</a>
                    @endauth
                </div>
            </div>
            <div class="home-hero-visual">
                <div class="hero-video" data-hero-video data-youtube-id="GJ55Mnr3Kz4">
                    <button
                        type="button"
                        class="hero-video-trigger"
                        data-hero-video-play
                        aria-label="{{ __('site.home.hero_play_video') }}"
                    >
                        <img
                            class="hero-video-thumb"
                            src="https://i.ytimg.com/vi/GJ55Mnr3Kz4/maxresdefault.jpg"
                            alt="{{ __('site.home.hero_video_title') }}"
                            width="1280"
                            height="720"
                            loading="eager"
                            onerror="this.onerror=null;this.src='https://i.ytimg.com/vi/GJ55Mnr3Kz4/hqdefault.jpg'"
                        >
                        <span class="hero-video-play" aria-hidden="true">
                            <svg viewBox="0 0 68 48" xmlns="http://www.w3.org/2000/svg">
                                <path d="M66.52 7.74c-.78-2.93-2.49-5.41-5.42-6.19C55.79.31 34 0 34 0S12.21.31 6.9 1.55C3.97 2.33 2.27 4.81 1.48 7.74.24 13.05 0 24 0 24s.24 10.95 1.48 16.26c.78 2.93 2.49 5.41 5.42 6.19C12.21 47.69 34 48 34 48s21.79-.31 27.1-1.55c2.93-.78 4.64-3.26 5.42-6.19C67.76 34.95 68 24 68 24s-.24-10.95-1.48-16.26z" fill="#f00"/>
                                <path d="M45 24 27 14v20" fill="#fff"/>
                            </svg>
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </section>

    @guest('web')
        <section id="referral-program" class="home-referral" aria-labelledby="referral-program-title">
            <div class="shell">
                <h2 id="referral-program-title">{{ __('referrals.reward_heading') }}</h2>
                <p>{{ __('referrals.guest_description') }}</p>
                <div class="home-referral-actions">
                    <a class="button referral-earn" href="{{ route('login', ['redirect_to' => route('profile.referrals', [], false)]) }}">
                        {{ __('referrals.login_to_share') }}
                    </a>
                    <a class="button ghost" href="{{ route('register') }}">{{ __('site.home.create_account') }}</a>
                </div>
            </div>
        </section>
    @endguest

    <section id="why-choose" class="home-section home-section-alt" aria-labelledby="why-choose-title">
        <div class="shell">
            <div class="section-intro">
                <span class="eyebrow">{{ __('site.home.why_eyebrow') }}</span>
                <h2 id="why-choose-title">{{ __('site.home.why_title') }}</h2>
                <p>{{ __('site.home.why_text') }}</p>
            </div>
            <div class="why-grid">
                <article class="why-item">
                    <div class="why-icon">{{ $whyNumbers[0] }}</div>
                    <h3>{{ __('site.home.why_1_title') }}</h3>
                    <p>{{ __('site.home.why_1_text') }}</p>
                </article>
                <article class="why-item">
                    <div class="why-icon">{{ $whyNumbers[1] }}</div>
                    <h3>{{ __('site.home.why_2_title') }}</h3>
                    <p>{{ __('site.home.why_2_text') }}</p>
                </article>
                <article class="why-item">
                    <div class="why-icon">{{ $whyNumbers[2] }}</div>
                    <h3>{{ __('site.home.why_3_title') }}</h3>
                    <p>{{ __('site.home.why_3_text') }}</p>
                </article>
                <article class="why-item">
                    <div class="why-icon">{{ $whyNumbers[3] }}</div>
                    <h3>{{ __('site.home.why_4_title') }}</h3>
                    <p>{{ __('site.home.why_4_text') }}</p>
                </article>
            </div>
        </div>
    </section>

    @if ($prizeExams->isNotEmpty())
        <section id="prize-opportunities" class="home-section prize-opportunities" aria-labelledby="prize-opportunities-title">
            <div class="shell">
                <div class="status-section-head">
                    <div class="section-intro">
                        <span class="eyebrow">{{ __('site.home.prize_eyebrow') }}</span>
                        <h2 id="prize-opportunities-title">{{ __('site.home.prize_title') }}</h2>
                        <p>{{ __('site.home.prize_description') }}</p>
                    </div>
                    <span class="prize-offer-badge">{{ __('site.home.exam_count', ['count' => $prizeExams->count()]) }}</span>
                </div>
                <div class="exam-card-grid">
                    @foreach ($prizeExams as $exam)
                        @include('partials.exam-card', ['exam' => $exam, 'status' => $exam->isCurrentlyRunning() ? 'running' : 'upcoming', 'showAcademicClass' => true])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
    <section id="featured-exams" class="home-section" aria-labelledby="featured-exams-title">
        <div class="shell">
            <div class="exam-toolbar">
                <div class="section-intro" style="margin-bottom: 0;">
                    <span class="eyebrow">{{ __('site.home.featured_eyebrow') }}</span>
                    <h2 id="featured-exams-title">{{ __('site.home.featured_title') }}</h2>
                    <p>
                        @auth
                            @if (! auth()->user()->is_admin && auth()->user()->academicClass)
                                {{ __('site.home.featured_for_class', ['class' => auth()->user()->academicClass->name]) }}
                            @else
                                {{ __('site.home.featured_pick') }}
                            @endif
                        @else
                            {{ __('site.home.featured_pick') }}
                        @endauth
                    </p>
                </div>
                <div class="exam-summary" aria-label="{{ __('site.home.featured_eyebrow') }}">
                    <div class="exam-summary-item">
                        <strong>{{ $exams->count() }}</strong>
                        <span>{{ __('site.home.stat_exams') }}</span>
                    </div>
                    <div class="exam-summary-item">
                        <strong>{{ $examsByClass->count() }}</strong>
                        <span>{{ __('site.home.stat_classes') }}</span>
                    </div>
                    <div class="exam-summary-item">
                        <strong>{{ $subjectCount }}</strong>
                        <span>{{ __('site.home.stat_subjects') }}</span>
                    </div>
                    <div class="exam-summary-item">
                        <strong>{{ $exams->sum(fn ($exam) => $exam->questions->count()) }}</strong>
                        <span>{{ __('site.home.stat_questions') }}</span>
                    </div>
                </div>
            </div>

            @if ($exams->isEmpty())
                <section class="empty-exam-panel">
                    <h2>{{ __('site.home.no_exams_title') }}</h2>
                    <p class="muted">
                        @auth
                            @if (! auth()->user()->is_admin)
                                {{ __('site.home.no_exams_student') }}
                            @else
                                {{ __('site.home.no_exams_admin') }}
                            @endif
                        @else
                            {{ __('site.home.no_exams_admin') }}
                        @endauth
                    </p>
                    @auth
                        @if (auth()->user()->is_admin)
                            <a class="button" href="{{ route('admin.index') }}">{{ __('site.home.open_admin') }}</a>
                        @endif
                    @endauth
                </section>
            @else
                <div class="class-exam-list">
                    @foreach ($featuredStatuses as $status)
                        @php $statusExams = $examGroups[$status]; @endphp
                        @continue($statusExams->isEmpty() && $status !== 'running')
                        <section class="status-section" aria-labelledby="status-{{ $status }}">
                            <div class="status-section-head">
                                <div>
                                    <span class="eyebrow">{{ $statusLabels[$status] }}</span>
                                    <h2 id="status-{{ $status }}">{{ $statusLabels[$status] }}</h2>
                                </div>
                                <span class="pill status-{{ $status }}">{{ __('site.home.exam_count', ['count' => $statusExams->count()]) }}</span>
                            </div>

                            @if ($statusExams->isEmpty())
                                <section class="empty-exam-panel">
                                    <p class="muted">{{ __('site.home.no_status_exams', ['status' => $statusLabels[$status]]) }}</p>
                                </section>
                            @else
                                @php
                                    $classOrder = $examsByClass->keys()->flip();
                                    $statusClasses = $statusExams
                                        ->groupBy(fn ($exam) => $exam->academic_class_id ?? 0)
                                        ->sortBy(fn ($classExams, $classId) => $classOrder->get($classId, PHP_INT_MAX));
                                @endphp
                                @foreach ($statusClasses as $classId => $classExams)
                                    @include('partials.exam-class-section', [
                                        'status' => $status,
                                        'classId' => $classId ?: null,
                                        'academicClass' => $classExams->first()->academicClass,
                                        'className' => $classExams->first()->academicClass->name ?? 'Unassigned Class',
                                        'classExams' => $classExams,
                                        'limit' => 3,
                                    ])
                                @endforeach
                            @endif
                        </section>
                    @endforeach
                </div>
            @endif

            @if ($givenGiftAwards->isNotEmpty())
                <section id="gift-winners" class="gift-winners-section" aria-labelledby="gift-winners-title">
                    <div class="status-section-head">
                        <div>
                            <span class="eyebrow">{{ __('site.home.gift_eyebrow') }}</span>
                            <h2 id="gift-winners-title">{{ __('site.home.gift_title') }}</h2>
                        </div>
                        <span class="pill status-running">{{ __('site.home.gift_count', ['count' => $givenGiftAwards->count()]) }}</span>
                    </div>

                    <div class="site-carousel" data-carousel data-autoplay="5000" data-hide-controls-when-static>
                        <div class="site-carousel-track" data-carousel-track tabindex="0">
                            @foreach ($givenGiftAwards as $award)
                                <div class="site-carousel-slide">
                                    <article class="gift-winner-card">
                                        <div class="gift-winner-meta">
                                            <span class="pill gift-position-pill">{{ app()->getLocale() === 'bn' ? '১ম' : '1st' }}</span>
                                            <span class="pill gift-given-pill">{{ __('site.home.gift_given') }}</span>
                                        </div>

                                        <div class="gift-winner-head">
                                            @php
                                                $winner = $award->attempt->user;
                                                $winnerInitial = \Illuminate\Support\Str::of($winner->name)->substr(0, 1)->upper();
                                                $winnerPhoto = $winner->profile_photo_path;
                                                $hasWinnerPhoto = $winnerPhoto && is_file(public_path($winnerPhoto));
                                            @endphp
                                            <span class="gift-winner-photo">
                                                @if ($hasWinnerPhoto)
                                                    <img
                                                        src="{{ asset($winnerPhoto) }}"
                                                        alt="{{ $winner->name }}"
                                                        onerror="this.replaceWith(document.createTextNode(@json((string) $winnerInitial)));"
                                                    >
                                                @else
                                                    {{ $winnerInitial }}
                                                @endif
                                            </span>
                                            <div>
                                                <h3>{{ $winner->name }}</h3>
                                                <p class="muted gift-school">{{ $winner->school->title ?? __('site.home.school_missing') }}</p>
                                            </div>
                                        </div>
                                        <p class="muted gift-winner-details">
                                            {{ $award->attempt->user->academicClass->name ?? '-' }}
                                            / {{ $award->attempt->exam->title }}
                                        </p>
                                        <p class="gift-name">{{ $award->gift_title }}</p>
                                    </article>
                                </div>
                            @endforeach
                        </div>
                        <div class="site-carousel-controls">
                            <button class="site-carousel-btn" type="button" data-carousel-prev aria-label="{{ __('site.exam.prev') }}">‹</button>
                            <div class="site-carousel-dots" data-carousel-dots></div>
                            <button class="site-carousel-btn" type="button" data-carousel-next aria-label="{{ __('site.exam.next') }}">›</button>
                        </div>
                    </div>

                </section>
            @endif
        </div>

    </section>

    <section id="testimonials" class="home-section home-section-alt" aria-labelledby="testimonials-title">
        <div class="shell">
            <div class="section-intro">
                <span class="eyebrow">{{ __('site.home.testimonials_eyebrow') }}</span>
                <h2 id="testimonials-title">{{ __('site.home.testimonials_title') }}</h2>
                <p>{{ __('site.home.testimonials_text') }}</p>
            </div>
            <div class="site-carousel" data-carousel data-autoplay="5500">
                <div class="site-carousel-track" data-carousel-track tabindex="0">
                    <div class="site-carousel-slide">
                        <article class="testimonial">
                            <blockquote>{{ __('site.home.t1_quote') }}</blockquote>
                            <div class="testimonial-author">
                                <strong>{{ __('site.home.t1_name') }}</strong>
                                <span>{{ __('site.home.t1_meta') }}</span>
                            </div>
                        </article>
                    </div>
                    <div class="site-carousel-slide">
                        <article class="testimonial">
                            <blockquote>{{ __('site.home.t2_quote') }}</blockquote>
                            <div class="testimonial-author">
                                <strong>{{ __('site.home.t2_name') }}</strong>
                                <span>{{ __('site.home.t2_meta') }}</span>
                            </div>
                        </article>
                    </div>
                    <div class="site-carousel-slide">
                        <article class="testimonial">
                            <blockquote>{{ __('site.home.t3_quote') }}</blockquote>
                            <div class="testimonial-author">
                                <strong>{{ __('site.home.t3_name') }}</strong>
                                <span>{{ __('site.home.t3_meta') }}</span>
                            </div>
                        </article>
                    </div>
                </div>
                <div class="site-carousel-controls">
                    <button class="site-carousel-btn" type="button" data-carousel-prev aria-label="{{ __('site.exam.prev') }}">‹</button>
                    <div class="site-carousel-dots" data-carousel-dots></div>
                    <button class="site-carousel-btn" type="button" data-carousel-next aria-label="{{ __('site.exam.next') }}">›</button>
                </div>
            </div>
        </div>
    </section>

    <section id="faq" class="home-section" aria-labelledby="faq-title">
        <div class="shell">
            <div class="section-intro">
                <span class="eyebrow">{{ __('site.home.faq_eyebrow') }}</span>
                <h2 id="faq-title">{{ __('site.home.faq_title') }}</h2>
                <p>{{ __('site.home.faq_text') }}</p>
            </div>
            <div class="faq-list">
                <details class="faq-item" open>
                    <summary>{{ __('site.home.faq_1_q', ['site_name' => site_name()]) }}</summary>
                    <p>{{ __('site.home.faq_1_a') }}</p>
                </details>
                <details class="faq-item">
                    <summary>{{ __('site.home.faq_2_q') }}</summary>
                    <p>{{ __('site.home.faq_2_a') }}</p>
                </details>
                <details class="faq-item">
                    <summary>{{ __('site.home.faq_3_q') }}</summary>
                    <p>{{ __('site.home.faq_3_a') }}</p>
                </details>
                <details class="faq-item">
                    <summary>{{ __('site.home.faq_4_q') }}</summary>
                    <p>{{ __('site.home.faq_4_a') }}</p>
                </details>
                <details class="faq-item">
                    <summary>{{ __('site.home.faq_5_q') }}</summary>
                    <p>{{ __('site.home.faq_5_a') }}</p>
                </details>
            </div>
        </div>
    </section>

@endsection

@push('scripts')
    <script>

        (() => {
            const player = document.querySelector('[data-hero-video]');
            if (!player) return;

            const playBtn = player.querySelector('[data-hero-video-play]');
            const videoId = player.dataset.youtubeId;
            if (!playBtn || !videoId) return;

            playBtn.addEventListener('click', () => {
                const iframe = document.createElement('iframe');
                iframe.src = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(videoId)}?autoplay=1&rel=0&modestbranding=1`;
                iframe.title = @json(__('site.home.hero_video_title'));
                iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
                iframe.allowFullscreen = true;
                iframe.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
                player.replaceChildren(iframe);
                player.classList.add('is-playing');
            });
        })();

        (() => {
            const carousels = document.querySelectorAll('[data-carousel]');
            if (!carousels.length) return;

            const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            carousels.forEach((carousel) => {
                const track = carousel.querySelector('[data-carousel-track]');
                const prevBtn = carousel.querySelector('[data-carousel-prev]');
                const nextBtn = carousel.querySelector('[data-carousel-next]');
                const controls = carousel.querySelector('.site-carousel-controls');
                const dotsWrap = carousel.querySelector('[data-carousel-dots]');
                const slides = Array.from(carousel.querySelectorAll('.site-carousel-slide'));
                if (!track || slides.length === 0) return;

                let index = 0;
                let timer = null;
                const autoplay = Number(carousel.dataset.autoplay || 0);

                const pageSize = () => {
                    const slideWidth = slides[0].getBoundingClientRect().width;
                    if (!slideWidth) return 1;
                    return Math.max(1, Math.round(track.clientWidth / slideWidth));
                };

                const maxIndex = () => Math.max(0, slides.length - pageSize());

                const scrollToIndex = (nextIndex) => {
                    index = Math.min(Math.max(nextIndex, 0), maxIndex());
                    const target = slides[index];
                    if (!target) return;
                    track.scrollTo({ left: target.offsetLeft, behavior: 'smooth' });
                    updateUi();
                };

                const updateUi = () => {
                    const max = maxIndex();
                    if (controls && carousel.hasAttribute('data-hide-controls-when-static')) {
                        controls.hidden = max === 0;
                    }
                    if (prevBtn) prevBtn.disabled = index <= 0;
                    if (nextBtn) nextBtn.disabled = index >= max;

                    if (!dotsWrap) return;
                    const dots = Array.from(dotsWrap.children);
                    dots.forEach((dot, i) => {
                        dot.classList.toggle('is-active', i === index);
                    });
                };

                const buildDots = () => {
                    if (!dotsWrap) return;
                    dotsWrap.innerHTML = '';
                    const count = maxIndex() + 1;
                    for (let i = 0; i < count; i += 1) {
                        const dot = document.createElement('button');
                        dot.type = 'button';
                        dot.className = 'site-carousel-dot' + (i === index ? ' is-active' : '');
                        dot.setAttribute('aria-label', 'Go to slide ' + (i + 1));
                        dot.addEventListener('click', () => {
                            stopAutoplay();
                            scrollToIndex(i);
                            startAutoplay();
                        });
                        dotsWrap.appendChild(dot);
                    }
                };

                const syncFromScroll = () => {
                    const slideWidth = slides[0].getBoundingClientRect().width + 16;
                    if (!slideWidth) return;
                    index = Math.min(maxIndex(), Math.round(track.scrollLeft / slideWidth));
                    updateUi();
                };

                const startAutoplay = () => {
                    stopAutoplay();
                    if (prefersReducedMotion || !autoplay || slides.length <= pageSize()) return;
                    timer = window.setInterval(() => {
                        const next = index >= maxIndex() ? 0 : index + 1;
                        scrollToIndex(next);
                    }, autoplay);
                };

                const stopAutoplay = () => {
                    if (timer) {
                        window.clearInterval(timer);
                        timer = null;
                    }
                };

                prevBtn?.addEventListener('click', () => {
                    stopAutoplay();
                    scrollToIndex(index - 1);
                    startAutoplay();
                });

                nextBtn?.addEventListener('click', () => {
                    stopAutoplay();
                    scrollToIndex(index + 1);
                    startAutoplay();
                });

                track.addEventListener('scroll', () => window.requestAnimationFrame(syncFromScroll), { passive: true });
                carousel.addEventListener('mouseenter', stopAutoplay);
                carousel.addEventListener('mouseleave', startAutoplay);
                carousel.addEventListener('focusin', stopAutoplay);
                carousel.addEventListener('focusout', startAutoplay);
                window.addEventListener('resize', () => {
                    buildDots();
                    scrollToIndex(Math.min(index, maxIndex()));
                    startAutoplay();
                });

                buildDots();
                updateUi();
                startAutoplay();
            });
        })();

    </script>
@endpush
