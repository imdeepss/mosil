<?php

// Get params from URL (rewritten via .htaccess)
$categorySlug = isset($_GET['category']) ? $_GET['category'] : '';
$type = isset($_GET['type']) ? $_GET['type'] : 'industry'; // 'industry' or 'product'

if (!function_exists('plCleanText')) {
    /**
     * Decode stored HTML entities (including &nbsp;) and normalize whitespace cleanly.
     */
    function plCleanText($raw)
    {
        $text = strip_tags((string)$raw);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\x{00A0}/u', ' ', $text);
        return trim(preg_replace('/\s+/u', ' ', $text));
    }
}

// Fetch category details from database
$categoryDetails = getCategoryDetailsBySlug($categorySlug);
$metaDescription = '';
$categoryDesc = '';
$categoryImage = '';

if ($categoryDetails) {
    $categoryName = plCleanText($categoryDetails['mcat_name'] ?? '');
    $categoryDesc = plCleanText($categoryDetails['mcat_desc'] ?? '');
    $categoryImage = trim((string)($categoryDetails['mcat_image'] ?? ''));
    $rawMetaDesc = plCleanText($categoryDetails['meta_description'] ?? '');
    $metaDescription = $rawMetaDesc;
    $pageTitle = !empty($categoryDetails['meta_title'])
        ? plCleanText($categoryDetails['meta_title'])
        : $categoryName . ($type === 'product' ? ' - Products | MOSIL' : ' - Industry Solutions | MOSIL');
} else {
    $categoryName = ucwords(str_replace('-', ' ', $categorySlug));
    if (empty($categoryName)) {
        $categoryName = 'All Products';
    }
    $pageTitle = $categoryName . ' - Products | MOSIL';
}

// Breadcrumb Logic
$parentLink = SITE_URL . '/product-finder';
$parentLabel = 'Product Finder';

if ($type === 'product') {
    $categoryLink = SITE_URL . '/product-finder/product-categories';
    $categoryLabel = 'Product Categories';
} else {
    $categoryLink = SITE_URL . '/product-finder/industry-categories';
    $categoryLabel = 'Industry Categories';
}

$productInfo = getProductsByCategorySlug($categorySlug);
$subCategories = getSubCategoriesByMainCategory($categorySlug);
$totalFoundCount = (int)($productInfo['total_found'] ?? 0);
$subCategoryCount = is_array($subCategories) ? count($subCategories) : 0;

// Dynamic panoramic industrial backdrop (wide full-color photo) + dynamic category visual card (mcat_image)
$heroBackdropDesktop = ($type === 'product')
    ? SITE_URL . '/assets/images/banners/product-categories.png'
    : SITE_URL . '/assets/images/banners/product-listing.png';
$heroBackdropMobile = ($type === 'product')
    ? SITE_URL . '/assets/images/banners/product-categories-mb4.png'
    : SITE_URL . '/assets/images/banners/mb-product-listing.png';

$categoryShowcaseImg = $categoryImage !== ''
    ? SITE_URL . '/assets/uploads/main-category/' . rawurlencode(ltrim(basename($categoryImage), '/'))
    : '';

// Accent phrase for two-tone headline: "<CategoryName>: <GoldTagline>"
$heroTagline = $categoryDesc !== ''
    ? $categoryDesc
    : ($type === 'industry'
        ? 'performance multiplied for demanding industrial operations.'
        : 'specialty formulations engineered for lasting reliability.');

// Concise subheadline: use DB meta_description when meaningful, otherwise synthesize from live counts
$bannerLeadCopy = ($metaDescription !== '' && strcasecmp($metaDescription, $categoryName) !== 0)
    ? $metaDescription
    : ($type === 'industry'
        ? 'Specialty lubrication solutions engineered for higher uptime, extended equipment life, and lower total cost in ' . strtolower($categoryName) . ' operations.'
        : 'Explore ' . ($totalFoundCount > 0 ? $totalFoundCount . ' ' : '') . 'specialty ' . strtolower($categoryName) . ' formulations' . ($subCategoryCount > 0 ? ' across ' . $subCategoryCount . ' specialized series' : '') . ' engineered to protect critical assets and maximize productivity.');

$heroProofLine = ($type === 'industry')
    ? 'Proven in demanding ' . strtolower($categoryName) . ' environments.'
    : 'Proven across high-load industrial applications.';

