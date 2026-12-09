@php
    $home = url(app()->getLocale());
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>إنشاء طلب | FORMA BY AZURE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600&family=Instrument+Serif:ital@0;1&family=Work+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="{{ asset('kaheel/home.css') }}?v=56" rel="stylesheet">
    <style>
        .order-card .ka-field { display: grid; gap: .35rem; margin-bottom: 1rem; }
        .order-card .ka-field span { font-size: .875rem; }
        .order-card .ka-field input,
        .order-card .ka-field textarea { width: 100%; border: 1px solid var(--border); background: var(--card); color: inherit; padding: .7rem .8rem; font: inherit; border-radius: 0; }
    </style>
</head>
<body>
    @include('kaheel.partials.public-header')
    <main class="order-page">
        <section class="order-card">
            <h1 class="auth-title" data-ar="طلب عميل فردي" data-en="Individual order">طلب عميل فردي</h1>
            <p class="order-lead" data-ar="أدخل بيانات وحدتك وارفع المخطط. فريقنا يدرس الطلب ويسند الباقة والسعر، ثم توقّع العقد وتدفع العربون." data-en="Enter your unit details and upload the plan. Our team reviews the request, assigns a package and price, then you sign the contract and pay the deposit.">أدخل بيانات وحدتك وارفع المخطط. فريقنا يدرس الطلب ويسند الباقة والسعر، ثم توقّع العقد وتدفع العربون.</p>
        </section>
        <section class="order-card">
            <h2 data-ar="بيانات الوحدة" data-en="Unit details">بيانات الوحدة</h2>
            <label class="ka-field"><span data-ar="المدينة" data-en="City">المدينة</span>
                <input id="city" required maxlength="120" data-ar-ph="الرياض" data-en-ph="Riyadh">
            </label>
            <label class="ka-field"><span data-ar="رقم أو اسم الوحدة" data-en="Unit number or name">رقم أو اسم الوحدة</span>
                <input id="unit_no" required maxlength="80" data-ar-ph="A-12" data-en-ph="A-12">
            </label>
            <label class="ka-field"><span data-ar="المساحة (م²)" data-en="Area (m²)">المساحة (م²)</span>
                <input id="squar_meters" type="number" min="0" step="0.01">
            </label>
            <label class="ka-field"><span data-ar="عدد الغرف" data-en="Bedrooms">عدد الغرف</span>
                <input id="bedrooms_number" type="number" min="0" step="1">
            </label>
            <label class="ka-field"><span data-ar="ملاحظات للفريق (اختياري)" data-en="Notes for the team (optional)">ملاحظات للفريق (اختياري)</span>
                <textarea id="customer_notes" rows="4" maxlength="2000"></textarea>
            </label>
            <h3 data-ar="مخطط الوحدة (إلزامي)" data-en="Unit plan (required)">مخطط الوحدة (إلزامي)</h3>
            <div class="ka-drop" data-ka-drop data-max="5" data-max-mb="20">
                <div class="ka-drop-zone" data-browse>
                    <strong data-ar="اسحب الملفات هنا أو اضغط للاختيار" data-en="Drop files here or click to browse">اسحب الملفات هنا أو اضغط للاختيار</strong>
                    <span data-ar="صور أو PDF — حتى 5 ملفات" data-en="Images or PDF — up to 5 files">صور أو PDF — حتى 5 ملفات</span>
                </div>
                <div class="ka-drop-list" data-list></div>
                <input class="order-file" id="plans" type="file" accept="image/*,.jpg,.jpeg,.jfif,.png,.webp,.gif,.bmp,.tif,.tiff,.heic,.heif,.avif,.pdf,application/pdf" multiple required>
            </div>
            <p class="auth-alert" id="order-alert" hidden></p>
            <button class="btn btn-lg btn-primary auth-submit" type="button" id="submit-order" data-ar="إرسال للدراسة" data-en="Send for review">إرسال للدراسة</button>
            <p class="order-lead" data-ar="{{ $deliveryAr }}" data-en="{{ $deliveryEn }}">{{ $deliveryAr }}</p>
        </section>
    </main>
    <script>
        const locale = @json(app()->getLocale());
        const root = document.documentElement;
        let lang = "ar";
        function applyLang(next) {
            lang = next;
            root.lang = next;
            root.dir = next === "en" ? "ltr" : "rtl";
            document.querySelectorAll("[data-ar]").forEach((node) => {
                node.textContent = next === "en" ? (node.dataset.en || node.dataset.ar) : node.dataset.ar;
            });
            document.querySelectorAll("[data-ar-ph]").forEach((node) => {
                node.placeholder = next === "en" ? (node.dataset.enPh || "") : (node.dataset.arPh || "");
            });
            const label = document.getElementById("lang-label");
            if (label) label.textContent = next === "en" ? "ع" : "EN";
            localStorage.setItem("forma-lang", next === "en" ? "en" : "ar");
        }
        document.getElementById("lang-toggle")?.addEventListener("click", () => applyLang(lang === "ar" ? "en" : "ar"));
        document.getElementById("submit-order").addEventListener("click", async () => {
            const alertBox = document.getElementById("order-alert");
            const city = document.getElementById("city").value.trim();
            const unitNo = document.getElementById("unit_no").value.trim();
            const files = Array.from(document.getElementById("plans").files || []);
            alertBox.hidden = true;
            if (!city || !unitNo) {
                alertBox.hidden = false;
                alertBox.className = "auth-alert is-error";
                alertBox.textContent = lang === "ar" ? "أدخل المدينة ورقم أو اسم الوحدة." : "Enter the city and the unit number or name.";
                return;
            }
            if (!files.length) {
                alertBox.hidden = false;
                alertBox.className = "auth-alert is-error";
                alertBox.textContent = lang === "ar" ? "مخطط الوحدة إلزامي." : "The unit plan is required.";
                return;
            }
            const body = new FormData();
            body.append("city", city);
            body.append("unit_no", unitNo);
            body.append("squar_meters", document.getElementById("squar_meters").value);
            body.append("bedrooms_number", document.getElementById("bedrooms_number").value);
            body.append("customer_notes", document.getElementById("customer_notes").value);
            files.forEach((file) => body.append("plans[]", file));
            const submit = document.getElementById("submit-order");
            submit.disabled = true;
            const response = await fetch("/" + locale + "/order", {
                method: "POST",
                headers: { "Accept": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content },
                body
            });
            const data = await response.json().catch(() => null);
            if (!data || data.status !== true) {
                submit.disabled = false;
                alertBox.hidden = false;
                alertBox.className = "auth-alert is-error";
                alertBox.textContent = (data && data.message) || (lang === "ar" ? "تعذر إرسال الطلب." : "The order could not be sent.");
                return;
            }
            location.assign("/" + locale + "/orders/" + data.items.id);
        });
        applyLang(localStorage.getItem("forma-lang") === "en" ? "en" : "ar");
    </script>
    @include('kaheel.partials.forma-footer')
</body>
</html>
