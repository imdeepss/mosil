<?php
$slug = $_GET['slug'] ?? '';
$caseStudy = $slug ? getCaseStudyBySlug($slug) : null;

if (!$caseStudy) {
    header('HTTP/1.0 404 Not Found');
    $pageTitle = 'Case Study Not Found - MOSIL Lubricants';
    $metaDescription = 'Requested case study could not be found.';
    include __DIR__ . '/../includes/header.php';
?>
    <section class="min-h-[65vh] flex items-center justify-center bg-[#F7FAF7] pt-[136px] pb-20 px-4">
        <div class="max-w-xl w-full bg-white rounded-3xl p-10 text-center shadow-sm border border-[#1A3B1B]/10">
            <div class="w-16 h-16 mx-auto mb-5 rounded-2xl bg-[#F4C300]/20 text-[#1A3B1B] flex items-center justify-center">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold text-[#1A3B1B] mb-3">Case Study Not Found</h1>
            <p class="text-[#595B62] mb-8">The technical case study you requested may have been moved or archived. Explore our active field performance reports below.</p>
            <a href="<?php echo SITE_URL; ?>/case-studies" class="inline-flex items-center gap-2 rounded-full bg-[#1A3B1B] px-7 py-3.5 text-sm font-semibold text-white hover:bg-[#142e15] transition-colors">
                Browse All Case Studies
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                </svg>
            </a>
        </div>
    </section>
<?php
    include __DIR__ . '/../includes/footer.php';
    exit;
}

if (!function_exists('csPlain')) {
    /**
     * Decode stored HTML entities (admin sanitizeInput may pre-encode & etc.) into clean plain text.
     */
    function csPlain($raw)
    {
        $prepared = (string)$raw;
        $prepared = preg_replace('/<(strong|b)\b[^>]*>(.*?)<\/\1>\s*(?=[A-Za-z0-9])/is', '$2: ', $prepared);
        $prepared = preg_replace('/<(br|\/p|\/div|\/li|\/h[1-6])\b[^>]*>/i', ' ', $prepared);
        $text = strip_tags($prepared);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\x{00A0}/u', ' ', $text);
        $text = preg_replace('/(?<=[a-z]{4})(?=[A-Z][a-z]{3})/u', ': ', $text);
        $text = preg_replace('/\.(?=[A-Z][a-z])/u', '. ', $text);
        $text = preg_replace('/:(?=\s*:)/u', '', $text);
        return trim(preg_replace('/\s+/u', ' ', $text));
    }
}

if (!function_exists('csEscape')) {
    /**
     * Safely escape plain DB text for HTML output without double-encoding ampersands.
     */
    function csEscape($raw)
    {
        return htmlspecialchars(csPlain($raw), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('csResolveUploadUrl')) {
    /**
     * Resolve relative or basename upload paths under assets/uploads/case_studies/.
     */
    function csResolveUploadUrl($storedValue, $preferredSubdir = 'images')
    {
        $raw = ltrim(str_replace('\\', '/', trim((string)$storedValue)), '/');
        if ($raw === '') {
            return ['exists' => false, 'url' => ''];
        }

        $baseDir = realpath(__DIR__ . '/../assets/uploads/case_studies');
        if (!$baseDir) {
            return ['exists' => false, 'url' => ''];
        }

        $raw = preg_replace('#^(\.\./)+assets/uploads/case_studies/#', '', $raw);
        $raw = preg_replace('#^assets/uploads/case_studies/#', '', $raw);

        $candidates = array_values(array_unique(array_filter([
            $raw,
            basename($raw),
            $preferredSubdir . '/' . basename($raw),
            'files/' . basename($raw),
            'images/' . basename($raw),
        ])));

        foreach ($candidates as $rel) {
            $fullPath = $baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
            $realCandidate = realpath($fullPath);
            if ($realCandidate && strpos($realCandidate, $baseDir) === 0 && is_file($realCandidate)) {
                return [
                    'exists' => true,
                    'url' => rtrim(SITE_URL, '/') . '/assets/uploads/case_studies/' . str_replace('%2F', '/', rawurlencode($rel)),
                ];
            }
        }

        return ['exists' => false, 'url' => ''];
    }
}

if (!function_exists('csExtractPoints')) {
    /**
     * Extract clean bullet points from TinyMCE HTML or plain delimited strings.
     */
    function csExtractPoints($rawHtml, $limit = 8)
    {
        $html = trim((string)$rawHtml);
        if ($html === '') {
            return [];
        }

        $points = [];
        if (preg_match_all('/<li\b[^>]*>(.*?)<\/li>/is', $html, $liMatches) && !empty($liMatches[1])) {
            foreach ($liMatches[1] as $item) {
                $clean = csPlain($item);
                if ($clean !== '') {
                    $points[] = $clean;
                }
            }
        } else {
            $normalized = preg_replace('/<(strong|b)\b[^>]*>(.*?)<\/\1>\s*(?=[A-Za-z0-9])/is', '$2: ', $html);
            $normalized = preg_replace('/<(br|\/p|\/div|\/li|\/h[1-6])\b[^>]*>/i', "\n", $normalized);
            $decoded = html_entity_decode(strip_tags($normalized), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $decoded = html_entity_decode($decoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $decoded = preg_replace('/\x{00A0}/u', ' ', $decoded);
            $decoded = preg_replace('/(?<=[a-z]{4})(?=[A-Z][a-z]{3})/u', ': ', $decoded);
            $lines = preg_split('/[\r\n•●▪]+/u', $decoded);

            foreach ($lines as $line) {
                $clean = trim(preg_replace('/\s+/u', ' ', $line));
                $clean = preg_replace('/^[\-\*\d]+[\.\)]\s*/u', '', $clean);
                if ($clean === '') {
                    continue;
                }
                if (mb_strlen($clean) > 220 && preg_match('/(?<=[.!?])\s+(?=[A-Z])/u', $clean)) {
                    $sentences = preg_split('/(?<=[.!?])\s+(?=[A-Z])/u', $clean);
                    foreach ($sentences as $sentence) {
                        $sentence = trim($sentence);
                        if ($sentence !== '') {
                            $points[] = $sentence;
                        }
                    }
                } else {
                    $points[] = $clean;
                }
            }
        }

        $points = array_values(array_unique(array_filter($points, function ($item) {
            return mb_strlen($item) > 2;
        })));

        return array_slice($points, 0, $limit);
    }
}

if (!function_exists('csFormatBullet')) {
    /**
     * Format "Title ; Description" points as crisp highlighted lead-ins while preserving plain strings.
     */
    function csFormatBullet($point)
    {
        $point = csPlain($point);
        if (strpos($point, ';') !== false) {
            $parts = explode(';', $point, 2);
            $lead = trim($parts[0]);
            $body = trim($parts[1] ?? '');
            if ($lead !== '' && $body !== '' && mb_strlen($lead) <= 65) {
                return '<strong class="font-semibold text-[#1A3B1B]">' . htmlspecialchars($lead, ENT_QUOTES, 'UTF-8') . ':</strong> '
                    . '<span>' . htmlspecialchars($body, ENT_QUOTES, 'UTF-8') . '</span>';
            }
            if ($lead !== '' && $body === '') {
                return htmlspecialchars($lead, ENT_QUOTES, 'UTF-8');
            }
        }
        return htmlspecialchars($point, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('csBuildKeyMetrics')) {
    /**
     * Build up to 4 dynamic KPI cards from result and benefits fields.
     * Falls back cleanly to structured qualitative outcomes when numeric KPIs are absent.
     */
    function csBuildKeyMetrics($resultHtml, $benefitsHtml)
    {
        $resultCandidates = array_map(function ($t) {
            return ['text' => $t, 'source' => 'Key Outcome'];
        }, csExtractPoints($resultHtml, 6));
        $benefitCandidates = array_map(function ($t) {
            return ['text' => $t, 'source' => 'Operational Benefit'];
        }, csExtractPoints($benefitsHtml, 6));

        $seen = [];
        $candidates = [];
        foreach (array_merge($resultCandidates, $benefitCandidates) as $row) {
            if (!isset($seen[$row['text']])) {
                $seen[$row['text']] = true;
                $candidates[] = $row;
            }
        }

        $metrics = [];
        $usedTexts = [];
        $iconOrder = ['gauge', 'trending', 'shield', 'clock'];

        // Pass 1: Extract quantitative KPI statements when present in DB records.
        foreach ($candidates as $row) {
            $text = $row['text'];
            if (count($metrics) >= 4) {
                break;
            }
            $plainText = str_replace(';', ' — ', $text);
            if (preg_match('/((?:[₹$€]\s*)?\d[\d,\.]*(?:\s*(?:\+|%|x|X|times|hrs?|hours?|days?|months?|years?|lakhs?|cr|k))(?:\s*(?:more|less|fewer|higher|longer|reduction|savings?|improvement))?|\d+\s*°[CF])/iu', $plainText, $m)) {
                $value = trim($m[1]);
                $label = trim(str_replace($m[0], '', $plainText));
                $label = trim($label, " \t\n\r\0\x0B:-.,—()");
                if ($label === '') {
                    $label = $plainText;
                }
                if (mb_strlen($label) > 90) {
                    $label = rtrim(mb_substr($label, 0, 87)) . '...';
                }
                $metrics[] = [
                    'eyebrow' => '',
                    'value' => $value,
                    'label' => $label,
                    'icon' => $iconOrder[count($metrics) % count($iconOrder)],
                    'mode' => 'numeric',
                ];
                $usedTexts[$text] = true;
            }
        }

        // Pass 2: Fill remaining qualitative cards without awkward word-slicing or duplicate text.
        foreach ($candidates as $row) {
            $text = $row['text'];
            if (count($metrics) >= 4 || (count($metrics) >= 3 && !empty($usedTexts))) {
                break;
            }
            if (isset($usedTexts[$text])) {
                continue;
            }

            if (strpos($text, ';') !== false) {
                [$head, $tail] = array_pad(explode(';', $text, 2), 2, '');
                $head = trim($head);
                $tail = trim($tail);
                if ($head !== '' && $tail !== '' && mb_strlen($head) <= 55) {
                    $metrics[] = [
                        'eyebrow' => '',
                        'value' => $head,
                        'label' => mb_strlen($tail) > 95 ? rtrim(mb_substr($tail, 0, 92)) . '...' : $tail,
                        'icon' => $iconOrder[count($metrics) % count($iconOrder)],
                        'mode' => 'paired',
                    ];
                    $usedTexts[$text] = true;
                    continue;
                }
            }

            $cleanStatement = trim(str_replace(';', ': ', $text));
            if (mb_strlen($cleanStatement) > 105) {
                $cleanStatement = rtrim(mb_substr($cleanStatement, 0, 102)) . '...';
            }
            $metrics[] = [
                'eyebrow' => $row['source'],
                'value' => '',
                'label' => $cleanStatement,
                'icon' => $iconOrder[count($metrics) % count($iconOrder)],
                'mode' => 'statement',
            ];
            $usedTexts[$text] = true;
        }

        return array_slice($metrics, 0, 4);
    }
}

$titleRaw = csPlain($caseStudy['title'] ?? 'Case Study');
$industryRaw = csPlain($caseStudy['industry_segment'] ?? '');
$equipmentRaw = csPlain($caseStudy['equipment'] ?? '');
$applicationRaw = csPlain($caseStudy['application'] ?? '');
$solutionPlain = csPlain($caseStudy['solution'] ?? '');

$introPlain = csPlain($caseStudy['introduction'] ?? '');
$challengePlain = csPlain($caseStudy['challenge'] ?? '');
$resultPlain = csPlain($caseStudy['result'] ?? '');
$introSummary = $introPlain !== '' ? cleanText($introPlain, 220) : ($challengePlain !== '' ? cleanText($challengePlain, 220) : '');

$challengePoints = csExtractPoints($caseStudy['challenge'] ?? '', 6);
$expectationPoints = csExtractPoints($caseStudy['expectation'] ?? '', 4);
$solutionPoints = csExtractPoints($caseStudy['solution'] ?? '', 5);
$recommendationPoints = csExtractPoints($caseStudy['recommendation'] ?? '', 5);
$resultPoints = csExtractPoints($caseStudy['result'] ?? '', 6);
$benefitPoints = csExtractPoints($caseStudy['benefits'] ?? '', 6);

// Check whether solution field acts primarily as a concise product identifier (common in live DB)
$isShortProductSolution = ($solutionPlain !== '' && count($solutionPoints) <= 1 && mb_strlen($solutionPlain) <= 65);
$productSearchQuery = $isShortProductSolution ? $solutionPlain : '';

$keyMetrics = csBuildKeyMetrics($caseStudy['result'] ?? '', $caseStudy['benefits'] ?? '');

$heroImageResolved = csResolveUploadUrl($caseStudy['image'] ?? '', 'images');
$heroImageUrl = $heroImageResolved['exists']
    ? $heroImageResolved['url']
    : rtrim(SITE_URL, '/') . '/assets/images/blog-default.jpg';

$caseStudyPdfResolved = csResolveUploadUrl($caseStudy['case_study_file'] ?? '', 'files');
$caseStudyFileExists = $caseStudyPdfResolved['exists'];
$caseStudyFileUrl = $caseStudyPdfResolved['url'];

$createdFormatted = !empty($caseStudy['created_at'])
    ? formatDateWithCurrentYear($caseStudy['created_at'], 'M Y')
    : '';

// Dynamic reading time calculation across populated narrative sections
$combinedWordCount = str_word_count(implode(' ', array_filter([
    $titleRaw,
    $introPlain,
    $challengePlain,
    csPlain($caseStudy['expectation'] ?? ''),
    $solutionPlain,
    csPlain($caseStudy['recommendation'] ?? ''),
    $resultPlain,
    csPlain($caseStudy['benefits'] ?? ''),
])));
$readMinutes = max(1, (int)ceil($combinedWordCount / 180));

$shareUrl = rtrim(SITE_URL, '/') . '/case-studies/' . urlencode($caseStudy['slug'] ?? $slug);
$whatsAppUrl = 'https://wa.me/?text=' . rawurlencode($titleRaw . ' - MOSIL Case Study: ' . $shareUrl);

$quoteText = !empty($resultPoints[0])
    ? str_replace(';', ': ', $resultPoints[0])
    : (!empty($benefitPoints[0]) ? str_replace(';', ': ', $benefitPoints[0]) : $introSummary);

// Dynamic hero metadata specs (render only populated DB fields)
$heroSpecs = [];
if ($industryRaw !== '') {
    $heroSpecs[] = ['label' => 'Industry Segment', 'value' => $industryRaw];
}
if ($equipmentRaw !== '') {
    $heroSpecs[] = ['label' => 'Equipment', 'value' => $equipmentRaw];
}
if ($applicationRaw !== '') {
    $heroSpecs[] = ['label' => 'Application', 'value' => $applicationRaw];
}
if ($solutionPlain !== '' && mb_strlen($solutionPlain) <= 45) {
    $heroSpecs[] = ['label' => 'MOSIL Product', 'value' => $solutionPlain];
} elseif ($createdFormatted !== '') {
    $heroSpecs[] = ['label' => 'Field Report', 'value' => $createdFormatted];
}

$heroSpecsCount = count($heroSpecs);
$heroSpecGridMap = [
    1 => 'grid-cols-1',
    2 => 'grid-cols-1 sm:grid-cols-2',
    3 => 'grid-cols-1 sm:grid-cols-3',
    4 => 'grid-cols-2 lg:grid-cols-4',
];
$heroSpecGridClass = $heroSpecGridMap[$heroSpecsCount] ?? 'grid-cols-2 lg:grid-cols-4';

$metricCount = count($keyMetrics);
$metricGridMap = [
    1 => 'grid-cols-1 max-w-md',
    2 => 'grid-cols-1 sm:grid-cols-2',
    3 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
    4 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
];
$metricGridClass = $metricGridMap[$metricCount] ?? 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4';

// Fetch related dynamic case studies excluding the current record
$relatedData = getCaseStudiesWithPagination(1, 8);
$relatedPool = $relatedData['caseStudies'] ?? [];
$suggestedCaseStudies = [];
foreach ($relatedPool as $item) {
    if ((int)($item['id'] ?? 0) !== (int)$caseStudy['id']) {
        $suggestedCaseStudies[] = $item;
    }
    if (count($suggestedCaseStudies) >= 6) {
        break;
    }
}

$pageTitle = csEscape($titleRaw) . ' - Case Study | MOSIL Lubricants';
$metaDescription = csEscape(cleanText($introSummary ?: $challengePlain, 155));

include __DIR__ . '/../includes/header.php';
?>

<style>
    .cs-progress-bar {
        transform-origin: left center;
        transform: scaleX(0);
        transition: transform 80ms linear;
    }
    .cs-prose p {
        margin-bottom: 0.9rem;
        line-height: 1.75;
        color: #46484E;
    }
    .cs-prose p:last-child {
        margin-bottom: 0;
    }
    .cs-prose ul, .cs-prose ol {
        margin: 0.75rem 0 1rem 1.25rem;
        color: #46484E;
    }
    .cs-prose ul {
        list-style-type: disc;
    }
    .cs-prose ol {
        list-style-type: decimal;
    }
    .cs-prose li {
        margin-bottom: 0.45rem;
        line-height: 1.65;
    }
    @media print {
        header, footer, #cs-reading-progress-wrap, .cs-no-print {
            display: none !important;
        }
        body {
            background: #ffffff !important;
        }
    }
</style>

<!-- Scroll Reading Progress Bar -->
<div id="cs-reading-progress-wrap" class="fixed top-0 left-0 right-0 z-[60] h-[3px] bg-transparent pointer-events-none">
    <div id="cs-reading-progress" class="cs-progress-bar h-full w-full bg-[#F4C300]"></div>
</div>

<!-- 1. PREMIUM HERO SECTION -->
<section class="relative overflow-hidden bg-gradient-to-br from-[#0B1E0D] via-[#132E16] to-[#1A3B1B] text-white pt-[128px] pb-9 sm:pt-[132px] sm:pb-10 lg:pt-[136px] lg:pb-10">
    <!-- Subtle architectural glow & grid pattern -->
    <div class="pointer-events-none absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 82% 20%, rgba(244, 195, 0, 0.35), transparent 45%), radial-gradient(circle at 10% 80%, rgba(169, 200, 171, 0.25), transparent 42%);"></div>
    <div class="pointer-events-none absolute inset-0 opacity-[0.04]" style="background-image: linear-gradient(to right, #ffffff 1px, transparent 1px), linear-gradient(to bottom, #ffffff 1px, transparent 1px); background-size: 48px 48px;"></div>

    <div class="container relative z-10 mx-auto px-4 lg:px-0">
        <!-- Breadcrumb -->
        <nav class="mb-5 sm:mb-6 flex flex-wrap items-center gap-2 text-xs sm:text-sm text-white/70" aria-label="Breadcrumb">
            <a href="<?php echo SITE_URL; ?>/" class="hover:text-[#F4C300] transition-colors">Home</a>
            <span class="text-white/40">/</span>
            <a href="<?php echo SITE_URL; ?>/case-studies" class="hover:text-[#F4C300] transition-colors">Case Studies</a>
            <?php if ($industryRaw !== ''): ?>
                <span class="text-white/40 hidden sm:inline">/</span>
                <span class="hidden sm:inline text-white/80"><?php echo htmlspecialchars($industryRaw, ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>
            <span class="text-white/40">/</span>
            <span class="text-[#F4C300] font-medium line-clamp-1 max-w-[240px] sm:max-w-md"><?php echo htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8'); ?></span>
        </nav>

        <!-- Main Split Hero -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
            <!-- Left Narrative Column -->
            <div class="lg:col-span-7 space-y-5 sm:space-y-6 animate-fade-in-up">
                <!-- Category / Meta Pills -->
                <div class="flex flex-wrap items-center gap-2.5">
                    <?php if ($industryRaw !== ''): ?>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#F4C300] px-3.5 py-1.5 text-xs font-bold tracking-wide text-[#1A3B1B]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#1A3B1B]"></span>
                            <?php echo htmlspecialchars($industryRaw, ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#F4C300] px-3.5 py-1.5 text-xs font-bold tracking-wide text-[#1A3B1B]">
                            Industrial Case Study
                        </span>
                    <?php endif; ?>

                    <?php if ($applicationRaw !== ''): ?>
                        <span class="inline-flex items-center rounded-full border border-white/20 bg-white/10 backdrop-blur-sm px-3.5 py-1.5 text-xs font-medium text-white/95">
                            <?php echo htmlspecialchars($applicationRaw, ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    <?php endif; ?>

                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/5 px-3 py-1.5 text-xs font-medium text-white/80">
                        <svg class="w-3.5 h-3.5 text-[#F4C300]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <?php echo $readMinutes; ?> min read
                    </span>
                </div>

                <!-- Case Study Title -->
                <h1 class="text-3xl sm:text-4xl lg:text-[44px] font-bold leading-[1.15] tracking-tight text-white">
                    <?php echo htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8'); ?>
                </h1>

                <!-- Lead Introduction -->
                <?php if ($introSummary !== ''): ?>
                    <p class="text-base sm:text-lg leading-relaxed text-[#E3ECE3] max-w-2xl">
                        <?php echo htmlspecialchars($introSummary, ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                <?php endif; ?>

                <!-- Hero Actions -->
                <div class="pt-1 flex flex-wrap items-center gap-3.5 cs-no-print">
                    <button
                        type="button"
                        class="open-global-contact-modal inline-flex items-center gap-2.5 rounded-full bg-[#F4C300] px-6 py-3.5 text-sm font-bold text-[#1A3B1B] shadow-lg shadow-[#F4C300]/15 hover:bg-[#ffe047] hover:-translate-y-0.5 transition-all cursor-pointer"
                        data-modal-eyebrow="LUBRICATION PERFORMANCE AUDIT"
                        data-modal-title="Discuss Similar Application Results"
                        data-subject="Case Study Consultation: <?php echo htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8'); ?>">
                        <span>Connect with a Lubrication Expert</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                        </svg>
                    </button>

                    <?php if (!empty($keyMetrics)): ?>
                        <a href="#key-results" class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 backdrop-blur-sm px-5 py-3.5 text-sm font-semibold text-white hover:bg-white/20 transition-colors">
                            <span>View Key Results</span>
                            <svg class="w-4 h-4 text-[#F4C300]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                            </svg>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Showcase Image Card -->
            <div class="lg:col-span-5">
                <div class="group relative rounded-2xl overflow-hidden border border-white/15 bg-[#102612] shadow-2xl">
                    <div class="aspect-[16/11] w-full overflow-hidden bg-[#0E2410]">
                        <img
                            src="<?php echo htmlspecialchars($heroImageUrl, ENT_QUOTES, 'UTF-8'); ?>"
                            alt="<?php echo htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8'); ?>"
                            class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105" />
                    </div>
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#0B1E0D]/90 via-transparent to-transparent"></div>

                    <?php if ($solutionPlain !== '' || $equipmentRaw !== ''): ?>
                        <div class="relative sm:absolute sm:bottom-0 sm:left-0 sm:right-0 p-4 sm:p-5 bg-[#0B1E0D]/95 sm:bg-transparent backdrop-blur-sm sm:backdrop-blur-none flex items-end justify-between gap-3">
                            <div>
                                <?php if ($isShortProductSolution): ?>
                                    <span class="block text-[10px] font-bold uppercase tracking-[0.16em] text-[#F4C300]">Solution Applied</span>
                                    <span class="text-base sm:text-lg font-bold text-white"><?php echo htmlspecialchars($solutionPlain, ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php elseif ($equipmentRaw !== ''): ?>
                                    <span class="block text-[10px] font-bold uppercase tracking-[0.16em] text-[#F4C300]">Target Equipment</span>
                                    <span class="text-sm sm:text-base font-bold text-white line-clamp-1"><?php echo htmlspecialchars($equipmentRaw, ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if ($createdFormatted !== ''): ?>
                                <span class="shrink-0 rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[11px] font-medium text-white/90">
                                    <?php echo htmlspecialchars($createdFormatted, ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Bottom Metadata Specification Strip -->
        <?php if (!empty($heroSpecs)): ?>
            <div class="mt-8 sm:mt-9 rounded-2xl border border-white/15 bg-white/[0.07] backdrop-blur-md p-4 sm:p-5">
                <div class="grid <?php echo $heroSpecGridClass; ?> gap-5 sm:gap-6">
                    <?php foreach ($heroSpecs as $index => $spec): ?>
                        <div class="flex items-start gap-3 <?php echo $index > 0 ? 'lg:border-l lg:border-white/15 lg:pl-6' : ''; ?>">
                            <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#F4C300]/15 text-[#F4C300] border border-[#F4C300]/25">
                                <?php if ($index === 0): ?>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                    </svg>
                                <?php elseif ($index === 1): ?>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                <?php elseif ($index === 2): ?>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                    </svg>
                                <?php else: ?>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                <?php endif; ?>
                            </div>
                            <div class="min-w-0">
                                <div class="text-[11px] font-semibold uppercase tracking-wider text-white/60"><?php echo htmlspecialchars($spec['label'], ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="text-sm sm:text-[15px] font-semibold text-white leading-snug break-words mt-0.5"><?php echo htmlspecialchars($spec['value'], ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- 2. THREE-STAGE BENTO GRID: CHALLENGE -> MOSIL SOLUTION -> PERFORMANCE -->
<section class="bg-[#EDF2ED] py-12 sm:py-16 lg:py-20">
    <div class="container mx-auto px-4 lg:px-0">
        <!-- Section Eyebrow & Summary -->
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8 sm:mb-10">
            <div>
                <span class="inline-block text-xs font-bold uppercase tracking-[0.18em] text-[#1A3B1B]/70 mb-2">Engineering Case Breakdown</span>
                <h2 class="text-2xl sm:text-3xl font-bold text-[#1A3B1B] tracking-tight">From Failure Root Cause to Verified Reliability</h2>
            </div>
            <?php if ($equipmentRaw !== ''): ?>
                <div class="inline-flex items-center gap-2 self-start md:self-auto rounded-full bg-white px-4 py-2 text-xs font-semibold text-[#1A3B1B] border border-[#1A3B1B]/10 shadow-xs">
                    <span class="w-2 h-2 rounded-full bg-[#F4C300]"></span>
                    <span>Asset: <?php echo htmlspecialchars($equipmentRaw, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php endif; ?>
        </div>

        <!-- 3-Column Elevated Cards -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-stretch">
            <!-- CARD 01: THE CHALLENGE -->
            <article class="group flex flex-col justify-between rounded-2xl bg-white p-6 sm:p-8 border border-[#1A3B1B]/10 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div>
                    <div class="flex items-center justify-between gap-3 pb-5 mb-5 border-b border-[#EDF2ED]">
                        <div class="flex items-center gap-3.5">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#F4C300]/20 text-[#1A3B1B]">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-base font-bold uppercase tracking-wide text-[#1A3B1B]">The Challenge</h3>
                                <p class="text-xs text-[#595B62]">What was holding operations back</p>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-[#1A3B1B]/35 tracking-widest">01</span>
                    </div>

                    <?php if (!empty($challengePoints)): ?>
                        <ul class="space-y-3.5 text-sm leading-relaxed text-[#46484E]">
                            <?php foreach ($challengePoints as $point): ?>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-[#1A3B1B]"></span>
                                    <span><?php echo csFormatBullet($point); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php elseif ($introPlain !== ''): ?>
                        <p class="text-sm leading-relaxed text-[#46484E]"><?php echo htmlspecialchars($introPlain, ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endif; ?>
                </div>

                <?php if (!empty($expectationPoints)): ?>
                    <div class="mt-6 rounded-xl bg-[#F7FAF7] p-4 border border-[#1A3B1B]/8">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#1A3B1B] mb-2">Customer Expectation</div>
                        <ul class="space-y-1.5 text-xs leading-relaxed text-[#595B62]">
                            <?php foreach (array_slice($expectationPoints, 0, 3) as $expPoint): ?>
                                <li class="flex items-start gap-2">
                                    <span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-[#F4C300]"></span>
                                    <span><?php echo csFormatBullet($expPoint); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </article>

            <!-- CARD 02: THE MOSIL SOLUTION (CENTER ACCENTED) -->
            <article class="group flex flex-col justify-between rounded-2xl bg-white p-6 sm:p-8 border border-[#1A3B1B]/12 border-t-4 border-t-[#F4C300] shadow-md hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div>
                    <div class="flex items-center justify-between gap-3 pb-5 mb-5 border-b border-[#EDF2ED]">
                        <div class="flex items-center gap-3.5">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#1A3B1B] text-[#F4C300]">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-base font-bold uppercase tracking-wide text-[#1A3B1B]">The MOSIL Solution</h3>
                                <p class="text-xs text-[#595B62]">Recommended product &amp; regime</p>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-[#1A3B1B]/35 tracking-widest">02</span>
                    </div>

                    <?php if ($isShortProductSolution): ?>
                        <!-- Featured MOSIL Product Card when solution holds concise grade code -->
                        <div class="rounded-xl bg-gradient-to-br from-[#1A3B1B] to-[#112712] p-5 text-white shadow-sm mb-5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <span class="inline-block text-[10px] font-bold uppercase tracking-[0.16em] text-[#F4C300]">Recommended MOSIL Formulation</span>
                                    <div class="mt-1 text-xl sm:text-2xl font-bold tracking-tight text-white">
                                        <?php echo htmlspecialchars($solutionPlain, ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                </div>
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#F4C300] text-[#1A3B1B]">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                            </div>
                            <?php if ($applicationRaw !== '' || $equipmentRaw !== ''): ?>
                                <p class="mt-2.5 text-xs leading-relaxed text-white/80">
                                    Engineered for <?php echo htmlspecialchars(implode(' · ', array_filter([$applicationRaw, $equipmentRaw])), ENT_QUOTES, 'UTF-8'); ?>.
                                </p>
                            <?php endif; ?>
                            <div class="mt-4 pt-3 border-t border-white/15 flex flex-wrap items-center justify-between gap-2 cs-no-print">
                                <a href="<?php echo SITE_URL; ?>/product-finder?search=<?php echo urlencode($productSearchQuery); ?>" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#F4C300] hover:underline">
                                    <span>Find in Product Catalogue</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                    </svg>
                                </a>
                            </div>
                        </div>
                    <?php elseif (!empty($solutionPoints)): ?>
                        <ul class="space-y-3.5 text-sm leading-relaxed text-[#46484E]">
                            <?php foreach ($solutionPoints as $point): ?>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-[#1A3B1B]"></span>
                                    <span><?php echo csFormatBullet($point); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if (!empty($recommendationPoints)): ?>
                        <div class="<?php echo ($isShortProductSolution || !empty($solutionPoints)) ? 'mt-4' : ''; ?>">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-[#1A3B1B] mb-2.5">Engineering Recommendation</div>
                            <ul class="space-y-2.5 text-sm leading-relaxed text-[#46484E]">
                                <?php foreach ($recommendationPoints as $recPoint): ?>
                                    <li class="flex items-start gap-2.5">
                                        <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-[#F4C300]"></span>
                                        <span><?php echo csFormatBullet($recPoint); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php elseif ($isShortProductSolution): ?>
                        <!-- Provide dynamic context when separate recommendation bullets are absent -->
                        <div class="space-y-2.5 text-sm text-[#46484E]">
                            <?php if ($industryRaw !== ''): ?>
                                <div class="flex items-start gap-2.5">
                                    <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-[#F4C300]"></span>
                                    <span><strong class="font-semibold text-[#1A3B1B]">Industry Fit:</strong> Formulated for demanding <?php echo htmlspecialchars($industryRaw, ENT_QUOTES, 'UTF-8'); ?> operating environments.</span>
                                </div>
                            <?php endif; ?>
                            <?php if ($equipmentRaw !== ''): ?>
                                <div class="flex items-start gap-2.5">
                                    <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-[#F4C300]"></span>
                                    <span><strong class="font-semibold text-[#1A3B1B]">Target Component:</strong> Applied on <?php echo htmlspecialchars($equipmentRaw, ENT_QUOTES, 'UTF-8'); ?> to stabilize lubrication film and reliability.</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="mt-6 pt-4 border-t border-[#EDF2ED] flex items-center justify-between text-xs text-[#595B62] cs-no-print">
                    <span>Need technical specs?</span>
                    <button
                        type="button"
                        class="open-global-contact-modal font-bold text-[#1A3B1B] hover:text-[#142e15] underline decoration-[#F4C300] decoration-2 underline-offset-4 cursor-pointer"
                        data-modal-eyebrow="TECHNICAL DATA &amp; TRIAL"
                        data-modal-title="Request Product Consultation"
                        data-subject="Solution Inquiry: <?php echo htmlspecialchars($solutionPlain ?: $titleRaw, ENT_QUOTES, 'UTF-8'); ?>">
                        Ask Lubrication Engineer
                    </button>
                </div>
            </article>

            <!-- CARD 03: PERFORMANCE MULTIPLIED -->
            <article class="group flex flex-col justify-between rounded-2xl bg-white p-6 sm:p-8 border border-[#1A3B1B]/10 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div>
                    <div class="flex items-center justify-between gap-3 pb-5 mb-5 border-b border-[#EDF2ED]">
                        <div class="flex items-center gap-3.5">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#F4C300]/20 text-[#1A3B1B]">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-base font-bold uppercase tracking-wide text-[#1A3B1B]">Performance Multiplied</h3>
                                <p class="text-xs text-[#595B62]">What improved post-transition</p>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-[#1A3B1B]/35 tracking-widest">03</span>
                    </div>

                    <?php if (!empty($resultPoints)): ?>
                        <ul class="space-y-3.5 text-sm leading-relaxed text-[#46484E]">
                            <?php foreach ($resultPoints as $point): ?>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#EDF2ED] text-[#1A3B1B]">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </span>
                                    <span><?php echo csFormatBullet($point); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php elseif (!empty($benefitPoints)): ?>
                        <ul class="space-y-3.5 text-sm leading-relaxed text-[#46484E]">
                            <?php foreach ($benefitPoints as $point): ?>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#EDF2ED] text-[#1A3B1B]">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </span>
                                    <span><?php echo csFormatBullet($point); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <?php if (!empty($benefitPoints)): ?>
                    <div class="mt-6 pt-4 border-t border-[#EDF2ED] flex items-center justify-between text-xs">
                        <span class="font-medium text-[#595B62]">Additional Operational Benefits</span>
                        <a href="#benefits-deep-dive" class="inline-flex items-center gap-1 font-bold text-[#1A3B1B] hover:underline">
                            <span><?php echo count($benefitPoints); ?> Verified Gains</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </a>
                    </div>
                <?php endif; ?>
            </article>
        </div>
    </div>
</section>

<!-- 3. KEY RESULTS DARK GREEN IMPACT STRIP -->
<?php if (!empty($keyMetrics)): ?>
    <section id="key-results" class="relative overflow-hidden bg-[#0E2410] text-white py-12 sm:py-16">
        <div class="pointer-events-none absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 18% 50%, rgba(244, 195, 0, 0.25), transparent 45%), radial-gradient(circle at 88% 30%, rgba(169, 200, 171, 0.18), transparent 40%);"></div>

        <div class="container relative z-10 mx-auto px-4 lg:px-0">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 mb-8 sm:mb-10">
                <div>
                    <span class="text-xs font-bold uppercase tracking-[0.2em] text-[#F4C300]">Key Results</span>
                    <h2 class="mt-2 text-2xl sm:text-3xl font-bold leading-tight text-white">
                        Measurable impact on performance and asset reliability.
                    </h2>
                </div>
                <p class="text-xs sm:text-sm text-white/65 max-w-md">
                    Outcomes recorded directly from MOSIL field performance evaluation<?php echo $equipmentRaw !== '' ? ' on ' . htmlspecialchars($equipmentRaw, ENT_QUOTES, 'UTF-8') : ''; ?>.
                </p>
            </div>

            <div class="grid <?php echo $metricGridClass; ?> gap-4 sm:gap-6">
                <?php foreach ($keyMetrics as $metric): ?>
                    <div class="flex flex-col justify-between rounded-2xl border border-white/15 bg-white/[0.06] backdrop-blur-sm p-6 hover:bg-white/[0.09] transition-colors">
                        <div class="flex items-start justify-between gap-3 mb-3.5">
                            <?php if ($metric['mode'] === 'numeric'): ?>
                                <div class="text-2xl sm:text-3xl font-bold leading-tight text-[#F4C300]">
                                    <?php echo htmlspecialchars($metric['value'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            <?php elseif ($metric['mode'] === 'paired'): ?>
                                <div class="text-base sm:text-lg font-bold leading-snug text-[#F4C300]">
                                    <?php echo htmlspecialchars($metric['value'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            <?php else: ?>
                                <span class="inline-flex items-center rounded-full bg-[#F4C300]/15 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.14em] text-[#F4C300] border border-[#F4C300]/25">
                                    <?php echo htmlspecialchars($metric['eyebrow'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            <?php endif; ?>
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-white/15 bg-white/10 text-white/90">
                                <?php if ($metric['icon'] === 'gauge'): ?>
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                <?php elseif ($metric['icon'] === 'trending'): ?>
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                                    </svg>
                                <?php elseif ($metric['icon'] === 'shield'): ?>
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                    </svg>
                                <?php else: ?>
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 13l4 4L19 7" />
                                    </svg>
                                <?php endif; ?>
                            </div>
                        </div>
                        <p class="<?php echo $metric['mode'] === 'statement' ? 'text-base font-semibold leading-snug text-white' : 'text-sm leading-relaxed text-[#E3ECE3]'; ?>">
                            <?php echo htmlspecialchars($metric['label'], ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- 4. TECHNICAL OVERVIEW, BENEFITS & ACTION HUB -->
<section id="benefits-deep-dive" class="bg-[#F7FAF7] py-12 sm:py-16 lg:py-20">
    <div class="container mx-auto px-4 lg:px-0">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
            <!-- Left Deep-Dive Content (7/12) -->
            <div class="lg:col-span-7 space-y-6">
                <?php if (!empty($caseStudy['introduction'])): ?>
                    <div class="rounded-2xl bg-white p-6 sm:p-8 border border-[#1A3B1B]/10 shadow-sm">
                        <span class="text-xs font-bold uppercase tracking-[0.16em] text-[#1A3B1B]/65">Application Context</span>
                        <h2 class="mt-1.5 mb-4 text-xl sm:text-2xl font-bold text-[#1A3B1B]">Project Overview</h2>
                        <div class="cs-prose text-sm sm:text-base">
                            <?php echo clean_content($caseStudy['introduction']); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($benefitPoints)): ?>
                    <div class="rounded-2xl bg-white p-6 sm:p-8 border border-[#1A3B1B]/10 shadow-sm">
                        <span class="text-xs font-bold uppercase tracking-[0.16em] text-[#1A3B1B]/65">Operational Impact</span>
                        <h2 class="mt-1.5 mb-5 text-xl sm:text-2xl font-bold text-[#1A3B1B]">Key Value &amp; Long-Term Benefits</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <?php foreach ($benefitPoints as $benefit): ?>
                                <div class="rounded-xl bg-[#EDF2ED]/70 border border-[#1A3B1B]/10 p-4 flex items-start gap-3">
                                    <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-[#1A3B1B] text-[#F4C300]">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </span>
                                    <div class="text-sm leading-relaxed text-[#46484E]">
                                        <?php echo csFormatBullet($benefit); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($quoteText !== ''): ?>
                    <blockquote class="relative overflow-hidden rounded-2xl bg-[#1A3B1B] p-6 sm:p-8 text-white shadow-sm">
                        <svg class="mb-3 h-7 w-7 text-[#F4C300]" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M9.983 3v7.391c0 5.704-3.731 9.57-8.983 10.609l-.995-2.151c2.432-.917 3.995-3.638 3.995-5.849h-4v-10h9.983zm14.017 0v7.391c0 5.704-3.748 9.571-9 10.609l-.996-2.151c2.433-.917 3.996-3.638 3.996-5.849h-3.983v-10h9.983z" />
                        </svg>
                        <p class="text-base sm:text-lg font-medium leading-relaxed text-white/95">
                            <?php echo htmlspecialchars($quoteText, ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                        <footer class="mt-4 pt-4 border-t border-white/15 flex flex-wrap items-center justify-between gap-2 text-xs text-white/75">
                            <span class="font-semibold text-[#F4C300]">MOSIL Field Engineering Summary</span>
                            <?php if ($industryRaw !== '' || $equipmentRaw !== ''): ?>
                                <span><?php echo htmlspecialchars(implode(' · ', array_filter([$industryRaw, $equipmentRaw])), ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endif; ?>
                        </footer>
                    </blockquote>
                <?php endif; ?>
            </div>

            <!-- Right Sticky Action & Spec Hub (5/12) -->
            <aside class="lg:col-span-5 lg:sticky lg:top-28 space-y-5 cs-no-print">
                <!-- Primary Conversion & Export Card -->
                <div class="rounded-2xl bg-white p-6 sm:p-8 border border-[#1A3B1B]/12 shadow-md">
                    <span class="inline-block rounded-full bg-[#EDF2ED] px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-[#1A3B1B]">
                        Take Action
                    </span>
                    <h3 class="mt-3 text-xl font-bold text-[#1A3B1B]">Achieve Similar Plant Reliability</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-[#595B62]">
                        Speak with our tribology specialists to benchmark your current lubricant performance or schedule a plant audit.
                    </p>

                    <div class="mt-6 flex flex-col gap-3">
                        <button
                            type="button"
                            class="open-global-contact-modal w-full inline-flex items-center justify-between rounded-xl bg-[#F4C300] px-5 py-4 text-left text-sm font-bold text-[#1A3B1B] shadow-sm hover:bg-[#e0b200] hover:shadow-md transition-all cursor-pointer"
                            data-modal-eyebrow="GET THIS RESULT"
                            data-modal-title="Book a Performance Audit"
                            data-subject="Case Study Audit Request: <?php echo htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8'); ?>">
                            <span class="flex items-center gap-3">
                                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span>Get this result: book a performance audit</span>
                            </span>
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                            </svg>
                        </button>

                        <a
                            href="<?php echo htmlspecialchars($whatsAppUrl, ENT_QUOTES, 'UTF-8'); ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="w-full inline-flex items-center justify-center gap-2.5 rounded-xl border border-[#1A3B1B]/20 bg-[#F7FAF7] px-5 py-3.5 text-sm font-semibold text-[#1A3B1B] hover:bg-[#EDF2ED] transition-colors">
                            <svg class="w-4 h-4 text-[#1A3B1B]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                            </svg>
                            <span>Share Case Study on WhatsApp</span>
                        </a>

                        <?php if ($caseStudyFileExists): ?>
                            <a
                                href="<?php echo htmlspecialchars($caseStudyFileUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                download
                                target="_blank"
                                rel="noopener noreferrer"
                                class="w-full inline-flex items-center justify-center gap-2.5 rounded-xl border border-[#1A3B1B]/20 bg-white px-5 py-3.5 text-sm font-semibold text-[#1A3B1B] hover:bg-[#EDF2ED] transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                                <span>Download Case Study PDF</span>
                            </a>
                        <?php else: ?>
                            <button
                                type="button"
                                onclick="window.print()"
                                class="w-full inline-flex items-center justify-center gap-2.5 rounded-xl border border-[#1A3B1B]/20 bg-white px-5 py-3.5 text-sm font-semibold text-[#1A3B1B] hover:bg-[#EDF2ED] transition-colors cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                </svg>
                                <span>Print / Save Report as PDF</span>
                            </button>
                        <?php endif; ?>
                    </div>

                    <!-- Quick Engineering Spec Summary -->
                    <?php if (!empty($heroSpecs)): ?>
                        <dl class="mt-6 pt-6 border-t border-[#EDF2ED] space-y-3 text-xs sm:text-sm">
                            <?php foreach ($heroSpecs as $spec): ?>
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-[#595B62] shrink-0"><?php echo htmlspecialchars($spec['label'], ENT_QUOTES, 'UTF-8'); ?></dt>
                                    <dd class="font-semibold text-[#1A3B1B] text-right"><?php echo htmlspecialchars($spec['value'], ENT_QUOTES, 'UTF-8'); ?></dd>
                                </div>
                            <?php endforeach; ?>
                        </dl>
                    <?php endif; ?>
                </div>
            </aside>
        </div>
    </div>
</section>

<!-- 5. EXPLORE RELEVANT CASE STUDIES CAROUSEL -->
<?php if (!empty($suggestedCaseStudies)): ?>
    <section class="bg-white py-12 sm:py-16 lg:py-20 border-t border-[#1A3B1B]/10 cs-no-print">
        <div class="container mx-auto px-4 lg:px-0">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8 sm:mb-10">
                <div>
                    <span class="text-xs font-bold uppercase tracking-[0.18em] text-[#1A3B1B]/65">Proven Across Industries</span>
                    <h2 class="mt-1.5 text-2xl sm:text-3xl font-bold text-[#1A3B1B]">Explore Relevant Case Studies</h2>
                </div>
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        class="case-detail-prev flex h-10 w-10 items-center justify-center rounded-full border border-[#1A3B1B]/20 text-[#1A3B1B] hover:bg-[#1A3B1B] hover:text-white transition-colors cursor-pointer"
                        aria-label="Previous case study">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>
                    <button
                        type="button"
                        class="case-detail-next flex h-10 w-10 items-center justify-center rounded-full border border-[#1A3B1B]/20 text-[#1A3B1B] hover:bg-[#1A3B1B] hover:text-white transition-colors cursor-pointer"
                        aria-label="Next case study">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                    <a href="<?php echo SITE_URL; ?>/case-studies" class="ml-1 inline-flex items-center gap-1.5 rounded-full bg-[#EDF2ED] px-4 py-2 text-xs font-bold text-[#1A3B1B] hover:bg-[#1A3B1B] hover:text-white transition-colors">
                        <span>View All</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                        </svg>
                    </a>
                </div>
            </div>

            <div class="swiper caseStudyDetailSwiper overflow-hidden pb-10">
                <div class="swiper-wrapper">
                    <?php foreach ($suggestedCaseStudies as $related):
                        $relTitle = csPlain($related['title'] ?? 'Case Study');
                        $relIndustry = csPlain($related['industry_segment'] ?? 'Case Study');
                        $relIntro = csPlain($related['introduction'] ?? ($related['challenge'] ?? ''));
                        $relSolution = csPlain($related['solution'] ?? '');
                        $relImage = csResolveUploadUrl($related['image'] ?? '', 'images');
                        $relImageUrl = $relImage['exists']
                            ? $relImage['url']
                            : rtrim(SITE_URL, '/') . '/assets/images/blog-default.jpg';
                        $relUrl = rtrim(SITE_URL, '/') . '/case-studies/' . urlencode($related['slug'] ?? '');
                    ?>
                        <div class="swiper-slide h-auto">
                            <a href="<?php echo htmlspecialchars($relUrl, ENT_QUOTES, 'UTF-8'); ?>" class="group flex h-full flex-col overflow-hidden rounded-2xl border border-[#1A3B1B]/10 bg-[#F7FAF7] hover:bg-white hover:shadow-lg transition-all duration-300">
                                <div class="relative aspect-[16/10] w-full overflow-hidden bg-[#0E2410]">
                                    <img
                                        src="<?php echo htmlspecialchars($relImageUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                        alt="<?php echo htmlspecialchars($relTitle, ENT_QUOTES, 'UTF-8'); ?>"
                                        class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105" />
                                    <span class="absolute top-3 left-3 rounded-full bg-[#1A3B1B]/90 backdrop-blur-sm px-3 py-1 text-[11px] font-semibold text-[#F4C300]">
                                        <?php echo htmlspecialchars($relIndustry !== '' ? $relIndustry : 'Case Study', ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </div>

                                <div class="flex flex-1 flex-col justify-between p-5 sm:p-6">
                                    <div>
                                        <h3 class="text-base sm:text-lg font-bold text-[#1A3B1B] leading-snug line-clamp-2 group-hover:text-[#132E16]">
                                            <?php echo htmlspecialchars($relTitle, ENT_QUOTES, 'UTF-8'); ?>
                                        </h3>
                                        <?php if ($relIntro !== ''): ?>
                                            <p class="mt-2.5 text-sm leading-relaxed text-[#595B62] line-clamp-3">
                                                <?php echo htmlspecialchars(cleanText($relIntro, 130), ENT_QUOTES, 'UTF-8'); ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>

                                    <div class="mt-5 pt-4 border-t border-[#1A3B1B]/10 flex items-center justify-between gap-2 text-xs font-bold text-[#1A3B1B]">
                                        <span class="truncate text-[#595B62] font-medium">
                                            <?php echo $relSolution !== '' && mb_strlen($relSolution) <= 32 ? htmlspecialchars($relSolution, ENT_QUOTES, 'UTF-8') : 'Field Case Report'; ?>
                                        </span>
                                        <span class="inline-flex shrink-0 items-center gap-1 text-[#1A3B1B] group-hover:translate-x-1 transition-transform">
                                            Read Report
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                                            </svg>
                                        </span>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="case-detail-pagination swiper-pagination !bottom-0"></div>
            </div>
        </div>
    </section>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Scroll reading progress indicator
    const progressEl = document.getElementById('cs-reading-progress');
    if (progressEl) {
        const updateProgress = function() {
            const docHeight = document.documentElement.scrollHeight - window.innerHeight;
            const ratio = docHeight > 0 ? Math.min(1, Math.max(0, window.scrollY / docHeight)) : 0;
            progressEl.style.transform = 'scaleX(' + ratio.toFixed(4) + ')';
        };
        updateProgress();
        window.addEventListener('scroll', updateProgress, { passive: true });
    }

    // Related case studies Swiper slider
    if (typeof Swiper !== 'undefined' && document.querySelector('.caseStudyDetailSwiper')) {
        new Swiper('.caseStudyDetailSwiper', {
            slidesPerView: 1,
            spaceBetween: 20,
            watchOverflow: true,
            navigation: {
                nextEl: '.case-detail-next',
                prevEl: '.case-detail-prev',
            },
            pagination: {
                el: '.case-detail-pagination',
                clickable: true,
            },
            breakpoints: {
                640: {
                    slidesPerView: 2,
                    spaceBetween: 22,
                },
                1024: {
                    slidesPerView: 3,
                    spaceBetween: 24,
                },
            },
        });
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
