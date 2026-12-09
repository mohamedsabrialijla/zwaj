<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>المسار قيد التجهيز | FORMA BY AZURE</title>
    <link href="{{ asset('kaheel/home.css') }}?v=56" rel="stylesheet">
</head>
<body>
    @include('kaheel.partials.public-header')
    <main class="order-page">
        <section class="order-card">
            <h1 class="auth-title" data-ar="هذا المسار قيد التجهيز" data-en="This path is being prepared">هذا المسار قيد التجهيز</h1>
            <p class="order-lead" data-ar="حسابك من نوع مختلف عن العميل الفردي. سنفتح هذا المسار لاحقاً." data-en="Your account type is different from the individual customer. This path will open later.">حسابك من نوع مختلف عن العميل الفردي. سنفتح هذا المسار لاحقاً.</p>
            <a class="btn btn-primary" href="{{ url(app()->getLocale().'/orders') }}" data-ar="طلباتي" data-en="My orders">طلباتي</a>
        </section>
    </main>
    <script>
        const root = document.documentElement;
        document.getElementById("lang-toggle")?.addEventListener("click", () => {
            const en = root.lang !== "en";
            root.lang = en ? "en" : "ar";
            root.dir = en ? "ltr" : "rtl";
            document.querySelectorAll("[data-ar]").forEach((node) => { node.textContent = en ? node.dataset.en : node.dataset.ar; });
            document.getElementById("lang-label").textContent = en ? "ع" : "EN";
            localStorage.setItem("forma-lang", en ? "en" : "ar");
        });
        if (localStorage.getItem("forma-lang") === "en") document.getElementById("lang-toggle")?.click();
    </script>
    @include('kaheel.partials.forma-footer')
</body>
</html>
