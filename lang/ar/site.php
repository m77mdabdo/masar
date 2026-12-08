<?php

declare(strict_types=1);

// Source language. Every key here must exist in all six editions
// (tests/Feature/I18n/TranslationParityTest.php).

return [
    'ad' => [
        'label' => 'إعلان',
    ],
    'article' => [
        'by' => 'بقلم :name',
        'duration' => ':minutes دقيقة',
        'duration_short' => ':minutes د',
        'reading_time' => ':minutes دقيقة قراءة',
        'updated' => 'آخر تحديث',
    ],
    'count' => [
        'opportunities' => '{0} لا فرص|{1} فرصة واحدة|{2} فرصتان|[3,10] :count فرص|[11,*] :count فرصة',
        'results' => '{0} لا نتائج|{1} نتيجة واحدة|{2} نتيجتان|[3,10] :count نتائج|[11,*] :count نتيجة',
        'stories' => '{0} لا مواد|{1} مادة واحدة|{2} مادتان|[3,10] :count مواد|[11,*] :count مادة',
    ],
    'data' => [
        'as_of' => 'حتى',
        'no_unsourced' => 'لا نعرض رقمًا بلا مصدر وتاريخ.',
        'no_unsourced_share' => 'لا نعرض نسبة بلا مصدر وتاريخ.',
    ],
    'demo' => [
        'badge' => 'نسخة تجريبية',
        'long' => 'المحتوى المعروض لأغراض العرض فقط وليس تغطية صحفية منشورة.',
        'short' => 'للعرض فقط',
    ],
    'footer' => [
        'back_to_top' => 'إلى الأعلى',
        'cookies' => 'سياسة ملفات الارتباط',
        'editorial_standards' => 'معايير التحرير',
        'explore' => 'استكشف',
        'follow' => 'تابعنا',
        'legal' => 'قانوني',
        'people_photos' => 'في هذه النسخة التجريبية، صور الأشخاص صور أرشيفية ولا تُظهر الأشخاص المذكورين.',
        'photo_credits' => 'الصور: مساهمون في Unsplash وPexels. تُنسب كل صورة إلى مصوّرها في صفحة المادة.',
        'platform' => 'المنصة',
        'privacy' => 'سياسة الخصوصية',
        'rights' => 'جميع الحقوق محفوظة.',
        'tagline_1' => 'منظور عالمي.',
        'tagline_2' => 'ميزة إقليمية.',
        'terms' => 'شروط الاستخدام',
    ],
    'form' => [
        'email' => 'البريد الإلكتروني',
        'email_invalid' => 'هذا البريد الإلكتروني غير صالح.',
        'email_required' => 'أدخل بريدك الإلكتروني.',
        'email_too_long' => 'هذا البريد الإلكتروني طويل أكثر من اللازم.',
        'honeypot' => 'لا تملأ هذا الحقل',
        'not_sent' => 'تعذّر إرسال النموذج.',
    ],
    'market' => [
        'indicators' => 'مؤشرات السوق',
        'pulse' => 'نبض السوق',
    ],
    'nav' => [
        'about' => 'من نحن',
        'close' => 'إغلاق',
        'contact' => 'تواصل',
        'home' => 'الرئيسية',
        'main' => 'التنقل الرئيسي',
        'menu' => 'القائمة',
        'mobile' => 'تنقل الجوال',
        'newsletter' => 'النشرة',
        'open_menu' => 'فتح القائمة',
        'quick_links' => 'روابط سريعة',
        'search' => 'بحث',
    ],
    'newsletter' => [
        'band_audience' => 'مكتوبة لقادة الأعمال والمستثمرين وصنّاع القرار.',
        'band_body' => 'ملخص أسبوعي لما تغيّر في السوق السعودية، ولماذا يهم.',
        'band_title' => 'من المعلومة إلى الفرصة، كل أسبوع',
        'check_inbox' => 'تفقّد بريدك: أرسلنا رسالة لتأكيد الاشتراك.',
        'subscribe' => 'اشترك',
        'subscribe_cta' => 'اشترك في النشرة',
    ],
    'pagination' => [
        'label' => 'التنقل بين الصفحات',
        'next' => 'التالي',
        'page_of' => 'صفحة :current من :last',
        'previous' => 'السابق',
    ],
    'skip_to_content' => 'تخطَّ إلى المحتوى',
    'switcher' => [
        'front_page_only' => 'هذه الصفحة غير متاحة بالعربية — الصفحة الرئيسية',
        'label' => 'اللغة',
    ],
    'trend' => [
        'down' => 'انخفاض',
        'flat' => 'بلا تغير',
        'up' => 'ارتفاع',
    ],
    'translation' => [
        'badge' => 'ترجمة آلية',
        'long' => 'نصوص هذه النسخة تُرجمت بمساعدة آلية ولم يراجعها متحدث أصلي بعد. المرجع عند أي اختلاف هو النص العربي.',
        'short' => 'المرجع هو النص العربي',
    ],
    'ui' => [
        'all' => 'الكل',
        'companies' => 'شركات',
        'image_unavailable' => 'صورة غير متوفرة',
        'latest' => 'أحدث المواد',
        'people' => 'أشخاص',
        'topics' => 'موضوعات',
        'unknown_initial' => '؟',
    ],
    'video' => [
        'download' => 'تنزيل الملف',
        'play' => 'تشغيل: :title',
        'silent' => 'مقطع بلا صوت.',
        'unsupported' => 'متصفحك لا يدعم تشغيل هذا المقطع.',
    ],
];
