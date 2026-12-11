<!DOCTYPE html>
<html lang="mn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — Авто Сэлбэг</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700;800&display=swap" rel="stylesheet">
    <style>
        :root{--o:#ff5a00;--ink:#141414;--mut:#5b5b5b;--w:#fff}
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:'Manrope',system-ui,sans-serif;color:var(--ink);background:var(--w);line-height:1.65}
        a{color:var(--o)}
        header{border-bottom:1px solid #ececec}
        .wrap{max-width:760px;margin:0 auto;padding:0 20px}
        header .wrap{display:flex;align-items:center;justify-content:space-between;height:64px;gap:16px}
        .logo{display:block;line-height:0}
        .logo img{height:34px;width:auto;display:block}
        main{padding:40px 0 64px}
        h1{font-size:clamp(26px,4vw,34px);line-height:1.15;margin-bottom:6px}
        .date{font-size:12px;color:var(--mut);margin-bottom:28px}
        h2{font-size:18px;margin:28px 0 10px}
        h3{font-size:15px;margin:18px 0 6px}
        p,li{font-size:14px;color:#2b2b2b}
        ul{padding-left:22px;margin:8px 0}
        li{margin-bottom:4px}
        footer{border-top:1px solid #ececec;padding:24px 0;font-size:12px;color:var(--mut)}
        footer a{color:var(--mut)}
    </style>
</head>
<body>
<header>
    <div class="wrap">
        <a href="/" class="logo"><img src="/images/logo.jpg" alt="Авто Сэлбэг"></a>
        <a href="/" style="font-size:13px;font-weight:600;text-decoration:none">&larr; Нүүр хуудас</a>
    </div>
</header>

<main>
    <div class="wrap">
        @if(!empty($body))
            <h1>{{ $title }}</h1>
            {!! $body !!}
        @else
            @include($content)
        @endif
    </div>
</main>

<footer>
    <div class="wrap">
        <a href="/terms">Үйлчилгээний нөхцөл</a> &middot;
        <a href="/privacy">Нууцлалын бодлого</a>
    </div>
</footer>
</body>
</html>
