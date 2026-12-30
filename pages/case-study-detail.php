<?php
$slug = $_GET['slug'] ?? '';
$caseStudy = $slug ? getCaseStudyBySlug($slug) : null;

if (!$caseStudy) {
    http_response_code(404);
    $pageTitle = 'Case Study Not Found - MOSIL Lubricants';
    $metaDescription = 'Requested case study could not be found.';
?>
    <section class="h-[100px] bg-white"></section>
    <section class="min-h-[60vh] flex items-center justify-center bg-[#FAFAFA] py-20 px-4">
        <div class="max-w-lg w-full bg-white rounded-[4px] p-10 text-center border border-[#DEDEDE]">
            <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-[#757575] mb-3">404 — Document Unavailable</p>
            <h1 class="text-2xl sm:text-3xl font-bold text-[#1A3B1B] mb-3">Case Study Not Found</h1>
            <p class="text-[#575757] text-sm sm:text-base leading-relaxed mb-8">The field performance report you requested may have been moved or archived. Browse our active industrial case studies below.</p>
            <a href="<?php echo SITE_URL; ?>/case-studies" class="inline-flex items-center gap-2 rounded-full bg-[#1A3B1B] px-7 py-3 text-sm font-bold text-white hover:bg-[#142e15] transition-colors">
                Browse All Case Studies
            </a>
        </div>
    </section>
<?php
    return;
}

if (!function_exists('csPlain')) {
    /**
     * Normalize TinyMCE HTML and pre-encoded entities into clean readable text.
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
     * Safely escape decoded plain DB text for HTML output without double-encoding ampersands.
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
     * Extract clean bullet points from TinyMCE HTML or delimited strings.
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
     * Format "Title ; Description" points as editorial bold lead-ins without duplicating punctuation.
     */
    function csFormatBullet($point)
    {
        $point = csPlain($point);
        if (strpos($point, ';') !== false) {
            $parts = explode(';', $point, 2);
            $lead = trim($parts[0]);
            $body = trim($parts[1] ?? '');
            if ($lead !== '' && $body !== '' && mb_strlen($lead) <= 65) {
                return '<strong class="font-bold text-[#1C1C1C]">' . htmlspecialchars($lead, ENT_QUOTES, 'UTF-8') . ':</strong> '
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
     * Build up to 4 clean dynamic outcome entries from result and benefits fields.
     */
    function csBuildKeyMetrics($resultHtml, $benefitsHtml)
    {
        $resultCandidates = array_map(function ($t) {
            return ['text' => $t, 'source' => 'Field Result'];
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

        // Pass 1: Extract quantitative KPI figures when present.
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
                if (mb_strlen($label) > 95) {
                    $label = rtrim(mb_substr($label, 0, 92)) . '...';
                }
                $metrics[] = [
                    'eyebrow' => $row['source'],
                    'value' => $value,
                    'label' => $label,
                    'mode' => 'numeric',
                ];
                $usedTexts[$text] = true;
            }
        }

        // Pass 2: Fill remaining slots with clean paired titles or single full statements (never broken 3-word slices).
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
                        'eyebrow' => $row['source'],
                        'value' => $head,
                        'label' => mb_strlen($tail) > 95 ? rtrim(mb_substr($tail, 0, 92)) . '...' : $tail,
                        'mode' => 'paired',
                    ];
                    $usedTexts[$text] = true;
                    continue;
                }
            }

            $cleanStatement = trim(str_replace(';', ': ', $text));
            if (mb_strlen($cleanStatement) > 110) {
                $cleanStatement = rtrim(mb_substr($cleanStatement, 0, 107)) . '...';
            }
            $metrics[] = [
                'eyebrow' => $row['source'],
                'value' => '',
                'label' => $cleanStatement,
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
$expectationPoints = csExtractPoints($caseStudy['expectation'] ?? '', 5);
$solutionPoints = csExtractPoints($caseStudy['solution'] ?? '', 6);
$recommendationPoints = csExtractPoints($caseStudy['recommendation'] ?? '', 6);
$resultPoints = csExtractPoints($caseStudy['result'] ?? '', 6);
$benefitPoints = csExtractPoints($caseStudy['benefits'] ?? '', 6);

// Short product identifiers (e.g. "MOSIL SN - 5120") receive a product formulation anchor block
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
    $heroSpecs[] = ['label' => 'Product Applied', 'value' => $solutionPlain];
} elseif ($createdFormatted !== '') {
    $heroSpecs[] = ['label' => 'Report Date', 'value' => $createdFormatted];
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
    3 => 'grid-cols-1 sm:grid-cols-3',
    4 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
];
$metricGridClass = $metricGridMap[$metricCount] ?? 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4';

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
?>

<style>
    .cs-progress-bar {
        transform-origin: left center;
        transform: scaleX(0);
        transition: transform 80ms linear;
    }
    .cs-prose p {
        margin-bottom: 1rem;
        line-height: 1.75;
        color: #2E2E2E;
    }
    .cs-prose p:last-child {
        margin-bottom: 0;
    }
    .cs-prose ul, .cs-prose ol {
        margin: 0.75rem 0 1rem 1.25rem;
        color: #2E2E2E;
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

<!-- Reading Progress Indicator -->
<div id="cs-reading-progress-wrap" class="fixed top-0 left-0 right-0 z-[60] h-[3px] bg-transparent pointer-events-none">
    <div id="cs-reading-progress" class="cs-progress-bar h-full w-full bg-[#F4C300]"></div>
</div>

<!-- 1. ARCHITECTURAL MONOGRAPH MASTHEAD -->
<section class="bg-[#1A3B1B] text-white pt-[136px] pb-14 sm:pt-[144px] sm:pb-16 lg:pt-[152px] lg:pb-20 border-b-[3px] border-[#F4C300]">
    <div class="w-full max-w-[1220px] mx-auto px-5 sm:px-8 lg:px-12">
        <!-- Breadcrumb -->
        <nav class="mb-7 sm:mb-8 flex items-center gap-2 text-[13px] text-white/65 flex-wrap" aria-label="Breadcrumb">
            <a href="<?php echo SITE_URL; ?>/" class="hover:text-white transition-colors font-light">Home</a>
            <span class="text-white/35">/</span>
            <a href="<?php echo SITE_URL; ?>/newsroom" class="hover:text-white transition-colors font-light">Newsroom</a>
            <span class="text-white/35">/</span>
            <a href="<?php echo SITE_URL; ?>/case-studies" class="hover:text-white transition-colors font-light">Case Studies</a>
            <span class="text-white/35">/</span>
            <span class="text-[#F4C300] font-normal line-clamp-1 max-w-[260px] sm:max-w-lg"><?php echo htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8'); ?></span>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-16 items-center">
            <!-- Left Editorial Header (7/12) -->
            <div class="lg:col-span-7">
                <!-- Typographic Category Eyebrow -->
                <div class="flex flex-wrap items-center gap-3 text-[11px] sm:text-xs font-bold uppercase tracking-[0.16em] text-[#F4C300] mb-4">
                    <span class="inline-block w-7 h-[2px] bg-[#F4C300]"></span>
                    <span><?php echo htmlspecialchars($industryRaw !== '' ? $industryRaw : 'Technical Field Report', ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="text-white/35 font-normal">·</span>
                    <span class="text-white/75 font-normal normal-case tracking-normal"><?php echo $readMinutes; ?> min read</span>
                </div>

                <!-- Title -->
                <h1 class="text-[30px] sm:text-[38px] lg:text-[46px] font-bold leading-[1.15] tracking-[-0.015em] text-white">
                    <?php echo htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8'); ?>
                </h1>

                <!-- Concise Summary Lead -->
                <?php if ($introSummary !== ''): ?>
                    <p class="mt-5 text-[15px] sm:text-[17px] leading-[1.68] text-white/80 font-light max-w-xl">
                        <?php echo htmlspecialchars($introSummary, ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                <?php endif; ?>

                <!-- Primary Actions -->
                <div class="mt-8 flex flex-wrap items-center gap-6 cs-no-print">
                    <button
                        type="button"
                        class="open-global-contact-modal inline-flex items-center gap-2.5 rounded-full bg-[#F4C300] px-7 py-3.5 text-sm font-bold text-[#1A3B1B] hover:bg-[#F9DC6B] transition-colors cursor-pointer"
                        data-modal-eyebrow="APPLICATION CONSULTATION"
                        data-modal-title="Discuss Similar Application Results"
                        data-subject="Case Study Consultation: <?php echo htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8'); ?>">
                        <span>Connect with a Lubrication Expert</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                        </svg>
                    </button>

                    <?php if ($caseStudyFileExists): ?>
                        <a
                            href="<?php echo htmlspecialchars($caseStudyFileUrl, ENT_QUOTES, 'UTF-8'); ?>"
                            download
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-2 text-sm font-bold text-white border-b border-white/40 pb-1 hover:text-[#F4C300] hover:border-[#F4C300] transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            <span>Download Case Study PDF</span>
                        </a>
                    <?php elseif (!empty($keyMetrics)): ?>
                        <a href="#verified-outcomes" class="inline-flex items-center gap-1.5 text-sm font-bold text-white border-b border-white/40 pb-1 hover:text-[#F4C300] hover:border-[#F4C300] transition-colors">
                            <span>Jump to Results</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                            </svg>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Gallery Plate Image (5/12) -->
            <div class="lg:col-span-5">
                <figure class="bg-white p-3 sm:p-4 rounded-[6px] shadow-2xl">
                    <div class="aspect-[4/3] w-full overflow-hidden bg-[#F7F8F7] rounded-[3px]">
                        <img
                            src="<?php echo htmlspecialchars($heroImageUrl, ENT_QUOTES, 'UTF-8'); ?>"
                            alt="<?php echo htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8'); ?>"
                            class="w-full h-full object-cover" />
                    </div>
                    <?php if ($equipmentRaw !== '' || $createdFormatted !== ''): ?>
                        <figcaption class="pt-3 pb-0.5 px-1 flex items-center justify-between gap-3 border-t border-[#EAECEA] mt-3 text-xs text-[#666666]">
                            <span class="font-medium text-[#1C1C1C] truncate">
                                <?php echo htmlspecialchars($equipmentRaw !== '' ? $equipmentRaw : $titleRaw, ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                            <?php if ($createdFormatted !== ''): ?>
                                <span class="shrink-0 text-[#757575]"><?php echo htmlspecialchars($createdFormatted, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endif; ?>
                        </figcaption>
                    <?php endif; ?>
                </figure>
            </div>
        </div>

        <!-- Ruled Specification Strip anchored cleanly below hero visual -->
        <?php if (!empty($heroSpecs)): ?>
            <dl class="mt-12 sm:mt-14 pt-7 border-t border-white/15 grid <?php echo $heroSpecGridClass; ?> gap-x-8 gap-y-5">
                <?php foreach ($heroSpecs as $idx => $spec): ?>
                    <div class="<?php echo $idx > 0 ? 'lg:border-l lg:border-white/15 lg:pl-8' : ''; ?>">
                        <dt class="text-[10px] font-bold uppercase tracking-[0.14em] text-white/55">
                            <?php echo htmlspecialchars($spec['label'], ENT_QUOTES, 'UTF-8'); ?>
                        </dt>
                        <dd class="mt-1.5 text-sm sm:text-[15px] font-bold text-white leading-snug">
                            <?php echo htmlspecialchars($spec['value'], ENT_QUOTES, 'UTF-8'); ?>
                        </dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        <?php endif; ?>
    </div>
</section>

<!-- 2. EDITORIAL TECHNICAL NARRATIVE (GENEROUS TWO-TRACK READING LAYOUT) -->
<section class="bg-white py-16 sm:py-20 lg:py-24">
    <div class="w-full max-w-[1220px] mx-auto px-5 sm:px-8 lg:px-12">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-16 items-start">
            <!-- Left Sticky Summary Rail (4/12) -->
            <aside class="lg:col-span-4 lg:sticky lg:top-[132px] space-y-7 order-2 lg:order-1">
                <?php if ($isShortProductSolution): ?>
                    <!-- Recommended Formulation Anchor -->
                    <div class="bg-[#FEF9E6] border-l-4 border-[#F4C300] p-7 rounded-r-[4px]">
                        <div class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#666666]">MOSIL Product Applied</div>
                        <div class="mt-2 text-2xl font-bold text-[#1A3B1B] tracking-tight">
                            <?php echo htmlspecialchars($solutionPlain, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        <?php if ($applicationRaw !== '' || $equipmentRaw !== ''): ?>
                            <p class="mt-2.5 text-xs leading-relaxed text-[#575757]">
                                Specified for <?php echo htmlspecialchars(implode(' · ', array_filter([$applicationRaw, $equipmentRaw])), ENT_QUOTES, 'UTF-8'); ?>.
                            </p>
                        <?php endif; ?>
                        <a href="<?php echo SITE_URL; ?>/product-finder?search=<?php echo urlencode($productSearchQuery); ?>"
                           class="mt-5 inline-flex items-center gap-1.5 text-sm font-bold text-[#1A3B1B] border-b-2 border-[#F4C300] pb-0.5 hover:opacity-80 transition-opacity cs-no-print">
                            <span>View in Product Catalogue</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                            </svg>
                        </a>
                    </div>
                <?php endif; ?>

                <!-- Action & Document Box -->
                <div class="bg-[#FAFAFA] border border-[#E2E5E2] rounded-[4px] p-7 cs-no-print">
                    <div class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#757575] mb-2">Engineering Support</div>
                    <h2 class="text-lg font-bold text-[#1A3B1B] leading-snug">Evaluate This Solution for Your Plant</h2>
                    <p class="mt-2.5 text-sm leading-relaxed text-[#666666]">
                        Request product datasheets, trial quantities, or an application audit tailored to your equipment.
                    </p>

                    <button
                        type="button"
                        class="open-global-contact-modal mt-6 w-full rounded-full bg-[#1A3B1B] px-5 py-3.5 text-sm font-bold text-white hover:bg-[#30442C] transition-colors cursor-pointer"
                        data-modal-eyebrow="GET THIS RESULT"
                        data-modal-title="Book a Performance Audit"
                        data-subject="Case Study Inquiry: <?php echo htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8'); ?>">
                        Book a Performance Audit
                    </button>

                    <div class="mt-5 pt-5 border-t border-[#E2E5E2] grid grid-cols-2 divide-x divide-[#E2E5E2] text-center text-xs font-bold text-[#1A3B1B]">
                        <a
                            href="<?php echo htmlspecialchars($whatsAppUrl, ENT_QUOTES, 'UTF-8'); ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="py-1.5 hover:text-[#30442C] transition-colors">
                            Share on WhatsApp
                        </a>

                        <?php if ($caseStudyFileExists): ?>
                            <a
                                href="<?php echo htmlspecialchars($caseStudyFileUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                download
                                target="_blank"
                                rel="noopener noreferrer"
                                class="py-1.5 hover:text-[#30442C] transition-colors">
                                Download PDF
                            </a>
                        <?php else: ?>
                            <button
                                type="button"
                                onclick="window.print()"
                                class="py-1.5 hover:text-[#30442C] transition-colors cursor-pointer">
                                Print / Save PDF
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </aside>

            <!-- Right Editorial Narrative Track (8/12 with comfortable ~68ch reading width) -->
            <div class="lg:col-span-8 max-w-[68ch] space-y-14 sm:space-y-16 order-1 lg:order-2">
                <!-- Chapter 01: Introduction / Application Context -->
                <?php if (!empty($caseStudy['introduction'])): ?>
                    <div>
                        <span class="block text-[11px] font-bold uppercase tracking-[0.14em] text-[#666666] mb-1.5">01 · Application Context</span>
                        <div class="border-b-2 border-[#F4C300] pb-2.5 mb-6">
                            <h2 class="text-2xl sm:text-[32px] font-normal text-[#1A3B1B] leading-[1.2]">Project Background</h2>
                        </div>
                        <div class="cs-prose text-[15px] sm:text-base">
                            <?php echo clean_content($caseStudy['introduction']); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Chapter 02: Operating Challenge & Expectation -->
                <?php if (!empty($challengePoints) || !empty($expectationPoints)): ?>
                    <div>
                        <span class="block text-[11px] font-bold uppercase tracking-[0.14em] text-[#666666] mb-1.5">02 · Failure Analysis</span>
                        <div class="border-b-2 border-[#F4C300] pb-2.5 mb-6">
                            <h2 class="text-2xl sm:text-[32px] font-normal text-[#1A3B1B] leading-[1.2]">The Operating Challenge</h2>
                        </div>

                        <?php if (!empty($challengePoints)): ?>
                            <ul class="space-y-4 text-[15px] sm:text-base leading-[1.7] text-[#2E2E2E]">
                                <?php foreach ($challengePoints as $point): ?>
                                    <li class="flex items-start gap-3.5">
                                        <span class="mt-[11px] w-2.5 h-[2px] shrink-0 bg-[#1A3B1B]"></span>
                                        <span><?php echo csFormatBullet($point); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>

                        <?php if (!empty($expectationPoints)): ?>
                            <div class="mt-8 bg-[#FAFAFA] border-l-[3px] border-[#1A3B1B] p-6 sm:p-7">
                                <div class="text-xs font-bold uppercase tracking-[0.12em] text-[#1A3B1B] mb-3.5">Customer Performance Expectations</div>
                                <ul class="space-y-2.5 text-sm sm:text-[15px] leading-[1.65] text-[#4B4D4B]">
                                    <?php foreach ($expectationPoints as $expPoint): ?>
                                        <li class="flex items-start gap-3">
                                            <span class="mt-2 h-1.5 w-1.5 shrink-0 bg-[#F4C300]"></span>
                                            <span><?php echo csFormatBullet($expPoint); ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Chapter 03: The MOSIL Solution & Recommendations -->
                <?php if ($solutionPlain !== '' || !empty($recommendationPoints)): ?>
                    <div>
                        <span class="block text-[11px] font-bold uppercase tracking-[0.14em] text-[#666666] mb-1.5">03 · Engineering Strategy</span>
                        <div class="border-b-2 border-[#F4C300] pb-2.5 mb-6">
                            <h2 class="text-2xl sm:text-[32px] font-normal text-[#1A3B1B] leading-[1.2]">The MOSIL Solution</h2>
                        </div>

                        <?php if ($isShortProductSolution): ?>
                            <p class="text-[15px] sm:text-base leading-[1.75] text-[#2E2E2E]">
                                MOSIL engineers transitioned the
                                <?php echo $equipmentRaw !== '' ? '<strong class="font-bold text-[#1C1C1C]">' . htmlspecialchars($equipmentRaw, ENT_QUOTES, 'UTF-8') . '</strong>' : 'equipment'; ?>
                                to <strong class="font-bold text-[#1A3B1B]"><?php echo htmlspecialchars($solutionPlain, ENT_QUOTES, 'UTF-8'); ?></strong><?php echo $applicationRaw !== '' ? ' for ' . htmlspecialchars($applicationRaw, ENT_QUOTES, 'UTF-8') : ''; ?><?php echo $industryRaw !== '' ? ' in ' . htmlspecialchars($industryRaw, ENT_QUOTES, 'UTF-8') : ''; ?>, resolving the baseline lubrication bottleneck identified during inspection.
                            </p>
                        <?php elseif (!empty($solutionPoints)): ?>
                            <ul class="space-y-4 text-[15px] sm:text-base leading-[1.7] text-[#2E2E2E]">
                                <?php foreach ($solutionPoints as $point): ?>
                                    <li class="flex items-start gap-3.5">
                                        <span class="mt-[11px] w-2.5 h-[2px] shrink-0 bg-[#F4C300]"></span>
                                        <span><?php echo csFormatBullet($point); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>

                        <?php if (!empty($recommendationPoints)): ?>
                            <div class="mt-8 bg-[#FEF9E6]/65 border-l-[3px] border-[#F4C300] p-6 sm:p-7">
                                <div class="text-xs font-bold uppercase tracking-[0.12em] text-[#1A3B1B] mb-3.5">Application Recommendations</div>
                                <ul class="space-y-2.5 text-sm sm:text-[15px] leading-[1.65] text-[#2E2E2E]">
                                    <?php foreach ($recommendationPoints as $recPoint): ?>
                                        <li class="flex items-start gap-3">
                                            <span class="mt-[10px] w-2 h-[2px] shrink-0 bg-[#1A3B1B]"></span>
                                            <span><?php echo csFormatBullet($recPoint); ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- 3. VERIFIED OUTCOMES LEDGER (LIGHT AIRY SAGE BAND #F4F6F4) -->
<?php if (!empty($keyMetrics) || !empty($resultPoints) || !empty($benefitPoints)): ?>
    <section id="verified-outcomes" class="bg-[#F4F6F4] py-16 sm:py-20 lg:py-24 border-y border-[#E2E6E2]">
        <div class="w-full max-w-[1220px] mx-auto px-5 sm:px-8 lg:px-12">
            <div class="mb-10 sm:mb-12">
                <span class="block text-[11px] font-bold uppercase tracking-[0.14em] text-[#666666] mb-1.5">Field Impact &amp; ROI</span>
                <div class="border-b-2 border-[#F4C300] pb-2.5 flex flex-col md:flex-row md:items-end justify-between gap-2">
                    <h2 class="text-2xl sm:text-[36px] font-normal text-[#1A3B1B] leading-[1.2]">
                        Verified Performance Results
                    </h2>
                    <?php if ($equipmentRaw !== ''): ?>
                        <span class="text-xs sm:text-sm text-[#575757]">
                            Evaluated on <strong class="font-bold text-[#1A3B1B]"><?php echo htmlspecialchars($equipmentRaw, ENT_QUOTES, 'UTF-8'); ?></strong>
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Dynamic KPI / Highlight Ledger Cards -->
            <?php if (!empty($keyMetrics)): ?>
                <div class="grid <?php echo $metricGridClass; ?> gap-6 lg:gap-7 mb-10 sm:mb-12">
                    <?php foreach ($keyMetrics as $idx => $metric): ?>
                        <div class="bg-white border border-[#E2E6E2] border-t-[3px] border-t-[#1A3B1B] rounded-[4px] p-7 sm:p-8 flex flex-col justify-between">
                            <div>
                                <?php if ($metric['mode'] === 'numeric'): ?>
                                    <div class="text-3xl sm:text-[40px] font-bold leading-none tracking-tight text-[#1A3B1B]">
                                        <?php echo htmlspecialchars($metric['value'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <div class="w-8 h-[2px] bg-[#F4C300] my-3.5"></div>
                                    <p class="text-sm leading-relaxed text-[#4B4D4B]">
                                        <?php echo htmlspecialchars($metric['label'], ENT_QUOTES, 'UTF-8'); ?>
                                    </p>
                                <?php elseif ($metric['mode'] === 'paired'): ?>
                                    <span class="block text-[10px] font-bold uppercase tracking-[0.14em] text-[#757575] mb-2.5">
                                        <?php echo htmlspecialchars(sprintf('%02d · %s', $idx + 1, $metric['eyebrow']), ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                    <h3 class="text-lg font-bold text-[#1A3B1B] leading-snug mb-2">
                                        <?php echo htmlspecialchars($metric['value'], ENT_QUOTES, 'UTF-8'); ?>
                                    </h3>
                                    <p class="text-sm leading-relaxed text-[#575757]">
                                        <?php echo htmlspecialchars($metric['label'], ENT_QUOTES, 'UTF-8'); ?>
                                    </p>
                                <?php else: ?>
                                    <span class="block text-[10px] font-bold uppercase tracking-[0.14em] text-[#757575] mb-2.5">
                                        <?php echo htmlspecialchars(sprintf('%02d · %s', $idx + 1, $metric['eyebrow']), ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                    <p class="text-[15px] font-bold leading-relaxed text-[#1A3B1B]">
                                        <?php echo htmlspecialchars($metric['label'], ENT_QUOTES, 'UTF-8'); ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Two-Column Detailed Results & Operational Benefits Ledger -->
            <?php if (!empty($resultPoints) || !empty($benefitPoints)): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8">
                    <?php if (!empty($resultPoints)): ?>
                        <div class="bg-white border border-[#E2E6E2] rounded-[4px] p-7 sm:p-9">
                            <h3 class="text-lg font-bold text-[#1A3B1B] border-b border-[#EAECEA] pb-3.5 mb-6">
                                Measured Performance Outcomes
                            </h3>
                            <ul class="space-y-4 text-sm sm:text-[15px] leading-[1.68] text-[#2E2E2E]">
                                <?php foreach ($resultPoints as $point): ?>
                                    <li class="flex items-start gap-3">
                                        <span class="mt-1 flex h-4 w-4 shrink-0 items-center justify-center rounded-[2px] bg-[#1A3B1B] text-[#F4C300]">
                                            <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </span>
                                        <span><?php echo csFormatBullet($point); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($benefitPoints)): ?>
                        <div class="bg-white border border-[#E2E6E2] rounded-[4px] p-7 sm:p-9">
                            <h3 class="text-lg font-bold text-[#1A3B1B] border-b border-[#EAECEA] pb-3.5 mb-6">
                                Key Value &amp; Long-Term Benefits
                            </h3>
                            <ul class="space-y-4 text-sm sm:text-[15px] leading-[1.68] text-[#2E2E2E]">
                                <?php foreach ($benefitPoints as $benefit): ?>
                                    <li class="flex items-start gap-3">
                                        <span class="mt-[10px] w-2.5 h-[2px] shrink-0 bg-[#F4C300]"></span>
                                        <span><?php echo csFormatBullet($benefit); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Editorial Summary Quote Strip -->
            <?php if ($quoteText !== ''): ?>
                <div class="mt-8 bg-white border border-[#E2E6E2] border-l-4 border-l-[#F4C300] rounded-r-[4px] p-7 sm:p-9 flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div class="max-w-3xl">
                        <span class="block text-[10px] font-bold uppercase tracking-[0.16em] text-[#757575] mb-2">Key Takeaway</span>
                        <p class="text-base sm:text-lg font-bold text-[#1A3B1B] leading-relaxed">
                            <?php echo htmlspecialchars($quoteText, ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                    </div>
                    <button
                        type="button"
                        class="open-global-contact-modal shrink-0 inline-flex items-center justify-center rounded-full bg-[#F4C300] px-7 py-3.5 text-sm font-bold text-[#1A3B1B] hover:bg-[#F9DC6B] transition-colors cursor-pointer cs-no-print"
                        data-modal-eyebrow="GET THIS RESULT"
                        data-modal-title="Apply This Solution to Your Plant"
                        data-subject="Case Study Consultation: <?php echo htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8'); ?>">
                        Get This Result
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<!-- 4. EXPLORE RELEVANT CASE STUDIES (ALIGNED WITH BLOG DETAIL & CASE STUDIES LISTING) -->
<?php if (!empty($suggestedCaseStudies)): ?>
    <section class="w-full bg-white py-16 sm:py-20 lg:py-24 cs-no-print">
        <div class="w-full max-w-[1220px] mx-auto px-5 sm:px-8 lg:px-12">
            <div class="py-3.5">
                <span class="block text-[#666666] text-[10px] md:text-[12px] uppercase tracking-[0.04em] mb-1">
                    Proven Across Industries
                </span>
                <div class="border-b-2 border-[#F4C300] pb-2 flex items-end justify-between gap-4">
                    <h2 class="text-[#1A3B1B] font-normal text-2xl md:text-[40px] leading-[120%] tracking-normal capitalize">
                        Explore Relevant Case Studies
                    </h2>
                    <div class="hidden md:inline-flex items-center gap-3 shrink-0">
                        <button
                            type="button"
                            class="case-detail-prev w-8 h-8 flex items-center justify-center rounded-full border-2 border-[#1A3B1B] text-[#1A3B1B] hover:bg-[#1A3B1B] hover:text-white transition-colors cursor-pointer"
                            aria-label="Previous case study">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 rotate-180" viewBox="0 0 16 16" fill="none">
                                <path d="M8.88331 3.17188L13.325 7.61353M13.325 7.61353L8.88331 12.0552M13.325 7.61353L1.90356 7.61353" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>
                        <button
                            type="button"
                            class="case-detail-next w-8 h-8 flex items-center justify-center rounded-full border-2 border-[#1A3B1B] text-[#1A3B1B] hover:bg-[#1A3B1B] hover:text-white transition-colors cursor-pointer"
                            aria-label="Next case study">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 16 16" fill="none">
                                <path d="M8.88331 3.17188L13.325 7.61353M13.325 7.61353L8.88331 12.0552M13.325 7.61353L1.90356 7.61353" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <div class="swiper caseStudyDetailSwiper overflow-hidden mt-6 md:mt-8 pb-8">
                <div class="swiper-wrapper">
                    <?php foreach ($suggestedCaseStudies as $related):
                        $relTitle = csPlain($related['title'] ?? 'Case Study');
                        $relIndustry = csPlain($related['industry_segment'] ?? 'Case Study');
                        $relIntro = csPlain($related['introduction'] ?? ($related['challenge'] ?? ''));
                        $relDate = !empty($related['created_at']) ? formatDateWithCurrentYear($related['created_at'], 'F d') : '';
                        $relImage = csResolveUploadUrl($related['image'] ?? '', 'images');
                        $relImageUrl = $relImage['exists']
                            ? $relImage['url']
                            : rtrim(SITE_URL, '/') . '/assets/images/blog-default.jpg';
                        $relUrl = rtrim(SITE_URL, '/') . '/case-studies/' . urlencode($related['slug'] ?? '');
                    ?>
                        <div class="swiper-slide h-auto">
                            <article class="flex flex-col h-full bg-white group">
                                <a href="<?php echo htmlspecialchars($relUrl, ENT_QUOTES, 'UTF-8'); ?>" class="relative block h-[220px] sm:h-[240px] w-full rounded-[4px] overflow-hidden bg-[#F5F5F5]">
                                    <img
                                        src="<?php echo htmlspecialchars($relImageUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                        alt="<?php echo htmlspecialchars($relTitle, ENT_QUOTES, 'UTF-8'); ?>"
                                        class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105" />
                                    <span class="absolute bottom-2.5 left-2.5 px-2.5 py-1 bg-[#F4C300] text-[#1A3B1B] font-bold text-[10px] leading-[135%] tracking-[0.04em] uppercase">
                                        <?php echo htmlspecialchars($relIndustry !== '' ? $relIndustry : 'Case Study', ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </a>

                                <div class="pt-4 flex flex-col flex-1">
                                    <h3 class="font-bold text-[18px] leading-[140%] text-[#3B3B3B] mb-2 line-clamp-2">
                                        <a href="<?php echo htmlspecialchars($relUrl, ENT_QUOTES, 'UTF-8'); ?>" class="hover:text-[#1A3B1B] transition-colors">
                                            <?php echo htmlspecialchars($relTitle, ENT_QUOTES, 'UTF-8'); ?>
                                        </a>
                                    </h3>
                                    <?php if ($relIntro !== ''): ?>
                                        <p class="text-[#757575] text-[15px] leading-[155%] mb-4 line-clamp-3 flex-grow">
                                            <?php echo htmlspecialchars(cleanText($relIntro, 130), ENT_QUOTES, 'UTF-8'); ?>
                                        </p>
                                    <?php endif; ?>
                                    <div class="mt-auto">
                                        <?php if ($relDate !== ''): ?>
                                            <p class="text-[#A3A3A3] text-[13px] mb-2.5">
                                                Case Study | <?php echo htmlspecialchars($relDate, ENT_QUOTES, 'UTF-8'); ?>
                                            </p>
                                        <?php endif; ?>
                                        <a href="<?php echo htmlspecialchars($relUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                           class="inline-block text-[#1A3B1B] font-bold text-[16px] border-b-2 border-transparent hover:border-[#F4C300] pb-0.5 transition-all">
                                            Read Case Study
                                        </a>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Mobile Controls matching blog-detail.php -->
                <div class="md:hidden flex justify-end items-center gap-3 mt-4">
                    <button
                        type="button"
                        class="mobile-case-prev w-8 h-8 flex items-center justify-center rounded-full border-2 border-[#1A3B1B] text-[#1A3B1B] cursor-pointer"
                        aria-label="Previous case study">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 rotate-180" viewBox="0 0 16 16" fill="none">
                            <path d="M8.88331 3.17188L13.325 7.61353M13.325 7.61353L8.88331 12.0552M13.325 7.61353L1.90356 7.61353" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>
                    <button
                        type="button"
                        class="mobile-case-next w-8 h-8 flex items-center justify-center rounded-full border-2 border-[#1A3B1B] text-[#1A3B1B] cursor-pointer"
                        aria-label="Next case study">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 16 16" fill="none">
                            <path d="M8.88331 3.17188L13.325 7.61353M13.325 7.61353L8.88331 12.0552M13.325 7.61353L1.90356 7.61353" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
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

    if (typeof Swiper !== 'undefined' && document.querySelector('.caseStudyDetailSwiper')) {
        const csSwiper = new Swiper('.caseStudyDetailSwiper', {
            slidesPerView: 1,
            spaceBetween: 20,
            watchOverflow: true,
            navigation: {
                nextEl: '.case-detail-next',
                prevEl: '.case-detail-prev',
            },
            breakpoints: {
                640: {
                    slidesPerView: 2,
                    spaceBetween: 24,
                },
                1024: {
                    slidesPerView: 3,
                    spaceBetween: 32,
                },
            },
        });

        const mobPrev = document.querySelector('.mobile-case-prev');
        const mobNext = document.querySelector('.mobile-case-next');
        if (mobPrev) mobPrev.addEventListener('click', () => csSwiper.slidePrev());
        if (mobNext) mobNext.addEventListener('click', () => csSwiper.slideNext());
    }
});
</script>