?>
<!-- Dynamic Split Hero Banner (Unified for Product & Industry Pages) -->
<section class="relative w-full overflow-hidden bg-[#1A3B1B] text-white border-b-[3px] border-[#F4C300]">
    <!-- Full-Color Panoramic Industrial Backdrop (Crystal-clear on right, clean green fade on left) -->
    <div class="absolute inset-0 z-0 pointer-events-none">
        <img
            src="<?php echo htmlspecialchars($heroBackdropDesktop, ENT_QUOTES, 'UTF-8'); ?>"
            alt="<?php echo htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8'); ?>"
            class="hidden md:block w-full h-full object-cover object-right"
            fetchpriority="high">
        <img
            src="<?php echo htmlspecialchars($heroBackdropMobile, ENT_QUOTES, 'UTF-8'); ?>"
            alt="<?php echo htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8'); ?>"
            class="block md:hidden w-full h-full object-cover object-center opacity-45"
            fetchpriority="high">

        <!-- Left-only Botanical Green Fade: reaches 0% opacity by 64% so right photography renders crisp & vibrant -->
        <div class="hidden md:block absolute inset-0"
             style="background: linear-gradient(90deg, #1A3B1B 0%, #1A3B1B 34%, rgba(26, 59, 27, 0.90) 47%, rgba(26, 59, 27, 0.35) 58%, rgba(26, 59, 27, 0) 68%);"></div>
        <div class="md:hidden absolute inset-0"
             style="background: linear-gradient(180deg, rgba(26, 59, 27, 0.88) 0%, rgba(26, 59, 27, 0.78) 55%, rgba(26, 59, 27, 0.94) 100%);"></div>
    </div>

    <!-- Banner Foreground Grid -->
    <div class="container relative z-10 flex flex-col justify-between pt-[120px] pb-8 sm:pt-[126px] sm:pb-10 lg:pt-[130px] lg:pb-10 min-h-[420px] lg:min-h-[450px]">
        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-8">
            <div class="max-w-2xl">
                <!-- Editorial Breadcrumb -->
                <nav class="mb-5 flex flex-wrap items-center gap-1.5 text-[12px] sm:text-[13px] text-white/80" aria-label="Banner Breadcrumb">
                    <a href="<?php echo SITE_URL; ?>/" class="hover:text-[#F4C300] transition-colors">Home</a>
                    <span class="text-white/45">&rsaquo;</span>
                    <a href="<?php echo htmlspecialchars($categoryLink, ENT_QUOTES, 'UTF-8'); ?>" class="hover:text-[#F4C300] transition-colors">
                        <?php echo htmlspecialchars($categoryLabel, ENT_QUOTES, 'UTF-8'); ?>
                    </a>
                    <span class="text-white/45">&rsaquo;</span>
                    <span class="text-[#F4C300] font-bold"><?php echo htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8'); ?></span>
                </nav>

                <!-- Headline + Lead Description -->
                <h1 class="font-bold text-[28px] sm:text-[36px] lg:text-[42px] leading-[1.14] text-white">
                    <?php echo htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8'); ?>:
                    <span class="text-[#F4C300] block sm:inline mt-1 sm:mt-0">
                        <?php echo htmlspecialchars($heroTagline, ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                </h1>

                <p class="mt-3.5 text-[14px] sm:text-[16px] leading-[1.6] text-white/90 max-w-xl font-normal">
                    <?php echo htmlspecialchars($bannerLeadCopy, ENT_QUOTES, 'UTF-8'); ?>
                </p>
            </div>
        </div>

        <!-- Bottom Strip: 3 Ruled Trust Pillars Left + Crisp Category Visual & Proof Callout Right -->
        <div class="mt-8 pt-5 border-t border-white/20 flex flex-col lg:flex-row lg:items-end justify-between gap-6">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-0 max-w-2xl w-full bg-[#1A3B1B]/65 md:bg-transparent backdrop-blur-[2px] md:backdrop-blur-none p-3 sm:p-0 rounded-[4px]">
                <!-- Pillar 1 -->
                <div class="sm:pr-6 sm:border-r sm:border-white/25">
                    <div class="text-[18px] sm:text-[20px] font-bold text-[#F4C300] leading-tight">
                        <?php echo $totalFoundCount > 0 ? $totalFoundCount . ' Formulations' : 'Proven Range'; ?>
                    </div>
                    <div class="mt-0.5 text-xs sm:text-[13px] text-white/85">
                        Higher equipment reliability
                    </div>
                </div>

                <!-- Pillar 2 -->
                <div class="sm:px-6 sm:border-r sm:border-white/25">
                    <div class="text-[18px] sm:text-[20px] font-bold text-white leading-tight">
                        <?php echo $subCategoryCount > 0 ? $subCategoryCount . ' Application Series' : 'Lower TCO'; ?>
                    </div>
                    <div class="mt-0.5 text-xs sm:text-[13px] text-white/85">
                        Reduced maintenance cost
                    </div>
                </div>

                <!-- Pillar 3 -->
                <div class="sm:pl-6">
                    <div class="text-[18px] sm:text-[20px] font-bold text-white leading-tight">
                        Since 1971
                    </div>
                    <div class="mt-0.5 text-xs sm:text-[13px] text-white/85">
                        More uptime &amp; productivity
                    </div>
                </div>
            </div>

            <!-- Right Dynamic Category Visual + Proof Callout -->
            <div class="self-start lg:self-end flex items-end gap-3 shrink-0">
                <?php if ($categoryShowcaseImg !== ''): ?>
                    <div class="hidden sm:block w-[74px] h-[90px] rounded-[4px] overflow-hidden border-2 border-[#F4C300] bg-white shadow-lg shrink-0">
                        <img
                            src="<?php echo htmlspecialchars($categoryShowcaseImg, ENT_QUOTES, 'UTF-8'); ?>"
                            alt="<?php echo htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8'); ?>"
                            onerror="this.parentElement.style.display='none';"
                            class="w-full h-full object-cover object-center">
                    </div>
                <?php endif; ?>
                <div class="bg-[#1A3B1B]/95 border-l-[3px] border-[#F4C300] px-4 py-2.5 max-w-xs shadow-lg">
                    <p class="text-[12px] sm:text-[13px] leading-snug text-white">
                        <?php echo htmlspecialchars($heroProofLine, ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                    <p class="mt-0.5 text-[12px] sm:text-[13px] font-bold text-[#F4C300]">
                        MOSIL = Performance Multiplied.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Static Band 1: Ruled Industrial Challenge Matrix ("What's holding you back?") -->
<section class="bg-[#FAFAFA] border-b border-[#DEDEDE] py-8 sm:py-10">
    <div class="container">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-center">
            <!-- Left Column -->
            <div class="lg:col-span-3">
                <span class="block text-[10px] sm:text-[11px] font-bold uppercase tracking-[0.14em] text-[#757575]">
                    Top Performance Problems
                </span>
                <h2 class="mt-1.5 text-[24px] sm:text-[26px] font-normal leading-[1.2] text-[#1A3B1B]">
                    What's
                    <span class="font-bold border-b-[3px] border-[#F4C300] pb-0.5">holding you back?</span>
                </h2>
                <p class="mt-3 text-xs sm:text-[13px] leading-relaxed text-[#666666]">
                    Common lubrication challenges that impact equipment reliability and production efficiency.
                </p>
            </div>

            <!-- Right Unified 4-Cell Ruled Ledger Grid -->
            <div class="lg:col-span-9 bg-white border border-[#DEDEDE] rounded-[4px] grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-[#DEDEDE]">
                <!-- Challenge 01 -->
                <button
                    type="button"
                    class="open-global-contact-modal group relative flex flex-col justify-between p-5 text-left hover:bg-[#FEF9E6]/50 transition-colors cursor-pointer"
                    data-modal-eyebrow="CHALLENGE DIAGNOSTIC"
                    data-modal-title="Solve Bearing Failure Under Load"
                    data-subject="Bearing Failure Consultation (<?php echo htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8'); ?>)">
                    <div>
                        <div class="flex items-center justify-between text-[#757575] mb-3">
                            <span class="text-[11px] font-bold tracking-[0.12em]">01</span>
                            <svg class="w-5 h-5 text-[#1A3B1B]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                <circle cx="12" cy="12" r="9" />
                                <circle cx="12" cy="12" r="3.5" />
                                <circle cx="12" cy="5.5" r="0.7" fill="currentColor" />
                                <circle cx="12" cy="18.5" r="0.7" fill="currentColor" />
                                <circle cx="5.5" cy="12" r="0.7" fill="currentColor" />
                                <circle cx="18.5" cy="12" r="0.7" fill="currentColor" />
                            </svg>
                        </div>
                        <h3 class="text-[15px] font-bold leading-snug text-[#1C1C1C]">
                            Bearing failure under heavy load
                        </h3>
                        <p class="mt-1.5 text-xs leading-relaxed text-[#666666]">
                            Premature seizure &amp; film breakdown under shock stress.
                        </p>
                    </div>
                    <span class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-[#1A3B1B] group-hover:translate-x-0.5 transition-transform">
                        <span>Consult Engineer</span>
                        <span>&rarr;</span>
                    </span>
                    <span class="absolute bottom-0 left-0 h-[3px] w-0 bg-[#F4C300] group-hover:w-full transition-all duration-300"></span>
                </button>

                <!-- Challenge 02 -->
                <button
                    type="button"
                    class="open-global-contact-modal group relative flex flex-col justify-between p-5 text-left hover:bg-[#FEF9E6]/50 transition-colors cursor-pointer"
                    data-modal-eyebrow="CHALLENGE DIAGNOSTIC"
                    data-modal-title="Prevent Contamination &amp; Water Ingress"
                    data-subject="Water & Scale Washout Consultation (<?php echo htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8'); ?>)">
                    <div>
                        <div class="flex items-center justify-between text-[#757575] mb-3">
                            <span class="text-[11px] font-bold tracking-[0.12em]">02</span>
                            <svg class="w-5 h-5 text-[#1A3B1B]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3.5C12 3.5 6 10.2 6 14.5a6 6 0 1012 0c0-4.3-6-11-6-11z" />
                            </svg>
                        </div>
                        <h3 class="text-[15px] font-bold leading-snug text-[#1C1C1C]">
                            Scale, dust &amp; water ingress
                        </h3>
                        <p class="mt-1.5 text-xs leading-relaxed text-[#666666]">
                            Washout, corrosion &amp; abrasive contaminant entry.
                        </p>
                    </div>
                    <span class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-[#1A3B1B] group-hover:translate-x-0.5 transition-transform">
                        <span>Consult Engineer</span>
                        <span>&rarr;</span>
                    </span>
                    <span class="absolute bottom-0 left-0 h-[3px] w-0 bg-[#F4C300] group-hover:w-full transition-all duration-300"></span>
                </button>

                <!-- Challenge 03 -->
                <button
                    type="button"
                    class="open-global-contact-modal group relative flex flex-col justify-between p-5 text-left hover:bg-[#FEF9E6]/50 transition-colors cursor-pointer"
                    data-modal-eyebrow="CHALLENGE DIAGNOSTIC"
                    data-modal-title="Stabilize High-Temperature Operations"
                    data-subject="High Temperature Lubrication Consultation (<?php echo htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8'); ?>)">
                    <div>
                        <div class="flex items-center justify-between text-[#757575] mb-3">
                            <span class="text-[11px] font-bold tracking-[0.12em]">03</span>
                            <svg class="w-5 h-5 text-[#1A3B1B]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14 14.76V5a2 2 0 10-4 0v9.76a3.5 3.5 0 104 0z" />
                                <circle cx="12" cy="17.5" r="1.1" fill="currentColor" />
                            </svg>
                        </div>
                        <h3 class="text-[15px] font-bold leading-snug text-[#1C1C1C]">
                            High operating temperature
                        </h3>
                        <p class="mt-1.5 text-xs leading-relaxed text-[#666666]">
                            Thermal oxidation, oil bleed &amp; frequent re-greasing.
                        </p>
                    </div>
                    <span class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-[#1A3B1B] group-hover:translate-x-0.5 transition-transform">
                        <span>Consult Engineer</span>
                        <span>&rarr;</span>
                    </span>
                    <span class="absolute bottom-0 left-0 h-[3px] w-0 bg-[#F4C300] group-hover:w-full transition-all duration-300"></span>
                </button>

                <!-- Challenge 04 -->
                <button
                    type="button"
                    class="open-global-contact-modal group relative flex flex-col justify-between p-5 text-left hover:bg-[#FEF9E6]/50 transition-colors cursor-pointer"
                    data-modal-eyebrow="CHALLENGE DIAGNOSTIC"
                    data-modal-title="Reduce Friction &amp; Gear Wear"
                    data-subject="Gear & Metal Wear Consultation (<?php echo htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8'); ?>)">
                    <div>
                        <div class="flex items-center justify-between text-[#757575] mb-3">
                            <span class="text-[11px] font-bold tracking-[0.12em]">04</span>
                            <svg class="w-5 h-5 text-[#1A3B1B]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <circle cx="12" cy="12" r="3" />
                            </svg>
                        </div>
                        <h3 class="text-[15px] font-bold leading-snug text-[#1C1C1C]">
                            Friction &amp; gear wear
                        </h3>
                        <p class="mt-1.5 text-xs leading-relaxed text-[#666666]">
                            Surface pitting, scuffing &amp; excessive power draw.
                        </p>
                    </div>
                    <span class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-[#1A3B1B] group-hover:translate-x-0.5 transition-transform">
                        <span>Consult Engineer</span>
                        <span>&rarr;</span>
                    </span>
                    <span class="absolute bottom-0 left-0 h-[3px] w-0 bg-[#F4C300] group-hover:w-full transition-all duration-300"></span>
                </button>
            </div>
        </div>
    </div>
</section>

<!-- Static Band 2: Plant-Wide Value Chain Timeline ("Where MOSIL works in your plant") -->
<section class="bg-[#EAECEA] border-b border-[#DEDEDE] py-8 sm:py-10">
    <div class="container">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-center">
            <!-- Left Heading -->
            <div class="lg:col-span-3">
                <span class="block text-[10px] sm:text-[11px] font-bold uppercase tracking-[0.14em] text-[#575757]">
                    Where MOSIL Works in Your Plant
                </span>
                <h2 class="mt-1.5 text-[24px] sm:text-[26px] font-normal leading-[1.2] text-[#1A3B1B]">
                    Lubrication solutions
                    <span class="font-bold border-b-[3px] border-[#F4C300] pb-0.5 inline-block">across your value chain.</span>
                </h2>
            </div>

            <!-- Right 5-Stage Sequential Engineering Track -->
            <div class="lg:col-span-9 relative">
                <!-- Continuous Connecting Track Line on Desktop -->
                <div class="hidden md:block absolute top-[21px] left-10 right-10 h-[2px] bg-[#AAB2A8]/65 z-0"></div>

                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-4 relative z-10">
                    <!-- Stage 01 -->
                    <div class="flex flex-col items-start md:items-center md:text-center">
                        <div class="relative flex h-11 w-11 items-center justify-center rounded-full bg-white border-2 border-[#1A3B1B] text-xs font-bold text-[#1A3B1B] shadow-xs">
                            01
                            <span class="absolute -top-0.5 -right-0.5 h-3 w-3 rounded-full bg-[#F4C300] border-2 border-[#1A3B1B]"></span>
                        </div>
                        <h3 class="mt-3 text-[13px] font-bold text-[#1A3B1B] leading-snug">Material Handling</h3>
                        <p class="mt-1 text-[11px] leading-snug text-[#575757]">Conveyors, idlers, chutes &amp; pulleys</p>
                    </div>

                    <!-- Stage 02 -->
                    <div class="flex flex-col items-start md:items-center md:text-center">
                        <div class="relative flex h-11 w-11 items-center justify-center rounded-full bg-white border-2 border-[#1A3B1B] text-xs font-bold text-[#1A3B1B] shadow-xs">
                            02
                            <span class="absolute -top-0.5 -right-0.5 h-3 w-3 rounded-full bg-[#F4C300] border-2 border-[#1A3B1B]"></span>
                        </div>
                        <h3 class="mt-3 text-[13px] font-bold text-[#1A3B1B] leading-snug">Thermal Processing</h3>
                        <p class="mt-1 text-[11px] leading-snug text-[#575757]">Kilns, ovens, dryers &amp; ID/FD fans</p>
                    </div>

                    <!-- Stage 03 -->
                    <div class="flex flex-col items-start md:items-center md:text-center">
                        <div class="relative flex h-11 w-11 items-center justify-center rounded-full bg-white border-2 border-[#1A3B1B] text-xs font-bold text-[#1A3B1B] shadow-xs">
                            03
                            <span class="absolute -top-0.5 -right-0.5 h-3 w-3 rounded-full bg-[#F4C300] border-2 border-[#1A3B1B]"></span>
                        </div>
                        <h3 class="mt-3 text-[13px] font-bold text-[#1A3B1B] leading-snug">Continuous Lines</h3>
                        <p class="mt-1 text-[11px] leading-snug text-[#575757]">Pumps, hydraulics &amp; roller bearings</p>
                    </div>

                    <!-- Stage 04 -->
                    <div class="flex flex-col items-start md:items-center md:text-center">
                        <div class="relative flex h-11 w-11 items-center justify-center rounded-full bg-[#1A3B1B] border-2 border-[#1A3B1B] text-xs font-bold text-[#F4C300] shadow-xs">
                            04
                            <span class="absolute -top-0.5 -right-0.5 h-3 w-3 rounded-full bg-[#F4C300] border-2 border-[#1A3B1B]"></span>
                        </div>
                        <h3 class="mt-3 text-[13px] font-bold text-[#1A3B1B] leading-snug">Heavy Drives</h3>
                        <p class="mt-1 text-[11px] leading-snug text-[#575757]">Gearboxes, crushers, mills &amp; presses</p>
                    </div>

                    <!-- Stage 05 -->
                    <div class="flex flex-col items-start md:items-center md:text-center">
                        <div class="relative flex h-11 w-11 items-center justify-center rounded-full bg-white border-2 border-[#1A3B1B] text-xs font-bold text-[#1A3B1B] shadow-xs">
                            05
                            <span class="absolute -top-0.5 -right-0.5 h-3 w-3 rounded-full bg-[#F4C300] border-2 border-[#1A3B1B]"></span>
                        </div>
                        <h3 class="mt-3 text-[13px] font-bold text-[#1A3B1B] leading-snug">Precision Finishing</h3>
                        <p class="mt-1 text-[11px] leading-snug text-[#575757]">Spindles, chains &amp; assembly lines</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Product Listing -->
<section class="bg-white">
    <div class="flex flex-col md:flex-row relative">

        <aside id="productCategorySidebar"
            class="fixed inset-0 z-[60] w-full h-full -translate-x-full transition-transform duration-300 overflow-y-auto bg-[#F4C300] md:translate-x-0 md:static md:inset-auto md:z-auto md:w-[388px] md:h-[767px] md:min-h-0 md:overflow-visible shrink-0 text-left">
            <h2
                class="text-main-green truncate font-base font-bold md:text-[24px] md:leading-[135%] text-[20px] leading-[140%] capitalize md:pt-9 pt-4 md:pb-6 pb-8 text-left md:px-[60px] px-4 flex items-center justify-between">
                Categories
                <button id="closeProductSidebar" class="md:hidden block">
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 32 32" fill="none">
                        <path d="M8 24L24 8M8 8L24 24" stroke="#3B3B3B" stroke-width="3" stroke-linecap="round"
                            stroke-linejoin="round" />
                    </svg>
                </button>
            </h2>

            <nav id="category-sidebar-nav"
                class="flex flex-col md:max-h-[660px] md:overflow-y-auto pr-4 md:pr-0 md:ml-2 md:pl-2 md:[direction:rtl] [&::-webkit-scrollbar]:w-2.5 [&::-webkit-scrollbar-track]:bg-[#FAE696] [&::-webkit-scrollbar-track]:rounded-full [&::-webkit-scrollbar-thumb]:bg-[#F6CD2B] [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:min-h-[32px] hover:[&::-webkit-scrollbar-thumb]:bg-[#F6CD2B]">
                <?php

                $filterItems = array_merge(
                    [['id' => 0, 'name' => 'All Products']],
                    $subCategories
                );

                foreach ($filterItems as $index => $cat):
                    $isChecked = ($index === 0) ? 'checked' : '';
                    ?>
                    <label
                        class="[direction:ltr] flex items-center justify-between py-4 md:px-[60px] px-4 border-b border-[#FAE696] cursor-pointer group gap-4">
                        <span class="text-main-green font-base font-normal text-[18px] leading-[140%] capitalize">
                            <?= $cat['name']; ?>
                        </span>
                        <input type="checkbox" <?= $isChecked; ?> class="subcategory-filter custom-checkbox w-5 h-5 border border-[#1A3B1B] rounded-[4px] bg-transparent cursor-pointer appearance-none 
                          relative flex items-center justify-center shrink-0 my-[2.5px]
                          checked:bg-[#1A3B1B] transition-all duration-200
                          checked:before:content-[''] 
                          checked:before:w-[14px] checked:before:h-[14px] 
                          checked:before:bg-no-repeat checked:before:bg-center checked:before:bg-contain"
                            style="--check-url: url('<?= SITE_URL; ?>/assets/icons/svg/check.svg');"
                            value="<?= $cat['id']; ?>">
                    </label>
                <?php endforeach;
                ?>
            </nav>
            <style>
                .custom-checkbox:checked::before {
                    background-image: var(--check-url);
                }
            </style>
        </aside>

        <main class="flex-1 px-4 py-6 md:px-[54px] md:py-7 bg-white">

            <nav
                class="flex items-center breadcrumbs gap-1 text-[14px] md:text-[16px] leading-[150%] tracking-[0.015em] capitalize flex-wrap">
                <a href="<?php echo SITE_URL; ?>/" class="text-[#A3A3A3] font-light">Home</a>

                <span><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                        <path d="M7.5 4.16683L13.3333 10.0002L7.5 15.8335" stroke="#A3A3A3" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round" />
                    </svg></span>
                <a href="<?php echo $parentLink; ?>" class="text-[#A3A3A3] font-light"><?php echo $parentLabel; ?></a>

                <span><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                        <path d="M7.5 4.16683L13.3333 10.0002L7.5 15.8335" stroke="#A3A3A3" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round" />
                    </svg></span>
                <a href="<?php echo $categoryLink; ?>"
                    class="text-[#A3A3A3] font-light"><?php echo $categoryLabel; ?></a>

                <?php if (!empty($categoryName)): ?>
                    <span><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                            <path d="M7.5 4.16683L13.3333 10.0002L7.5 15.8335" stroke="#A3A3A3" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round" />
                        </svg></span>
                    <a href="#" class="text-[#575757] font-bold pointer-events-none"><?php echo $categoryName; ?></a>
                <?php endif; ?>
            </nav>

            <div class="py-[14px] mt-4 md:mt-0">
                <div class="border-b-2 border-primary pb-2 flex items-center gap-4">
                    <button id="openProductSidebar" class="md:hidden block">
                        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 32 32" fill="none">
                            <path d="M5.33398 8H26.6673M5.33398 16H26.6673M5.33398 24H26.6673" stroke="#666666"
                                stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>
                    <h2
                        class="text-main-green font-normal text-lg md:text-[24px] md:leading-[135%] leading-[140%] tracking-[0.015em] flex items-center gap-4">
                        All Products <span id="grid-total-count"
                            class="md:text-base text-[12px] leading-[120%] text-[#757575]">(<?php echo $productInfo['total_found']; ?>
                            Results)</span>
                    </h2>
                </div>
            </div>

            <div id="product-display-grid"
                class="grid grid-cols-2 md:grid-cols-3 md:gap-x-10 md:gap-y-12.5 md:py-2 md:max-h-[600px] md:overflow-y-auto gap-4 custom-scrollbar pr-4">
                <?php
                foreach ($productInfo['products'] as $product):
                    $productName = $product['name'];
                    $productSlug = $product['slug'];
                    ?>
                    <div
                        class="group cursor-pointer py-4 transition-all duration-500 ease-in-out hover:-translate-y-4 relative">
                        <a
                            href="<?php echo SITE_URL; ?>/product-finder/<?php echo $categorySlug ? $categorySlug : 'all'; ?>/<?php echo $productSlug; ?>">
                            <div
                                class="bg-[#FAFAFA] aspect-[4/3] flex items-center justify-center overflow-hidden md:mb-2.5 mb-2 md:border md:border-[#EBEBEB] md:py-2 md:px-5 md:h-[135px] h-[150px] w-full px-[34px] py-[30px]">
                                <img src="<?php echo SITE_URL; ?>/assets/uploads/products-image/<?php echo $product['image']; ?>"
                                    alt="<?php echo $productName; ?>"
                                    class="w-full h-full object-contain mix-blend-multiply">
                            </div>

                            <h3
                                class="text-[#3B3B3B] font-base font-bold md:text-[18px] md:leading-[140%] text-[16px] leading-[150%] tracking-[0.015em] capitalize md:mb-2 mb-1">
                                <?php echo $productName; ?>
                            </h3>
                            <p
                                class="text-[#757575] font-base font-normal text-[12px] leading-[150%] tracking-[0.015em] line-clamp-4">
                                <?php echo $product['sub_title']; ?>
                            </p>
                        </a>
                        <div
                            class="absolute bottom-0 left-0 h-1 w-0 bg-primary transition-all duration-300 group-hover:w-full">
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const sidebar = document.getElementById('productCategorySidebar');
        const openBtn = document.getElementById('openProductSidebar');
        const closeBtn = document.getElementById('closeProductSidebar');

        if (openBtn && sidebar && closeBtn) {
            openBtn.addEventListener('click', () => {
                sidebar.classList.remove('-translate-x-full');
            });

            closeBtn.addEventListener('click', () => {
                sidebar.classList.add('-translate-x-full');
            });
        }

        // --- Filter Logic ---
        const checkboxes = document.querySelectorAll('.subcategory-filter');
        const productGrid = document.getElementById('product-display-grid');
        const totalCountSpan = document.getElementById('grid-total-count');
        const categorySlug = "<?php echo $categorySlug; ?>";
        const siteUrl = "<?php echo SITE_URL; ?>";

        checkboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function () {
                // Mutually Exclusive Behavior: "Radio-like" checkbox
                // If I am checked, uncheck everyone else
                if (this.checked) {
                    checkboxes.forEach(cb => {
                        if (cb !== this) cb.checked = false;
                    });
                } else {
                    // If I am unchecked, and nothing else is checked, do we revert to "All Products" (id=0)?
                    // "All Products" is usually the checkbox with value 0.
                    // If the user unchecks the current selection, let's force check "All Products" if it exists.
                    // Or if they unchecked "All Products", we keep it checked?

                    // Logic: At least one must be checked? Or unchecking reverts to default.

                    // Check if anything is checked now
                    const anyChecked = Array.from(checkboxes).some(cb => cb.checked);
                    if (!anyChecked) {
                        // Nothing checked, find the "All Products" (value 0) and check it
                        const allProdCheckbox = Array.from(checkboxes).find(cb => cb.value == '0');
                        if (allProdCheckbox) {
                            allProdCheckbox.checked = true;
                        }
                    }
                }

                // Determine active ID
                let activeId = 0;
                checkboxes.forEach(cb => {
                    if (cb.checked) activeId = cb.value;
                });

                fetchProducts(activeId);
            });
        });

        function fetchProducts(subCatId) {
            // Optional: Show loading state
            productGrid.style.opacity = '0.5';

            const formData = new FormData();
            formData.append('sub_cat_id', subCatId);
            formData.append('category_slug', categorySlug);

            fetch(siteUrl + '/ajax/product-filter.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    console.log(data)
                    // Update Grid
                    productGrid.innerHTML = data.html;
                    // Update Count
                    // Keep the text format: (25 Results)
                    if (totalCountSpan) {
                        totalCountSpan.innerText = `(${data.count} Results)`;
                    }

                    // Restore Opacity
                    productGrid.style.opacity = '1';
                })
                .catch(error => {
                    console.error('Error fetching products:', error);
                    productGrid.style.opacity = '1';
                });
        }

        // --- Smooth Parent Scroll (Scroll Chaining) Helper ---
        function handleScrollChaining(element) {
            element.addEventListener('wheel', (e) => {
                // Only apply on desktop where the fixed height/overflow exists (md breakpoint)
                if (window.innerWidth >= 768) {
                    const {
                        scrollTop,
                        scrollHeight,
                        clientHeight
                    } = element;

                    // Check boundaries with 1px tolerance
                    const isAtBottom = Math.ceil(scrollTop + clientHeight) >= scrollHeight;
                    const isAtTop = scrollTop <= 0;

                    // Propagate scroll to window if at boundary and user is trying to scroll past it
                    if ((isAtBottom && e.deltaY > 0) || (isAtTop && e.deltaY < 0)) {
                        e.preventDefault();
                        window.scrollBy({
                            top: e.deltaY,
                            behavior: 'smooth'
                        });
                    }
                }
            }, {
                passive: false
            });
        }

        // Apply to Product Grid
        if (productGrid) {
            handleScrollChaining(productGrid);
        }

        // Apply to Sidebar Nav
        const sidebarNav = document.getElementById('category-sidebar-nav');
        if (sidebarNav) {
            handleScrollChaining(sidebarNav);
        }
    });
</script>