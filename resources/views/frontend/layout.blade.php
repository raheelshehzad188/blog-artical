<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $siteSettings->site_name ?? 'مدونة عربية' }}</title>
    <style>
        :root {
            --primary: {{ $siteSettings->primary_color ?? '#0f766e' }};
            --accent: {{ $siteSettings->accent_color ?? '#f59e0b' }};
            --text: {{ $siteSettings->text_color ?? '#111827' }};
            --bg: {{ $siteSettings->background_color ?? '#f8fafc' }};
        }
        * { box-sizing: border-box; }
        body { margin:0; font-family: Tahoma, Arial, sans-serif; background:var(--bg); color:var(--text); }
        .container { max-width: 1200px; margin: 0 auto; padding: 1rem; }
        .site-header { background:#fff; box-shadow:0 3px 10px rgba(15,23,42,0.06); }
        .top-brand { display:flex; align-items:center; justify-content:center; padding: 1.1rem 1rem .7rem; border-bottom:1px solid #eceff3; }
        .top-brand img { height:72px; width:auto; object-fit:contain; }
        .top-brand .brand-text { font-size: 1.9rem; font-weight: 700; color: var(--primary); }
        .main-nav { display:flex; align-items:center; gap: .3rem; padding: .45rem 1rem; overflow-x:auto; white-space:nowrap; }
        .main-nav::-webkit-scrollbar { height: 6px; }
        .main-nav::-webkit-scrollbar-thumb { background:#d5d8de; border-radius:999px; }
        .nav-item { position:relative; display:inline-flex; align-items:center; gap:.25rem; }
        .nav-item > a { text-decoration:none; color:var(--text); font-size:.95rem; padding:.6rem .7rem; border-radius:8px; display:inline-block; }
        .nav-item > a:hover { background: #eef8f7; color: var(--primary); }
        .sub-menu-box {
            position:absolute;
            top:100%;
            right:0;
            min-width:260px;
            background:#fff;
            border:1px solid #e9edf3;
            border-radius:10px;
            box-shadow:0 10px 24px rgba(15,23,42,.1);
            padding:.4rem;
            display:none;
            z-index:20;
        }
        .sub-menu-box a { display:block; text-decoration:none; color:#374151; padding:.5rem .6rem; border-radius:7px; font-size:.9rem; }
        .sub-menu-box a:hover { background:#f3f4f6; color:var(--primary); }
        .nav-item:hover .sub-menu-box { display:block; }
        .nav-home { margin-inline-start:auto; }
        .nav-home a { background:var(--primary); color:#fff; }
        .nav-home a:hover { background:#0a5f56; color:#fff; }
        .card { background:#fff; border-radius:12px; padding:1rem; box-shadow:0 6px 20px rgba(15,23,42,0.08); margin-bottom:1rem; }
        .chip { display:inline-block; background:var(--accent); color:#111; padding:.2rem .65rem; border-radius:999px; font-size:.85rem; }
        .grid { display:grid; gap:1rem; grid-template-columns: repeat(auto-fit, minmax(250px,1fr)); }
        .btn { background:var(--primary); color:#fff; padding:.5rem .8rem; border-radius:8px; text-decoration:none; display:inline-block; }
        .muted { color:#6b7280; font-size:.92rem; }
        .content img { max-width:100%; border-radius:8px; }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="top-brand">
            <a href="{{ route('home') }}" style="text-decoration:none; display:flex; align-items:center; gap:.75rem;">
                @if(!empty($siteSettings->logo_url))
                    <img src="{{ $siteSettings->logo_url }}" alt="logo">
                @else
                    <span class="brand-text">{{ $siteSettings->site_name ?? 'اختباراتي' }}</span>
                @endif
            </a>
        </div>

        <div class="container" style="padding-top:.25rem; padding-bottom:.45rem;">
            <nav class="main-nav">
                @foreach(($navCategories ?? []) as $navCategory)
                    <div class="nav-item">
                        <a href="{{ route('category.show', $navCategory->slug) }}">{{ $navCategory->name }}</a>

                        @if($navCategory->subcategories->isNotEmpty())
                            <div class="sub-menu-box">
                                @foreach($navCategory->subcategories as $sub)
                                    <a href="{{ route('category.show', $sub->slug) }}">{{ $sub->name }}</a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach

                <div class="nav-item nav-home">
                    <a href="{{ route('home') }}">الرئيسية</a>
                </div>
                <div class="nav-item">
                    <a href="/admin">لوحة التحكم</a>
                </div>
            </nav>
        </div>
    </header>

    <main class="container">
        @yield('content')
    </main>
</body>
</html>
