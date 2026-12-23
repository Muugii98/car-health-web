<!DOCTYPE html>
<html lang="mn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Авто Сэлбэг — Машиндаа тохирох сэлбэгийг нэг дороос ол</title>
    <meta name="description" content="Машинаа бүртгүүлээд хэрэгтэй сэлбэгээ хүс. Сэлбэгийн дэлгүүрүүд үнийн санал ирүүлнэ — та харьцуулж сонгоод дэлгүүрт шууд төлнө.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Exo+2:ital,wght@0,400;0,600;1,800;1,900&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root{--o:#ff5a00;--ink:#141414;--bg:#f5f4f1;--mut:#5b5b5b;--w:#fff}
        *{box-sizing:border-box;margin:0;padding:0}
        html{scroll-behavior:smooth}
        body{font-family:'Manrope',system-ui,sans-serif;color:var(--ink);background:var(--w);line-height:1.5}
        a{color:inherit;text-decoration:none}
        .wrap{max-width:1100px;margin:0 auto;padding:0 20px}
        h1,h2,h3,.logo,.num{font-family:'Exo 2','Manrope',sans-serif;font-style:italic;font-weight:900}
        .eyebrow{font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--o);margin-bottom:14px}
        .btn{display:inline-flex;align-items:center;gap:10px;background:var(--ink);color:#fff;padding:12px 22px;border-radius:10px;font-weight:700;font-size:14px}
        .btn.o{background:var(--o)}
        .btn.off{background:#d9d6d1;color:#6b6b6b;cursor:default}
        section{padding:72px 0}
        h2{font-size:clamp(28px,4vw,40px);line-height:1.1;margin-bottom:36px}

        header{position:sticky;top:0;background:#fff;border-bottom:1px solid #ececec;z-index:10}
        header .wrap{display:flex;align-items:center;justify-content:space-between;height:64px;gap:16px}
        .logo{display:block;line-height:0}
        .logo img{height:34px;width:auto;display:block}
        footer .logo img{height:30px}
        nav{display:flex;align-items:center;gap:26px;font-size:13px;font-weight:600}
        nav .btn{padding:9px 18px;font-size:13px}

        .hero{background:var(--bg)}
        .hero .wrap{display:grid;grid-template-columns:1.1fr .9fr;gap:40px;align-items:center}
        .pill{display:inline-block;background:#ffe2cf;color:#c24500;font-size:11px;font-weight:700;letter-spacing:.1em;padding:7px 14px;border-radius:99px;text-transform:uppercase;margin-bottom:24px}
        h1{font-size:clamp(40px,6vw,58px);line-height:1.05;margin-bottom:22px}
        h1 em{color:var(--o)}
        .hero p{color:var(--mut);max-width:420px;margin-bottom:28px}
        .stores{display:flex;gap:12px;flex-wrap:wrap}
        .stores .btn{gap:10px;padding:10px 18px;line-height:1.2}
        .stores .btn span{display:flex;flex-direction:column}
        .stores small{font-size:9px;font-weight:500;opacity:.8}
        .phone{justify-self:center;width:260px;max-width:100%;border-radius:38px;overflow:hidden;box-shadow:0 24px 60px rgba(0,0,0,.25);border:6px solid var(--ink);background:var(--ink);line-height:0}
        .phone img{width:100%;height:auto;display:block}

        .grid4{display:grid;grid-template-columns:repeat(4,1fr);gap:24px}
        .step{border-top:3px solid var(--o);padding-top:14px}
        .num{font-size:30px;color:var(--o)}
        .step h3,.card h3{font-size:15px;font-style:normal;font-family:'Manrope',sans-serif;font-weight:800;margin:6px 0}
        .step p,.card p{font-size:12px;color:var(--mut)}
        .alt{background:var(--bg)}
        .card{background:#fff;border-radius:14px;padding:22px;box-shadow:0 1px 3px rgba(0,0,0,.05)}
        .ico{width:34px;height:34px;border-radius:9px;background:#ffe9db;color:var(--o);display:grid;place-items:center;margin-bottom:16px;font-weight:800}

        .cta{background:var(--o);color:var(--ink);padding:48px 0}
        .cta .wrap{display:flex;justify-content:space-between;align-items:center;gap:24px;flex-wrap:wrap}
        .cta h2{margin-bottom:8px;max-width:640px}
        .cta p{font-size:13px}
        .cta .btns{display:flex;gap:12px;align-items:center}
        .pay{display:inline-flex;align-items:center;gap:8px;background:#fff;border-radius:10px;height:48px;padding:0 20px;box-shadow:0 2px 8px rgba(0,0,0,.12)}
        .pay .sp{width:26px;height:26px}
        .pay b{font-family:'Manrope',sans-serif;font-size:17px;font-weight:800;color:#0052ff}
        .pay .pk{height:28px;width:auto}
        .cta .wrap>div:first-child{flex:1;min-width:280px}
        .cta .pays{display:flex;flex-direction:column;align-items:flex-end;gap:8px}
        .soon{display:inline-block;background:rgba(0,0,0,.18);color:#fff;border-radius:999px;padding:4px 12px;font-size:11px;font-weight:700;letter-spacing:.04em}

        .dark{background:var(--ink);color:#fff}
        .dark .wrap{display:grid;grid-template-columns:1fr 1fr;gap:48px;align-items:center}
        .dark h2{font-size:clamp(26px,3.5vw,32px)}
        .dark p{color:#bbb;font-size:13px;margin-bottom:22px;max-width:420px}
        .feat{background:#222;border:1px solid #2e2e2e;border-radius:12px;padding:16px 18px;margin-bottom:12px;font-size:12px;color:#aaa}
        .feat b{display:block;color:#fff;font-size:13px;margin-bottom:2px}
        .feat b:before{content:"✓ ";color:var(--o)}

        .hero .trustline{display:flex;gap:16px;flex-wrap:wrap;margin-top:18px;font-size:12px;font-weight:600;color:var(--mut)}
        .hero .trustline span:before{content:"✓ ";color:var(--o);font-weight:800}
        .subh{font-size:16px;font-weight:800;font-family:'Manrope',sans-serif;margin-bottom:10px}
        .chips{display:flex;gap:8px;flex-wrap:wrap}
        .chips span{background:#fff;border:1px solid #e5e5e5;border-radius:99px;padding:7px 14px;font-size:12px;font-weight:600}
        .chips-note{font-size:12px;color:var(--mut);margin-top:10px}
        .users-extra{margin-top:36px}
        .ex{margin-top:14px;font-size:12px;color:#ddd;background:#1c1c1c;border-left:3px solid var(--o);border-radius:8px;padding:12px 14px}
        .ex b{color:#fff}
        .note{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:14px;font-size:12px;font-weight:600}
        .note .pay{height:36px;padding:0 14px;opacity:.6}
        .note .pay .sp{width:20px;height:20px}
        .note .pay b{font-size:14px}
        .note .pay .pk{height:20px}
        .trustgrid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;margin-bottom:28px}
        .trustbox{background:#fff;border:1px solid #ececec;border-radius:14px;padding:20px}
        .trustbox h3{font-size:15px;font-weight:800;font-family:'Manrope',sans-serif;margin-bottom:6px}
        .trustbox p{font-size:12px;color:var(--mut)}
        .contactrow{display:flex;gap:12px;flex-wrap:wrap}
        .contactrow a{display:inline-flex;align-items:center;gap:8px;background:#fff;border:1px solid #e5e5e5;border-radius:10px;padding:10px 16px;font-size:13px;font-weight:700}

        .faq{max-width:640px;margin:0 auto}
        .faq h2{margin-bottom:28px}
        details{border-bottom:1px solid #e5e5e5;padding:16px 0}
        summary{font-weight:700;font-size:14px;cursor:pointer}
        details p{margin-top:8px;font-size:13px;color:var(--mut)}

        footer{background:var(--bg);padding:36px 0;font-size:12px;color:var(--mut)}
        footer .wrap{display:flex;justify-content:space-between;gap:24px;flex-wrap:wrap}
        footer .r{color:var(--ink);line-height:1.8}
        footer .ci{display:flex;align-items:center;gap:8px}
        footer .ci svg{flex:none;color:var(--o)}

        @media(max-width:860px){
            nav a:not(.btn){display:none}
            .hero .wrap,.dark .wrap{grid-template-columns:1fr}
            .grid4{grid-template-columns:1fr 1fr}
            .trustgrid{grid-template-columns:1fr}
            section{padding:52px 0}
        }
        @media(max-width:520px){
            .grid4{grid-template-columns:1fr}
            .stores{flex-direction:column}
            .stores .btn{width:100%;justify-content:center;padding:15px 18px;font-size:15px}
            .cta .btns{flex-wrap:wrap}
        }
    </style>
</head>
<body>
<header>
    <div class="wrap">
        <a href="/" class="logo"><img src="/images/logo.jpg" alt="Авто Сэлбэг"></a>
        <nav>
            <a href="#how">Хэрхэн ажилладаг</a>
            <a href="#users">Хэрэглэгчид</a>
            <a href="#shops">Дэлгүүр, засварт</a>
            <a href="#contact">Холбоо барих</a>
            <a href="#download" class="btn">Апп татах</a>
        </nav>
    </div>
</header>

<section class="hero" id="download">
    <div class="wrap">
        <div>
            <span class="pill">Машины сэлбэгийн платформ</span>
            <h1>Машиндаа тохирох сэлбэгийг <em>нэг дороос</em> ол</h1>
            <p>Та машинаа бүртгүүлээд сэлбэгийн хүсэлтээ илгээнэ. Дэлгүүрүүд үнийн саналаа ирүүлэхэд та харьцуулж сонгоод, сонгосон дэлгүүрээс сэлбэгээ авна.</p>
            <div class="stores">
                <span class="btn off"><svg viewBox="0 0 384 512" width="20" height="24" fill="currentColor" aria-hidden="true"><path d="M318.7 268.7c-.2-36.7 16.4-64.4 50-84.8-18.8-26.9-47.2-41.7-84.7-44.6-35.5-2.8-74.3 20.7-88.5 20.7-15 0-49.4-19.7-76.4-19.7C63.3 141.2 4 184.8 4 273.5q0 39.3 14.4 81.2c12.8 36.7 59 126.7 107.2 125.2 25.2-.6 43-17.9 75.8-17.9 31.8 0 48.3 17.9 76.4 17.9 48.6-.7 90.4-82.5 102.6-119.3-65.2-30.7-61.7-90-61.7-91.9zm-56.6-164.2c27.3-32.4 24.8-61.9 24-72.5-24.1 1.4-52 16.4-67.9 34.9-17.5 19.8-27.8 44.3-25.6 71.9 26.1 2 49.9-11.4 69.5-34.3z"/></svg><span><small>Удахгүй</small>App Store</span></span>
                <a class="btn" href="https://play.google.com/store/apps/details?id=mn.carhealth.app" target="_blank" rel="noopener"><svg viewBox="0 0 512 512" width="22" height="24" aria-hidden="true"><path fill="#00d3ff" d="M48 59.5v393c0 9 4.7 16.3 11.5 20.2L285 256 59.5 39.3C52.7 43.200 48 50.500 48 59.500z"/><path fill="#00f076" d="M366 177.400 285 256l81 78.600 91.800-52.200c19.300-11 19.300-29 0-40L366 177.400z" transform="translate(0 0)"/><path fill="#ff3a44" d="M285 256 59.500 472.700c7.600 4.300 17.400 4.100 28-1.900L366 334.600 285 256z"/><path fill="#ffd500" d="M285 256 366 177.400 87.500 40.200c-10.600-6-20.400-6.200-28-1.900L285 256z"/></svg><span><small>Татаж авах</small>Google Play</span></a>
            </div>
            <div class="trustline"><span>Апп үнэгүй</span><span>Дэлгүүр бүр админаар баталгаажсан</span><span>Төлбөр дэлгүүрт шууд</span></div>
        </div>
        <div class="phone"><img src="/images/app-screen.jpg" alt="Авто Сэлбэг аппын нүүр хуудас"></div>
    </div>
</section>

<section id="how">
    <div class="wrap">
        <div class="eyebrow">Хэрхэн ажилладаг вэ</div>
        <h2>Дөрвөн энгийн алхам</h2>
        <div class="grid4">
            <div class="step"><div class="num">01</div><h3>Машинаа бүртгэ</h3><p>Загвар, он, рамын дугаараа нэг удаа оруулна.</p></div>
            <div class="step"><div class="num">02</div><h3>Хүсэлт илгээ</h3><p>Хэрэгтэй сэлбэгээ зурагтай нь бичээд илгээнэ.</p></div>
            <div class="step"><div class="num">03</div><h3>Саналаа харьцуул</h3><p>Дэлгүүрүүдийн үнэ, үнэлгээ, баталгааг нэг дор харна.</p></div>
            <div class="step"><div class="num">04</div><h3>Сонгоод төл</h3><p>Очиж авах эсвэл хүргүүлэхээ сонгоод, дэлгүүрийн данс руу шилжүүлж төлнө.</p></div>
        </div>
    </div>
</section>

<section class="alt" id="users">
    <div class="wrap">
        <div class="eyebrow">Машин эзэмшигчдэд</div>
        <h2>Зах, дэлгүүрээр явж үнэт цагаа үрэлгүйгээр сэлбэгээ хялбар, шуурхай олоорой</h2>
        <div class="grid4">
            <div class="card"><div class="ico">✓</div><h3>Зөвхөн тохирох сэлбэг</h3><p>Машинаа бүртгүүлбэл буруу сэлбэг авах эрсдэл багасна.</p></div>
            <div class="card"><div class="ico">▥</div><h3>Үнэ харьцуулах</h3><p>Олон дэлгүүрийн саналаас хамгийн тохиромжтойг нь сонгоно.</p></div>
            <div class="card"><div class="ico">☆</div><h3>Үнэлгээ ба баталгаа</h3><p>Дэлгүүр бүрийн үнэлгээ, баталгааны хугацааг харна.</p></div>
            <div class="card"><div class="ico">◔</div><h3>Цаг хэмнэлт</h3><p>Дэлгүүр дэлгүүрээр явж, утсаар асуух шаардлагагүй.</p></div>
        </div>
        <div class="users-extra">
            <h3 class="subh">Ямар сэлбэг хүсч болох вэ?</h3>
            <div class="chips"><span>Тоормосны колодка</span><span>Тосны шүүлтүүр</span><span>Агаарын шүүлтүүр</span><span>Амортизатор</span><span>Гэрлийн чийдэн</span><span>Аккумулятор</span><span>Ремень</span><span>Тоормосны диск</span></div>
            <p class="chips-note">Жишээ. Машиныхаа загвар, оноор тохирох дурын сэлбэгийг зурагтай нь хүсэж болно.</p>
        </div>
    </div>
</section>

<section class="cta">
    <div class="wrap">
        <div>
            <h2>Сэлбэгээ одоо ав, төлбөрөө дэлгүүрийн данс руу шилжүүл</h2>
            <p>Саналаа сонгоод баталгаажуулахад дэлгүүрийн данс, гүйлгээний утга (CH- код) апп дээр харагдана. Мөнгө аппаар дамжихгүй — та шууд дэлгүүрт шилжүүлнэ.</p>
            <div class="note"><span>StorePay, Pocket-оор хуваан төлөх боломж удахгүй нэмэгдэнэ:</span><span class="pay"><img src="/images/storepay.svg" alt="" class="sp"><b>StorePay</b></span><span class="pay"><img src="/images/pocket.png" alt="Pocket" class="pk"></span></div>
        </div>
    </div>
</section>

<section class="dark" id="shops">
    <div class="wrap">
        <div>
            <div class="eyebrow">Сэлбэгийн дэлгүүрүүдэд</div>
            <h2>Таны зарж буй сэлбэгийг хэрэглэгчдэд шууд хүргэнэ</h2>
            <p>Бараагаа нэг бүрчлэн бүртгэх шаардлагагүй. Хэрэглэгчийн хүсэлтэд үнийн санал илгээхэд л хангалттай.</p>
            <a href="#contact" class="btn o">Дэлгүүрээ бүртгүүлэх</a>
        </div>
        <div>
            <div class="feat"><b>Шинэ үйлчлүүлэгчид</b>Таны борлуулж буй сэлбэгийн хүсэлт мэдэгдлээр шууд ирнэ.</div>
            <div class="feat"><b>Хуваан төлөх (удахгүй)</b>StorePay, Pocket холбогдсоны дараа хэрэглэгч үнэтэй сэлбэгээ хувааж төлөх боломжтой болно.</div>
            <div class="feat"><b>Засварын газрууд</b>Сэлбэг тогтмол авдаг засварын газрууд таны байнгын үйлчлүүлэгч болно.</div>
            <div class="feat"><b>Эхний жил сарын төлбөргүй</b>Зөвхөн аппаар дамжсан борлуулалтаас шимтгэл авна.</div>
            <div class="ex"><b>Жишээ тооцоо:</b> 150,000₮-ийн сэлбэгийг аппаар дамжуулан зарбал зөвхөн тухайн борлуулалтын шимтгэл тооцогдоно. Эхний жил сарын тогтмол төлбөр 0₮.</div>
        </div>
    </div>
</section>

<section id="repair">
    <div class="wrap">
        <div class="eyebrow">Засварын газруудад</div>
        <h2>Засварын газар ч хүсэлтэд санал илгээж, шинэ үйлчлүүлэгчтэй болно</h2>
        <div class="grid4">
            <div class="card"><div class="ico">◉</div><h3>Хүсэлт мэдэгдлээр ирнэ</h3><p>Машин эзэмшигчийн сэлбэгийн хүсэлт мэдэгдлээр шууд ирнэ. Зураг, тайлбар хамт харагдана.</p></div>
            <div class="card"><div class="ico">✎</div><h3>Үнийн санал илгээнэ</h3><p>Хүсэлтэд тохирох сэлбэг, үнэ, нөхцлөө санал болгоно. Хэрэглэгч саналуудыг харьцуулж сонгоно.</p></div>
            <div class="card"><div class="ico">⚙</div><h3>Захиалгаа удирдана</h3><p>Санал сонгогдвол захиалга үүснэ. Төлбөр орсныг баталгаажуулж, сэлбэгээ хүлээлгэн өгнө.</p></div>
            <div class="card"><div class="ico">✓</div><h3>Админаар бүртгэнэ</h3><p>Засварын газрыг админ бүртгэж, банкны дансыг нь баталгаажуулна. Бидэнтэй холбогдож бүртгүүлнэ үү.</p></div>
        </div>
        <p style="margin-top:24px"><a href="#contact" class="btn o">Засварын газраа бүртгүүлэх</a></p>
    </div>
</section>

<section class="alt" id="trust">
    <div class="wrap">
        <div class="eyebrow">Итгэл ба аюулгүй байдал</div>
        <h2>Яагаад Car Health-д итгэж болох вэ</h2>
        <div class="trustgrid">
            <div class="trustbox"><h3>Баталгаажсан дэлгүүрүүд</h3><p>Дэлгүүр, засварын газар бүрийг админ гараар бүртгэж, банкны дансыг нь баталгаажуулна. Данс солих хүсэлтийг ч админ зөвшөөрсний дараа л хэрэгжүүлнэ.</p></div>
            <div class="trustbox"><h3>Төлбөр аппаар дамжихгүй</h3><p>Таны мөнгө шууд дэлгүүрийн данс руу шилжинэ. Захиалга бүр CH- кодтой бөгөөд төлсөн, хүлээн авсан түүх хадгалагдана.</p></div>
            <div class="trustbox"><h3>Гомдлыг хянана</h3><p>Асуудал гарвал захиалгын дэлгэрэнгүйгээс дэлгүүртэй холбогдоно. Маргааныг бид хүлээн авч, шаардлагатай бол бүртгэлд арга хэмжээ авна.</p></div>
        </div>
        <div class="contactrow">
            <a href="tel:+97677001122">Утас: 7700 1122</a>
            <a href="mailto:carhealth.mn@gmail.com">carhealth.mn@gmail.com</a>
            <a href="/terms">Үйлчилгээний нөхцөл</a>
            <a href="/privacy">Нууцлалын бодлого</a>
        </div>
    </div>
</section>

<section>
    <div class="faq">
        <h2>Түгээмэл асуултууд</h2>
        <details><summary>Сэлбэг машинд минь тохирохгүй бол яах вэ?</summary><p>Буцаалт, солилтыг худалдагч дэлгүүртэй тохиролцож шийдвэрлэнэ. Апп дээрх захиалгын дэлгэрэнгүйгээс дэлгүүрийн утас, хаягийг харж холбогдоно уу. Маргаантай тохиолдолд бидэнд мэдэгдэж, гомдлыг хянан шийдвэрлэнэ.</p></details>
        <details><summary>Хүргэлт хийдэг үү?</summary><p>Хүргэлтийн боломж, бүс, хугацаа, үнийг санал ирүүлсэн дэлгүүр тогтоож, захиалга баталгаажуулахын өмнө апп дээр харуулна. Хүргэлтгүй дэлгүүрээс очиж авах нөхцөлтэй байж болно.</p></details>
        <details open><summary>Төлбөрөө хэрхэн төлөх вэ?</summary><p>Саналаа сонгосны дараа апп дээр дэлгүүрийн данс, гүйлгээний утга харагдана. Төлбөрөө дэлгүүрийн данс руу шууд шилжүүлнэ — мөнгө аппаар дамжихгүй.</p></details>
        <details><summary>Апп үнэгүй юу?</summary><p>Машин эзэмшигчидэд апп үнэгүй. Хүсэлт илгээх, үнийн санал харах, дэлгүүртэй холбогдоход төлбөр авахгүй.</p></details>
        <details><summary>Хэдэн дэлгүүрээс санал ирэх вэ?</summary><p>Хүсэлт илгээсний дараа тохирох дэлгүүр, засварын газрууд үнийн санал ирүүлнэ. Саналын тоо хүсэлт, байршил, сэлбэгийн төрлөөс хамаарна. Та бүх саналыг нэг дор харьцуулж, тохирохыг сонгоно.</p></details>
        <details><summary>Мөнгө аппаар дамжих уу?</summary><p>Үгүй. Төлбөр аппаар дамжихгүй — та сонгосон дэлгүүрийн данс руу шууд шилжүүлнэ.</p></details>
    </div>
</section>

<footer id="contact">
    <div class="wrap">
        <div><a href="/" class="logo"><img src="/images/logo.jpg" alt="Авто Сэлбэг"></a><div style="margin-top:12px">© {{ date('Y') }} Car Health</div></div>
        <div class="r"><strong>Холбоо барих</strong>
            <div class="ci"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg><span>Утас: <a href="tel:+97677001122">7700 1122</a></span></div>
            <div class="ci"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg><span>Имэйл: <a href="mailto:carhealth.mn@gmail.com">carhealth.mn@gmail.com</a></span></div>
            <br><a href="/terms">Үйлчилгээний нөхцөл</a> &middot; <a href="/privacy">Нууцлалын бодлого</a></div>
    </div>
</footer>
</body>
</html>
