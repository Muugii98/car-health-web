<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <meta name="csrf-token" content="{!! csrf_token() !!}">
    <link rel="icon" type="image/png" href="{{ config('lambda.favicon') }}">
    <link href="https://fonts.googleapis.com/css2?family=Exo+2:ital,wght@1,800;1,900&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <title>{{ config('lambda.title') }}</title>
    <link rel="stylesheet" href="{{ mix('assets/lambda/css/vendor.css') }}">
    <link rel="stylesheet" href="{{ mix('assets/lambda/css/auth.css') }}">
    {{-- Car Health брэндийн загвар (lambda builder-ийг өөрчлөхгүйгээр, auth.js-ийн style-ийн дараа ачаалагдах тул !important) --}}
    <style>
        :root { --ch-o: #ff5a00; --ch-o-dark: #c24500; --ch-ink: #141414; --ch-bg: #f5f4f1; }
        html, body, .login.default-theme {
            background: var(--ch-bg) !important;
            background-image: none !important;
            font-family: 'Manrope', system-ui, sans-serif !important;
        }
        .default-theme .wrap {
            border-radius: 18px !important;
            overflow: hidden;
            box-shadow: 0 24px 60px -20px rgba(20, 20, 20, .35) !important;
        }

        /* Зүүн самбар */
        .default-theme .content .content-blur { display: none !important; }
        .default-theme .content .content-color-layer {
            background: linear-gradient(160deg, #141414 0%, #262626 100%) !important;
        }
        .default-theme .content::after {
            content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: 6px;
            background: var(--ch-o); z-index: 2;
        }
        .default-theme #slideshow .one {
            background-image: none !important;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            padding: 1em 2em;
        }
        .default-theme #slideshow h2 {
            font-family: 'Exo 2', 'Manrope', sans-serif !important;
            font-style: italic; font-weight: 900 !important;
            font-size: 2.2em !important; letter-spacing: .02em;
            color: #fff !important; text-transform: uppercase;
        }
        .default-theme #slideshow h2 em { color: var(--ch-o); font-style: italic; }
        .default-theme #slideshow p {
            display: block !important; max-width: 260px; margin-top: 14px;
            text-align: center; font-size: 14px !important; line-height: 1.6;
            color: rgba(255, 255, 255, .72) !important;
        }

        /* Баруун самбар */
        .default-theme .auth .auth-blur { display: none !important; }
        .default-theme .auth .auth-color-layer { background: #fff !important; }
        .form-wrap .form-content .ch-logo {
            display: block; height: 44px; width: auto; margin: 0 0 10px;
            mix-blend-mode: multiply;
        }
        .form-wrap .form-content h2 {
            color: var(--ch-ink) !important; font-weight: 700 !important;
            font-size: 15px !important; letter-spacing: .06em; margin: 18px 0 22px !important;
        }
        .form-wrap .form-content form .input .icon { display: none !important; }
        .form-wrap .form-content form .input input {
            padding-left: 2px !important; color: var(--ch-ink) !important;
            border-bottom-color: #d8d6d1 !important;
        }
        .form-wrap .form-content form .input input:focus,
        .form-wrap .form-content form .input input:active {
            border-bottom-color: var(--ch-o) !important;
        }
        .form-wrap .form-content form label[for]:before { border-color: #b9b6b0 !important; }
        .form-wrap .form-content form label[for]:after { border-color: var(--ch-o) !important; }
        .form-wrap .form-content form .button {
            height: 40px !important; width: 150px !important; border-radius: 10px !important;
            background-color: var(--ch-o) !important; font-weight: 700 !important; font-size: 14px !important;
        }
        .form-wrap .form-content form .button:hover { background-color: var(--ch-o-dark) !important; }
        .form-wrap .form-content form .action p a { color: var(--ch-o-dark) !important; }
        .form-wrap .form-content #msg .error { color: #d93025 !important; }
    </style>
</head>
<body>
<noscript>
    This application uses JavaScript. Please enable Javascript then restart again!
</noscript>
<div id="app">
    <div class="loader-page">
        <div class="lds-grid">
            <div></div>
            <div></div>
            <div></div>
            <div></div>
            <div></div>
            <div></div>
            <div></div>
            <div></div>
            <div></div>
        </div>
    </div>
</div>
<script src="/assets/lambda/js/manifest.js"></script>
<script>
    window.lambda = {!! json_encode(config('lambda')) !!};
</script>
<script src="{{ mix('assets/lambda/js/vendor.js') }}"></script>
<script src="{{ mix('assets/lambda/js/auth.js') }}"></script>
<script>
    // Builder-ийн i18n дахь "Ламбда платформ" бичвэрийг Car Health-ээр сольж, логог нэмнэ
    (function () {
        var cfg = window.lambda || {};
        function apply() {
            var h2 = document.querySelector('#slideshow h2 span');
            var p = document.querySelector('#slideshow p');
            var form = document.querySelector('.form-wrap .form-content');
            if (!h2 || !form) return false;
            if (!h2.querySelector('em')) h2.innerHTML = 'CAR <em>HEALTH</em>';
            if (p && p.textContent !== cfg.subTitle) p.textContent = cfg.subTitle || '';
            if (!form.querySelector('.ch-logo')) {
                var img = document.createElement('img');
                img.className = 'ch-logo';
                img.src = '/images/logo.jpg';
                img.alt = cfg.title || 'Car Health';
                form.insertBefore(img, form.firstChild);
            }
            return true;
        }
        new MutationObserver(apply).observe(document.body,{childList: true, subtree: true});
        apply();
    })();
</script>
</body>
</html>
