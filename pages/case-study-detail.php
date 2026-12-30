<?php
$slug = $_GET['slug'] ?? '';
$caseStudy = $slug ? getCaseStudyBySlug($slug) : null;

if (!$caseStudy) {
    http_response_code(404);
    $pageTitle = 'Case Study Not Found - MOSIL Lubricants';
    $metaDescription = 'Requested case study could not be found.';
?>
    <section class="h-[100px] bg-white"></section>
    <section class="min-h-[60vh] flex items-center justify-center bg-[#F6F7F5] py-20 px-4">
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
     * Format "Title ; Description" points as crisp highlighted lead-ins.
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
     * Build up to 4 dynamic outcome entries from result and benefits fields.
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
                    'eyebrow' => $row['source'],
                    'value' => $value,
                    'label' => $label,
                    'mode' => 'numeric',
                ];
                $usedTexts[$text] = true;
            }
        }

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
            if (mb_strlen($cleanStatement) > 105) {
                $cleanStatement = rtrim(mb_substr($cleanStatement, 0, 102)) . '...';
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
$introSummary = $introPlain !== '' ? cleanText($introPlain, 200) : ($challengePlain !== '' ? cleanText($challengePlain, 200) : '');

$challengePoints = csExtractPoints($caseStudy['challenge'] ?? '', 6);
$expectationPoints = csExtractPoints($caseStudy['expectation'] ?? '', 4);
$solutionPoints = csExtractPoints($caseStudy['solution'] ?? '', 6);
$recommendationPoints = csExtractPoints($caseStudy['recommendation'] ?? '', 5);
$resultPoints = csExtractPoints($caseStudy['result'] ?? '', 6);
$benefitPoints = csExtractPoints($caseStudy['benefits'] ?? '', 6);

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

$shareUrl = rtrim(SITE_URL, '/') . '/case-studies/' . urlencode($caseStudy['slug'] ?? $slug);
$whatsAppUrl = 'https://wa.me/?text=' . rawurlencode($titleRaw . ' - MOSIL Case Study: ' . $shareUrl);

$quoteText = !empty($resultPoints[0])
    ? str_replace(';', ': ', $resultPoints[0])
    : (!empty($benefitPoints[0]) ? str_replace(';', ': ', $benefitPoints[0]) : $introSummary);

$heroSpecs = [];
if ($industryRaw !== '') {
    $heroSpecs[] = ['label' => 'Industry', 'value' => $industryRaw];
}
if ($equipmentRaw !== '') {
    $heroSpecs[] = ['label' => 'Equipment', 'value' => $equipmentRaw];
}
if ($applicationRaw !== '') {
    $heroSpecs[] = ['label' => 'Application', 'value' => $applicationRaw];
}
if ($isShortProductSolution) {
    $heroSpecs[] = ['label' => 'MOSIL Product', 'value' => $solutionPlain];
}

$heroSpecsGridMap = [
    1 => 'grid-cols-1',
    2 => 'grid-cols-2',
    3 => 'grid-cols-2 sm:grid-cols-3',
    4 => 'grid-cols-2 sm:grid-cols-4',
];
$heroSpecsGridClass = $heroSpecsGridMap[count($heroSpecs)] ?? 'grid-cols-2 sm:grid-cols-4';

$metricCount = count($keyMetrics);
$metricGridMap = [
    1 => 'grid-cols-1',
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
        margin-bottom: 0.9rem;
        line-height: 1.72;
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

<!-- Scroll Progress Bar -->
<div id="cs-reading-progress-wrap" class="fixed top-0 left-0 right-0 z-[60] h-[3px] bg-transparent pointer-events-none">
    <div id="cs-reading-progress" class="cs-progress-bar h-full w-full bg-[#F4C300]"></div>
</div>

<!-- 1. HERO BANNER (Clean MOSIL Forest Green Left + Blueprint Backdrop & Equipment Image Right) -->
<section class="relative overflow-hidden bg-[#1A3B1B] text-white pt-[124px] pb-10 sm:pt-[132px] sm:pb-12 lg:pt-[138px] lg:pb-12">
    <!-- Subtle Engineering Blueprint Image Blended cleanly on Right Side -->
    <div class="pointer-events-none absolute inset-0 z-0">
        <img
            src="<?php echo SITE_URL; ?>/assets/images/ui/case-study-banner.webp"
            alt=""
            class="hidden md:block absolute right-0 top-0 h-full w-[62%] object-cover object-center opacity-35" />
        <div class="hidden md:block absolute inset-0"
             style="background: linear-gradient(90deg, #1A3B1B 0%, #1A3B1B 42%, rgba(26, 59, 27, 0.90) 56%, rgba(26, 59, 27, 0.55) 78%, rgba(26, 59, 27, 0.35) 100%);"></div>
    </div>

    <div class="relative z-10 w-full max-w-[1220px] mx-auto px-5 sm:px-8 lg:px-10">
        <!-- Breadcrumb -->
        <nav class="mb-5 flex items-center gap-1.5 text-[12px] sm:text-[13px] text-white/70 flex-wrap" aria-label="Breadcrumb">
            <a href="<?php echo SITE_URL; ?>/" class="hover:text-[#F4C300] transition-colors">Home</a>
            <span class="text-white/40">&rsaquo;</span>
            <a href="<?php echo SITE_URL; ?>/case-studies" class="hover:text-[#F4C300] transition-colors">Case Studies</a>
            <span class="text-white/40">&rsaquo;</span>
            <span class="text-white/95 font-medium line-clamp-1 max-w-[260px] sm:max-w-md"><?php echo htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8'); ?></span>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
            <!-- Left Story Opening (7/12) -->
            <div class="lg:col-span-7">
                <?php if ($industryRaw !== '' || $applicationRaw !== ''): ?>
                    <div class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.15em] text-[#F4C300] mb-3">
                        <span class="inline-block w-5 h-[2px] bg-[#F4C300]"></span>
                        <span><?php echo htmlspecialchars(implode(' · ', array_filter([$industryRaw, $applicationRaw])), ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                <?php endif; ?>

                <h1 class="text-[28px] sm:text-[36px] lg:text-[42px] font-bold leading-[1.14] tracking-[-0.015em] text-white">
                    <?php echo htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8'); ?>
                </h1>

                <?php if ($introSummary !== ''): ?>
                    <p class="mt-3.5 text-[15px] sm:text-[16px] leading-[1.6] text-white/85 max-w-2xl font-normal">
                        <?php echo htmlspecialchars($introSummary, ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                <?php endif; ?>

                <!-- Bottom 3–4 Clean Key Metadata Pillars -->
                <?php if (!empty($heroSpecs)): ?>
                    <dl class="mt-7 pt-5 border-t border-white/15 grid <?php echo $heroSpecsGridClass; ?> gap-x-5 gap-y-3">
                        <?php foreach ($heroSpecs as $idx => $spec): ?>
                            <div class="<?php echo $idx > 0 ? 'sm:border-l sm:border-white/15 sm:pl-5' : ''; ?>">
                                <dt class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#F4C300]">
                                    <?php echo htmlspecialchars($spec['label'], ENT_QUOTES, 'UTF-8'); ?>
                                </dt>
                                <dd class="mt-0.5 text-[13px] sm:text-sm font-bold text-white leading-snug">
                                    <?php echo htmlspecialchars($spec['value'], ENT_QUOTES, 'UTF-8'); ?>
                                </dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                <?php endif; ?>
            </div>

            <!-- Right Framed Studio/Field Visual (5/12) -->
            <div class="lg:col-span-5">
                <div class="bg-white rounded-[4px] p-2.5 sm:p-3 shadow-xl">
                    <div class="aspect-[16/11] w-full overflow-hidden bg-[#F7F8F7] rounded-[2px] flex items-center justify-center">
                        <img
                            src="<?php echo htmlspecialchars($heroImageUrl, ENT_QUOTES, 'UTF-8'); ?>"
                            alt="<?php echo htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8'); ?>"
                            class="w-full h-full object-contain" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. THREE-COLUMN STORY: THE CHALLENGE -> THE MOSIL SOLUTION -> PERFORMANCE MULTIPLIED -->
<section class="bg-[#F6F7F5] py-10 sm:py-12 lg:py-14 border-b border-[#E4E7E4]">
    <div class="w-full max-w-[1220px] mx-auto px-5 sm:px-8 lg:px-10">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-stretch">
            <!-- COLUMN 1: THE CHALLENGE -->
            <article class="bg-white border border-[#E2E5E2] border-t-[3px] border-t-[#1A3B1B] rounded-[4px] p-6 sm:p-7 flex flex-col justify-between">
                <div>
                    <div class="pb-4 mb-5 border-b border-[#EAECEA]">
                        <span class="block text-[10px] font-bold uppercase tracking-[0.16em] text-[#757575] mb-1">01 · Operational Problem</span>
                        <h2 class="text-base sm:text-[17px] font-bold uppercase tracking-wide text-[#1A3B1B]">The Challenge</h2>
                        <p class="text-xs text-[#666666] mt-0.5">What was going wrong.</p>
                    </div>

                    <?php if (!empty($challengePoints)): ?>
                        <ul class="space-y-3 text-sm leading-relaxed text-[#3B3B3B]">
                            <?php foreach ($challengePoints as $point): ?>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-2 h-1.5 w-1.5 shrink-0 bg-[#1A3B1B]"></span>
                                    <span><?php echo csFormatBullet($point); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php elseif ($introPlain !== ''): ?>
                        <p class="text-sm leading-relaxed text-[#3B3B3B]"><?php echo htmlspecialchars($introPlain, ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endif; ?>
                </div>

                <?php if (!empty($expectationPoints)): ?>
                    <div class="mt-6 pt-4 border-t border-[#EAECEA]">
                        <div class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#1A3B1B] mb-2">Customer Expectation</div>
                        <ul class="space-y-1.5 text-xs leading-relaxed text-[#575757]">
                            <?php foreach (array_slice($expectationPoints, 0, 3) as $expPoint): ?>
                                <li class="flex items-start gap-2">
                                    <span class="mt-1.5 h-1.5 w-1.5 shrink-0 bg-[#F4C300]"></span>
                                    <span><?php echo csFormatBullet($expPoint); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </article>

            <!-- COLUMN 2: THE MOSIL SOLUTION (Primary Gold Top Accent) -->
            <article class="bg-white border border-[#E2E5E2] border-t-[3px] border-t-[#F4C300] rounded-[4px] p-6 sm:p-7 flex flex-col justify-between">
                <div>
                    <div class="pb-4 mb-5 border-b border-[#EAECEA]">
                        <span class="block text-[10px] font-bold uppercase tracking-[0.16em] text-[#757575] mb-1">02 · Engineered Response</span>
                        <h2 class="text-base sm:text-[17px] font-bold uppercase tracking-wide text-[#1A3B1B]">The MOSIL Solution</h2>
                        <p class="text-xs text-[#666666] mt-0.5">What MOSIL recommended.</p>
                    </div>

                    <?php if ($isShortProductSolution): ?>
                        <div class="bg-[#FEF9E6] border-l-[3px] border-[#F4C300] p-4 mb-5">
                            <span class="block text-[10px] font-bold uppercase tracking-[0.14em] text-[#666666]">Recommended Formulation</span>
                            <div class="mt-1 text-xl font-bold text-[#1A3B1B]"><?php echo htmlspecialchars($solutionPlain, ENT_QUOTES, 'UTF-8'); ?></div>
                            <a href="<?php echo SITE_URL; ?>/product-finder?search=<?php echo urlencode($productSearchQuery); ?>"
                               class="mt-2 inline-flex items-center gap-1 text-xs font-bold text-[#1A3B1B] border-b border-[#1A3B1B]/40 hover:border-[#1A3B1B] transition-colors cs-no-print">
                                <span>View Product Details</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    <?php elseif (!empty($solutionPoints)): ?>
                        <ul class="space-y-3 text-sm leading-relaxed text-[#3B3B3B]">
                            <?php foreach ($solutionPoints as $point): ?>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-2 h-1.5 w-1.5 shrink-0 bg-[#F4C300]"></span>
                                    <span><?php echo csFormatBullet($point); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if (!empty($recommendationPoints)): ?>
                        <div class="mt-4">
                            <div class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#1A3B1B] mb-2">Application Recommendations</div>
                            <ul class="space-y-2 text-sm leading-relaxed text-[#3B3B3B]">
                                <?php foreach ($recommendationPoints as $recPoint): ?>
                                    <li class="flex items-start gap-2.5">
                                        <span class="mt-2 h-1.5 w-1.5 shrink-0 bg-[#1A3B1B]"></span>
                                        <span><?php echo csFormatBullet($recPoint); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php elseif ($isShortProductSolution): ?>
                        <ul class="space-y-2.5 text-sm leading-relaxed text-[#3B3B3B]">
                            <?php if ($applicationRaw !== ''): ?>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-2 h-1.5 w-1.5 shrink-0 bg-[#1A3B1B]"></span>
                                    <span><strong class="font-bold text-[#1C1C1C]">Target Application:</strong> Deployed for <?php echo htmlspecialchars($applicationRaw, ENT_QUOTES, 'UTF-8'); ?> lubrication stability.</span>
                                </li>
                            <?php endif; ?>
                            <?php if ($equipmentRaw !== ''): ?>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-2 h-1.5 w-1.5 shrink-0 bg-[#1A3B1B]"></span>
                                    <span><strong class="font-bold text-[#1C1C1C]">Operating Asset:</strong> Transitioned <?php echo htmlspecialchars($equipmentRaw, ENT_QUOTES, 'UTF-8'); ?> to extend service intervals and component protection.</span>
                                </li>
                            <?php endif; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <div class="mt-6 pt-4 border-t border-[#EAECEA] flex items-center justify-between text-xs text-[#666666] cs-no-print">
                    <span>Need technical datasheet?</span>
                    <button
                        type="button"
                        class="open-global-contact-modal font-bold text-[#1A3B1B] border-b border-[#F4C300] hover:opacity-80 cursor-pointer"
                        data-modal-eyebrow="TECHNICAL SUPPORT"
                        data-modal-title="Ask a Lubrication Specialist"
                        data-subject="Solution Inquiry: <?php echo htmlspecialchars($solutionPlain ?: $titleRaw, ENT_QUOTES, 'UTF-8'); ?>">
                        Ask Engineer
                    </button>
                </div>
            </article>

            <!-- COLUMN 3: PERFORMANCE MULTIPLIED -->
            <article class="bg-white border border-[#E2E5E2] border-t-[3px] border-t-[#1A3B1B] rounded-[4px] p-6 sm:p-7 flex flex-col justify-between">
                <div>
                    <div class="pb-4 mb-5 border-b border-[#EAECEA]">
                        <span class="block text-[10px] font-bold uppercase tracking-[0.16em] text-[#757575] mb-1">03 · Measured Impact</span>
                        <h2 class="text-base sm:text-[17px] font-bold uppercase tracking-wide text-[#1A3B1B]">Performance Multiplied</h2>
                        <p class="text-xs text-[#666666] mt-0.5">What changed.</p>
                    </div>

                    <?php if (!empty($resultPoints)): ?>
                        <ul class="space-y-3 text-sm leading-relaxed text-[#3B3B3B]">
                            <?php foreach ($resultPoints as $point): ?>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1 flex h-4 w-4 shrink-0 items-center justify-center rounded-[2px] bg-[#1A3B1B] text-[#F4C300]">
                                        <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </span>
                                    <span><?php echo csFormatBullet($point); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php elseif (!empty($benefitPoints)): ?>
                        <ul class="space-y-3 text-sm leading-relaxed text-[#3B3B3B]">
                            <?php foreach ($benefitPoints as $point): ?>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1 flex h-4 w-4 shrink-0 items-center justify-center rounded-[2px] bg-[#1A3B1B] text-[#F4C300]">
                                        <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </span>
                                    <span><?php echo csFormatBullet($point); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <?php if (!empty($benefitPoints)): ?>
                    <div class="mt-6 pt-4 border-t border-[#EAECEA] flex items-center justify-between text-xs text-[#666666]">
                        <span>Verified Benefits</span>
                        <a href="#project-overview" class="font-bold text-[#1A3B1B] border-b border-[#F4C300] hover:opacity-80">
                            <?php echo count($benefitPoints); ?> Value Gains &darr;
                        </a>
                    </div>
                <?php endif; ?>
            </article>
        </div>
    </div>
</section>

<!-- 3. KEY RESULTS DARK GREEN IMPACT STRIP -->
<?php if (!empty($keyMetrics)): ?>
    <section id="key-results" class="bg-[#142E15] text-white py-11 sm:py-14">
        <div class="w-full max-w-[1220px] mx-auto px-5 sm:px-8 lg:px-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <!-- Left Title Column (4/12) -->
                <div class="lg:col-span-4">
                    <span class="block text-[11px] font-bold uppercase tracking-[0.18em] text-[#F4C300] mb-1.5">Key Results.</span>
                    <h2 class="text-2xl sm:text-[28px] font-bold leading-[1.2] text-white">
                        Measurable impact on performance and reliability.
                    </h2>
                    <?php if ($equipmentRaw !== ''): ?>
                        <p class="mt-2 text-xs text-white/65">
                            Field performance recorded on <?php echo htmlspecialchars($equipmentRaw, ENT_QUOTES, 'UTF-8'); ?>.
                        </p>
                    <?php endif; ?>
                </div>

                <!-- Right Hairline-Divided Dynamic Metrics (8/12) -->
                <div class="lg:col-span-8 grid <?php echo $metricGridClass; ?> border-y lg:border-y-0 lg:border-l border-white/15 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
                    <?php foreach ($keyMetrics as $idx => $metric): ?>
                        <div class="py-4 sm:py-2 sm:px-5 lg:px-6">
                            <?php if ($metric['mode'] === 'numeric'): ?>
                                <div class="text-3xl sm:text-[36px] font-bold leading-none text-[#F4C300]">
                                    <?php echo htmlspecialchars($metric['value'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                                <p class="mt-2 text-xs sm:text-[13px] leading-snug text-white/85">
                                    <?php echo htmlspecialchars($metric['label'], ENT_QUOTES, 'UTF-8'); ?>
                                </p>
                            <?php elseif ($metric['mode'] === 'paired'): ?>
                                <div class="text-sm sm:text-[15px] font-bold leading-snug text-[#F4C300]">
                                    <?php echo htmlspecialchars($metric['value'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                                <p class="mt-1.5 text-xs sm:text-[13px] leading-snug text-white/85">
                                    <?php echo htmlspecialchars($metric['label'], ENT_QUOTES, 'UTF-8'); ?>
                                </p>
                            <?php else: ?>
                                <span class="block text-[10px] font-bold uppercase tracking-[0.14em] text-[#F4C300] mb-1">
                                    <?php echo htmlspecialchars(sprintf('%02d · %s', $idx + 1, $metric['eyebrow']), ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                                <p class="text-[13px] sm:text-sm font-bold leading-snug text-white">
                                    <?php echo htmlspecialchars($metric['label'], ENT_QUOTES, 'UTF-8'); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- 4. BOTTOM BAND: OVERVIEW & BENEFITS + FIELD SUMMARY QUOTE + 3 ACTION CONTROLS -->
<section id="project-overview" class="bg-[#F6F7F5] py-10 sm:py-14 border-b border-[#E4E7E4]">
    <div class="w-full max-w-[1220px] mx-auto px-5 sm:px-8 lg:px-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            <!-- Column 1: Project Overview & Key Benefits (5/12) -->
            <div class="lg:col-span-5 bg-white border border-[#E2E5E2] rounded-[4px] p-6 sm:p-7 flex flex-col justify-between">
                <div>
                    <span class="block text-[10px] font-bold uppercase tracking-[0.16em] text-[#757575] mb-1">Technical Summary</span>
                    <h2 class="text-lg font-bold text-[#1A3B1B] pb-3 mb-4 border-b border-[#EAECEA]">
                        Application Overview &amp; Benefits
                    </h2>

                    <?php if (!empty($caseStudy['introduction'])): ?>
                        <div class="cs-prose text-sm mb-5">
                            <?php echo clean_content($caseStudy['introduction']); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($benefitPoints)): ?>
                        <div class="pt-4 border-t border-[#EAECEA]">
                            <div class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#1A3B1B] mb-2.5">Key Benefits Realized</div>
                            <ul class="space-y-2 text-xs sm:text-[13px] leading-relaxed text-[#3B3B3B]">
                                <?php foreach ($benefitPoints as $benefit): ?>
                                    <li class="flex items-start gap-2">
                                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 bg-[#F4C300]"></span>
                                        <span><?php echo csFormatBullet($benefit); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Column 2: Dynamic Field Takeaway Quote (4/12) -->
            <div class="lg:col-span-4 bg-white border border-[#E2E5E2] rounded-[4px] p-6 sm:p-7 flex flex-col justify-between">
                <div>
                    <svg class="w-7 h-7 text-[#F4C300] mb-3" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M9.983 3v7.391c0 5.704-3.731 9.57-8.983 10.609l-.995-2.151c2.432-.917 3.995-3.638 3.995-5.849h-4v-10h9.983zm14.017 0v7.391c0 5.704-3.748 9.571-9 10.609l-.996-2.151c2.433-.917 3.996-3.638 3.996-5.849h-3.983v-10h9.983z" />
                    </svg>
                    <p class="text-[15px] sm:text-base font-medium leading-[1.65] text-[#1C1C1C]">
                        <?php echo htmlspecialchars($quoteText ?: $introSummary, ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                </div>

                <div class="mt-6 pt-4 border-t border-[#EAECEA]">
                    <div class="text-sm font-bold text-[#1A3B1B]">MOSIL Field Engineering</div>
                    <?php if ($industryRaw !== '' || $equipmentRaw !== ''): ?>
                        <div class="text-xs text-[#666666] mt-0.5">
                            <?php echo htmlspecialchars(implode(' · ', array_filter([$industryRaw, $equipmentRaw])), ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Column 3: 3 Primary Action Controls matching Reference Layout (3/12) -->
            <div class="lg:col-span-3 flex flex-col justify-center gap-3 cs-no-print">
                <button
                    type="button"
                    class="open-global-contact-modal w-full bg-[#F4C300] hover:bg-[#F9DC6B] text-[#1A3B1B] font-bold text-sm rounded-[4px] px-5 py-4 flex items-center justify-between gap-3 text-left transition-colors cursor-pointer"
                    data-modal-eyebrow="GET THIS RESULT"
                    data-modal-title="Book a Performance Audit"
                    data-subject="Case Study Audit Request: <?php echo htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8'); ?>">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span class="leading-snug">Get this result:<br>book a performance audit</span>
                    </span>
                    <span class="text-base shrink-0">&rarr;</span>
                </button>

                <a
                    href="<?php echo htmlspecialchars($whatsAppUrl, ENT_QUOTES, 'UTF-8'); ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="w-full bg-white hover:bg-[#EAECEA]/50 border border-[#C8CFC8] text-[#1A3B1B] font-bold text-sm rounded-[4px] px-5 py-3.5 flex items-center justify-center gap-2.5 transition-colors">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                    </svg>
                    <span>Share on WhatsApp</span>
                </a>

                <?php if ($caseStudyFileExists): ?>
                    <a
                        href="<?php echo htmlspecialchars($caseStudyFileUrl, ENT_QUOTES, 'UTF-8'); ?>"
                        download
                        target="_blank"
                        rel="noopener noreferrer"
                        class="w-full bg-white hover:bg-[#EAECEA]/50 border border-[#C8CFC8] text-[#1A3B1B] font-bold text-sm rounded-[4px] px-5 py-3.5 flex items-center justify-center gap-2.5 transition-colors">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span>Download PDF</span>
                    </a>
                <?php else: ?>
                    <button
                        type="button"
                        onclick="window.print()"
                        class="w-full bg-white hover:bg-[#EAECEA]/50 border border-[#C8CFC8] text-[#1A3B1B] font-bold text-sm rounded-[4px] px-5 py-3.5 flex items-center justify-center gap-2.5 transition-colors cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        <span>Print / Save PDF</span>
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- 5. EXPLORE RELEVANT CASE STUDIES -->
<?php if (!empty($suggestedCaseStudies)): ?>
    <section class="w-full bg-white py-14 sm:py-16 lg:py-20 cs-no-print">
        <div class="w-full max-w-[1220px] mx-auto px-5 sm:px-8 lg:px-10">
            <div class="py-3.5">
                <span class="block text-[#666666] text-[10px] md:text-[12px] uppercase tracking-[0.04em] mb-1">
                    Proven Across Industries
                </span>
                <div class="border-b-2 border-[#F4C300] pb-2 flex items-end justify-between gap-4">
                    <h2 class="text-[#1A3B1B] font-normal text-2xl md:text-[36px] leading-[120%] tracking-normal capitalize">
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

            <div class="swiper caseStudyDetailSwiper overflow-hidden mt-6 md:mt-8 pb-6">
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

                <!-- Mobile Controls -->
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
            spaceBetween: 24,
            watchOverflow: true,
            navigation: {
                nextEl: '.case-detail-next',
                prevEl: '.case-detail-prev',
            },
            breakpoints: {
                640: {
                    slidesPerView: 2,
                    spaceBetween: 28,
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
