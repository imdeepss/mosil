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

if (!function_exists('csFormatBulletDark')) {
    /**
     * Variant of csFormatBullet for dark green backgrounds.
     */
    function csFormatBulletDark($point)
    {
        $point = csPlain($point);
        if (strpos($point, ';') !== false) {
            $parts = explode(';', $point, 2);
            $lead = trim($parts[0]);
            $body = trim($parts[1] ?? '');
            if ($lead !== '' && $body !== '' && mb_strlen($lead) <= 65) {
                return '<strong class="font-bold text-[#F4C300]">' . htmlspecialchars($lead, ENT_QUOTES, 'UTF-8') . ':</strong> '
                    . '<span class="text-white/90">' . htmlspecialchars($body, ENT_QUOTES, 'UTF-8') . '</span>';
            }
            if ($lead !== '' && $body === '') {
                return htmlspecialchars($lead, ENT_QUOTES, 'UTF-8');
            }
        }
        return '<span class="text-white/90">' . htmlspecialchars($point, ENT_QUOTES, 'UTF-8') . '</span>';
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
    $heroSpecs[] = ['label' => 'Industry', 'value' => $industryRaw];
}
if ($equipmentRaw !== '') {
    $heroSpecs[] = ['label' => 'Equipment', 'value' => $equipmentRaw];
}
if ($applicationRaw !== '') {
    $heroSpecs[] = ['label' => 'Application', 'value' => $applicationRaw];
}
if ($solutionPlain !== '' && mb_strlen($solutionPlain) <= 45) {
    $heroSpecs[] = ['label' => 'MOSIL Grade', 'value' => $solutionPlain];
} elseif ($createdFormatted !== '') {
    $heroSpecs[] = ['label' => 'Published', 'value' => $createdFormatted];
}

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
        margin-bottom: 1.15rem;
        line-height: 1.8;
        color: #2E2E2E;
    }
    .cs-prose p:last-child {
        margin-bottom: 0;
    }
    .cs-prose ul, .cs-prose ol {
        margin: 0.85rem 0 1.25rem 1.35rem;
        color: #2E2E2E;
    }
    .cs-prose ul {
        list-style-type: disc;
    }
    .cs-prose ol {
        list-style-type: decimal;
    }
    .cs-prose li {
        margin-bottom: 0.5rem;
        line-height: 1.7;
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

<!-- Navbar Clearance Spacer matching blog-detail.php & case-studies.php -->
<section class="h-[100px] sticky top-0 z-10 bg-white cs-no-print"></section>

<!-- 1. LIGHT EDITORIAL HEADER & ASYMMETRIC SPEC MATRIX -->
<section class="bg-white pt-6 pb-12 sm:pt-8 sm:pb-14">
    <div class="w-full max-w-[1200px] mx-auto px-5 sm:px-8 lg:px-10">
        <!-- Breadcrumbs matching site style -->
        <nav class="flex items-center gap-1.5 text-[13px] md:text-[15px] leading-[150%] flex-wrap mb-8 sm:mb-10" aria-label="Breadcrumb">
            <a href="<?php echo SITE_URL; ?>/" class="text-[#A3A3A3] hover:text-[#1A3B1B] font-light transition-colors">Home</a>
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 20 20" fill="none">
                <path d="M7.5 4.16683L13.3333 10.0002L7.5 15.8335" stroke="#A3A3A3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <a href="<?php echo SITE_URL; ?>/newsroom" class="text-[#A3A3A3] hover:text-[#1A3B1B] font-light transition-colors">Newsroom</a>
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 20 20" fill="none">
                <path d="M7.5 4.16683L13.3333 10.0002L7.5 15.8335" stroke="#A3A3A3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <a href="<?php echo SITE_URL; ?>/case-studies" class="text-[#A3A3A3] hover:text-[#1A3B1B] font-light transition-colors">Case Studies</a>
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 20 20" fill="none">
                <path d="M7.5 4.16683L13.3333 10.0002L7.5 15.8335" stroke="#A3A3A3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span class="text-[#1A3B1B] font-bold line-clamp-1 max-w-[260px] sm:max-w-md"><?php echo htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8'); ?></span>
        </nav>

        <!-- Eyebrow & Commanding Magazine Headline -->
        <div class="flex flex-wrap items-center gap-3 text-[11px] sm:text-xs font-bold uppercase tracking-[0.16em] text-[#1A3B1B] mb-4">
            <span class="inline-block w-8 h-[3px] bg-[#F4C300]"></span>
            <span><?php echo htmlspecialchars($industryRaw !== '' ? $industryRaw : 'Field Case Study', ENT_QUOTES, 'UTF-8'); ?></span>
            <?php if ($applicationRaw !== ''): ?>
                <span class="text-[#A3A3A3] font-normal">/</span>
                <span class="text-[#666666]"><?php echo htmlspecialchars($applicationRaw, ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>
            <span class="text-[#A3A3A3] font-normal">·</span>
            <span class="text-[#757575] font-normal normal-case tracking-normal"><?php echo $readMinutes; ?> min read</span>
        </div>

        <h1 class="text-[32px] sm:text-[42px] lg:text-[52px] font-bold leading-[1.09] tracking-[-0.025em] text-[#1A3B1B] max-w-4xl">
            <?php echo htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8'); ?>
        </h1>

        <!-- Lead Summary + Spec Ledger Grid -->
        <div class="mt-8 sm:mt-10 pt-8 border-t border-[#EAECEA] grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
            <div class="lg:col-span-7">
                <?php if ($introSummary !== ''): ?>
                    <p class="text-[16px] sm:text-[19px] leading-[1.65] text-[#4B4D4B] font-normal max-w-2xl">
                        <?php echo htmlspecialchars($introSummary, ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                <?php endif; ?>

                <div class="mt-7 flex flex-wrap items-center gap-4 cs-no-print">
                    <button
                        type="button"
                        class="open-global-contact-modal inline-flex items-center gap-2.5 rounded-full bg-[#1A3B1B] px-7 py-3.5 text-sm font-bold text-white hover:bg-[#30442C] transition-colors cursor-pointer"
                        data-modal-eyebrow="APPLICATION CONSULTATION"
                        data-modal-title="Connect with a Lubrication Expert"
                        data-subject="Case Study Consultation: <?php echo htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8'); ?>">
                        <span>Connect with a Lubrication Expert</span>
                        <svg class="w-4 h-4 text-[#F4C300]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                        </svg>
                    </button>

                    <?php if ($caseStudyFileExists): ?>
                        <a
                            href="<?php echo htmlspecialchars($caseStudyFileUrl, ENT_QUOTES, 'UTF-8'); ?>"
                            download
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-2 rounded-full border border-[#1A3B1B]/25 px-6 py-3.5 text-sm font-bold text-[#1A3B1B] hover:border-[#1A3B1B] hover:bg-[#F7F8F6] transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            <span>Download PDF</span>
                        </a>
                    <?php else: ?>
                        <button
                            type="button"
                            onclick="window.print()"
                            class="inline-flex items-center gap-2 rounded-full border border-[#1A3B1B]/25 px-6 py-3.5 text-sm font-bold text-[#1A3B1B] hover:border-[#1A3B1B] hover:bg-[#F7F8F6] transition-colors cursor-pointer">
                            <span>Print / Save PDF</span>
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 2x2 Architectural Spec Matrix -->
            <?php if (!empty($heroSpecs)): ?>
                <div class="lg:col-span-5 bg-[#F7F8F6] border-t-[3px] border-t-[#1A3B1B] p-6 sm:p-7 rounded-b-[4px]">
                    <dl class="grid grid-cols-2 gap-x-6 gap-y-5">
                        <?php foreach ($heroSpecs as $spec): ?>
                            <div>
                                <dt class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#757575]">
                                    <?php echo htmlspecialchars($spec['label'], ENT_QUOTES, 'UTF-8'); ?>
                                </dt>
                                <dd class="mt-1 text-sm font-bold text-[#1A3B1B] leading-snug break-words">
                                    <?php echo htmlspecialchars($spec['value'], ENT_QUOTES, 'UTF-8'); ?>
                                </dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- 2. UNIFIED VISUAL STAGE + PRODUCT SOLUTION ANCHOR -->
<section class="bg-[#F7F8F6] py-10 sm:py-12 border-y border-[#E6E8E5]">
    <div class="w-full max-w-[1200px] mx-auto px-5 sm:px-8 lg:px-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 bg-white border border-[#E2E5E2] rounded-[4px] overflow-hidden">
            <!-- Studio Stage for Equipment Photography / Cutouts (never clipped or darkened) -->
            <div class="lg:col-span-7 bg-white flex items-center justify-center p-6 sm:p-10 min-h-[260px] sm:min-h-[360px]">
                <img
                    src="<?php echo htmlspecialchars($heroImageUrl, ENT_QUOTES, 'UTF-8'); ?>"
                    alt="<?php echo htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8'); ?>"
                    class="w-full max-h-[340px] object-contain" />
            </div>

            <!-- Deep Forest Green MOSIL Solution Anchor Panel -->
            <div class="lg:col-span-5 bg-[#1A3B1B] text-white p-8 sm:p-10 flex flex-col justify-between gap-8">
                <div>
                    <span class="block text-[10px] font-bold uppercase tracking-[0.18em] text-[#F4C300] mb-3">
                        Engineered MOSIL Solution
                    </span>

                    <?php if ($isShortProductSolution): ?>
                        <div class="text-2xl sm:text-3xl font-bold tracking-tight text-white">
                            <?php echo htmlspecialchars($solutionPlain, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        <p class="mt-3 text-sm leading-relaxed text-white/80">
                            Deployed for <?php echo htmlspecialchars(implode(' · ', array_filter([$applicationRaw, $equipmentRaw])), ENT_QUOTES, 'UTF-8') ?: 'critical equipment reliability'; ?>.
                        </p>
                        <a href="<?php echo SITE_URL; ?>/product-finder?search=<?php echo urlencode($productSearchQuery); ?>"
                           class="mt-5 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.12em] text-[#F4C300] border-b border-[#F4C300]/50 pb-1 hover:border-[#F4C300] transition-colors cs-no-print">
                            <span>View Product Specifications</span>
                            <span>&rarr;</span>
                        </a>
                    <?php elseif ($solutionPlain !== ''): ?>
                        <p class="text-base sm:text-lg font-medium leading-relaxed text-white/95">
                            <?php echo htmlspecialchars(cleanText($solutionPlain, 190), ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                    <?php else: ?>
                        <p class="text-base font-medium leading-relaxed text-white/90">
                            Custom tribology strategy engineered to eliminate unplanned equipment downtime.
                        </p>
                    <?php endif; ?>
                </div>

                <?php if ($quoteText !== ''): ?>
                    <div class="pt-6 border-t border-white/15">
                        <span class="block text-[10px] font-bold uppercase tracking-[0.16em] text-white/55 mb-2">Primary Field Outcome</span>
                        <p class="text-sm sm:text-[15px] font-medium leading-relaxed text-white/95">
                            &ldquo;<?php echo htmlspecialchars($quoteText, ENT_QUOTES, 'UTF-8'); ?>&rdquo;
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- 3. EDITORIAL NARRATIVE: BACKGROUND -> CHALLENGE vs ENGINEERING RESPONSE -->
<section class="bg-white py-14 sm:py-20">
    <div class="w-full max-w-[1200px] mx-auto px-5 sm:px-8 lg:px-10 space-y-16 sm:space-y-20">
        <!-- Chapter 01: Project Background (Horizontal editorial spread: sticky title left, ~68ch reading text right) -->
        <?php if (!empty($caseStudy['introduction'])): ?>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-12 pb-14 sm:pb-16 border-b border-[#EAECEA]">
                <div class="lg:col-span-4">
                    <span class="block text-[11px] font-bold uppercase tracking-[0.16em] text-[#757575] mb-1.5">01 · Context</span>
                    <h2 class="text-2xl sm:text-[30px] font-normal text-[#1A3B1B] leading-[1.2] inline-block border-b-2 border-[#F4C300] pb-1.5">
                        Project Background
                    </h2>
                </div>
                <div class="lg:col-span-8 max-w-[68ch] cs-prose text-[16px] sm:text-[17px]">
                    <?php echo clean_content($caseStudy['introduction']); ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Chapters 02 & 03: Two-Column Comparative Analysis (Operating Challenge vs MOSIL Response) -->
        <?php if (!empty($challengePoints) || !empty($expectationPoints) || $solutionPlain !== '' || !empty($recommendationPoints)): ?>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-16">
                <!-- Left Column: The Operating Challenge -->
                <div>
                    <span class="block text-[11px] font-bold uppercase tracking-[0.16em] text-[#757575] mb-1.5">02 · Failure Analysis</span>
                    <div class="border-b-2 border-[#F4C300] pb-2 mb-6">
                        <h2 class="text-2xl sm:text-[30px] font-normal text-[#1A3B1B] leading-[1.2]">The Operating Challenge</h2>
                    </div>

                    <?php if (!empty($challengePoints)): ?>
                        <ul class="divide-y divide-[#EFEFED]">
                            <?php foreach ($challengePoints as $idx => $point): ?>
                                <li class="py-4 first:pt-0 last:pb-0 flex items-start gap-4 text-[15px] sm:text-base leading-[1.7] text-[#2E2E2E]">
                                    <span class="mt-0.5 text-xs font-bold text-[#A3A3A3] shrink-0 w-5">
                                        <?php echo sprintf('%02d', $idx + 1); ?>
                                    </span>
                                    <span><?php echo csFormatBullet($point); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if (!empty($expectationPoints)): ?>
                        <div class="mt-8 bg-[#F7F8F6] border-l-[3px] border-[#1A3B1B] p-6">
                            <div class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#1A3B1B] mb-3">Customer Performance Expectations</div>
                            <ul class="space-y-2.5 text-sm sm:text-[15px] leading-[1.65] text-[#4B4D4B]">
                                <?php foreach ($expectationPoints as $expPoint): ?>
                                    <li class="flex items-start gap-2.5">
                                        <span class="mt-2 h-1.5 w-1.5 shrink-0 bg-[#F4C300]"></span>
                                        <span><?php echo csFormatBullet($expPoint); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Right Column: MOSIL Lubrication Strategy -->
                <div>
                    <span class="block text-[11px] font-bold uppercase tracking-[0.16em] text-[#757575] mb-1.5">03 · Engineering Strategy</span>
                    <div class="border-b-2 border-[#F4C300] pb-2 mb-6">
                        <h2 class="text-2xl sm:text-[30px] font-normal text-[#1A3B1B] leading-[1.2]">The MOSIL Solution</h2>
                    </div>

                    <?php if ($isShortProductSolution): ?>
                        <div class="bg-[#FEF9E6] border-l-[3px] border-[#F4C300] p-6 mb-6">
                            <div class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#666666] mb-1">Recommended Formulation</div>
                            <div class="text-xl font-bold text-[#1A3B1B]"><?php echo htmlspecialchars($solutionPlain, ENT_QUOTES, 'UTF-8'); ?></div>
                            <p class="mt-2 text-sm sm:text-[15px] leading-[1.7] text-[#2E2E2E]">
                                Formulated and deployed for
                                <?php echo $equipmentRaw !== '' ? '<strong class="font-bold text-[#1C1C1C]">' . htmlspecialchars($equipmentRaw, ENT_QUOTES, 'UTF-8') . '</strong>' : 'this application'; ?><?php echo $applicationRaw !== '' ? ' (' . htmlspecialchars($applicationRaw, ENT_QUOTES, 'UTF-8') . ')' : ''; ?>, resolving the thermal, load, or retention failure identified during inspection.
                            </p>
                        </div>
                    <?php elseif (!empty($solutionPoints)): ?>
                        <ul class="divide-y divide-[#EFEFED]">
                            <?php foreach ($solutionPoints as $idx => $point): ?>
                                <li class="py-4 first:pt-0 last:pb-0 flex items-start gap-4 text-[15px] sm:text-base leading-[1.7] text-[#2E2E2E]">
                                    <span class="mt-0.5 text-xs font-bold text-[#1A3B1B] shrink-0 w-5">
                                        <?php echo sprintf('%02d', $idx + 1); ?>
                                    </span>
                                    <span><?php echo csFormatBullet($point); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if (!empty($recommendationPoints)): ?>
                        <div class="mt-6 bg-[#F7F8F6] border-l-[3px] border-[#F4C300] p-6">
                            <div class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#1A3B1B] mb-3">Application Recommendations</div>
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
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- 4. VERIFIED FIELD OUTCOMES (AUTHORITATIVE DARK MOSIL FOREST BAND) -->
<?php if (!empty($keyMetrics) || !empty($resultPoints) || !empty($benefitPoints)): ?>
    <section id="verified-outcomes" class="bg-[#1A3B1B] text-white py-16 sm:py-20 lg:py-24">
        <div class="w-full max-w-[1200px] mx-auto px-5 sm:px-8 lg:px-10">
            <div class="mb-10 sm:mb-12 flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-white/15 pb-6">
                <div>
                    <span class="block text-[11px] font-bold uppercase tracking-[0.16em] text-[#F4C300] mb-1.5">04 · Field Impact &amp; ROI</span>
                    <h2 class="text-2xl sm:text-[36px] font-normal text-white leading-[1.18]">
                        Verified Performance Results
                    </h2>
                </div>
                <?php if ($equipmentRaw !== ''): ?>
                    <span class="text-xs sm:text-sm text-white/75">
                        Evaluated on <strong class="font-bold text-white"><?php echo htmlspecialchars($equipmentRaw, ENT_QUOTES, 'UTF-8'); ?></strong>
                    </span>
                <?php endif; ?>
            </div>

            <!-- Ruled Horizontal Key Metrics Row (Architectural hairline grid, zero puffy boxes) -->
            <?php if (!empty($keyMetrics)): ?>
                <div class="grid <?php echo $metricGridClass; ?> border-y border-white/15 divide-y sm:divide-y-0 sm:divide-x divide-white/15 mb-12">
                    <?php foreach ($keyMetrics as $idx => $metric): ?>
                        <div class="py-6 sm:px-6 first:sm:pl-0 last:sm:pr-0">
                            <?php if ($metric['mode'] === 'numeric'): ?>
                                <div class="text-3xl sm:text-4xl lg:text-[42px] font-bold leading-none tracking-tight text-[#F4C300]">
                                    <?php echo htmlspecialchars($metric['value'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                                <p class="mt-3 text-sm leading-relaxed text-white/85">
                                    <?php echo htmlspecialchars($metric['label'], ENT_QUOTES, 'UTF-8'); ?>
                                </p>
                            <?php elseif ($metric['mode'] === 'paired'): ?>
                                <span class="block text-[10px] font-bold uppercase tracking-[0.14em] text-[#F4C300] mb-2">
                                    <?php echo htmlspecialchars(sprintf('%02d · %s', $idx + 1, $metric['eyebrow']), ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                                <h3 class="text-lg font-bold text-white leading-snug mb-1.5">
                                    <?php echo htmlspecialchars($metric['value'], ENT_QUOTES, 'UTF-8'); ?>
                                </h3>
                                <p class="text-sm leading-relaxed text-white/80">
                                    <?php echo htmlspecialchars($metric['label'], ENT_QUOTES, 'UTF-8'); ?>
                                </p>
                            <?php else: ?>
                                <span class="block text-[10px] font-bold uppercase tracking-[0.14em] text-[#F4C300] mb-2">
                                    <?php echo htmlspecialchars(sprintf('%02d · %s', $idx + 1, $metric['eyebrow']), ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                                <p class="text-[15px] font-bold leading-relaxed text-white">
                                    <?php echo htmlspecialchars($metric['label'], ENT_QUOTES, 'UTF-8'); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Measured Results vs Operational Benefits -->
            <?php if (!empty($resultPoints) || !empty($benefitPoints)): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8">
                    <?php if (!empty($resultPoints)): ?>
                        <div class="bg-white/[0.06] border border-white/12 rounded-[4px] p-7 sm:p-9">
                            <h3 class="text-lg font-bold text-white border-b border-white/15 pb-3.5 mb-6">
                                Measured Performance Outcomes
                            </h3>
                            <ul class="space-y-4 text-sm sm:text-[15px] leading-[1.68]">
                                <?php foreach ($resultPoints as $point): ?>
                                    <li class="flex items-start gap-3">
                                        <span class="mt-1 flex h-4 w-4 shrink-0 items-center justify-center rounded-[2px] bg-[#F4C300] text-[#1A3B1B]">
                                            <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </span>
                                        <span><?php echo csFormatBulletDark($point); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($benefitPoints)): ?>
                        <div class="bg-white/[0.06] border border-white/12 rounded-[4px] p-7 sm:p-9">
                            <h3 class="text-lg font-bold text-white border-b border-white/15 pb-3.5 mb-6">
                                Key Value &amp; Long-Term Benefits
                            </h3>
                            <ul class="space-y-4 text-sm sm:text-[15px] leading-[1.68]">
                                <?php foreach ($benefitPoints as $benefit): ?>
                                    <li class="flex items-start gap-3">
                                        <span class="mt-[10px] w-2.5 h-[2px] shrink-0 bg-[#F4C300]"></span>
                                        <span><?php echo csFormatBulletDark($benefit); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<!-- 5. WARM MOSIL CONVERSION & SHARE BAND (#FEF9E6) -->
<section class="bg-[#FEF9E6] border-b border-[#F4C300]/30 py-10 sm:py-12 cs-no-print">
    <div class="w-full max-w-[1200px] mx-auto px-5 sm:px-8 lg:px-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="max-w-xl">
            <span class="block text-[10px] font-bold uppercase tracking-[0.16em] text-[#666666] mb-1.5">Engineering Consultation</span>
            <h2 class="text-xl sm:text-2xl font-bold text-[#1A3B1B] leading-snug">
                Looking to replicate these results<?php echo $equipmentRaw !== '' ? ' on your ' . htmlspecialchars(strtolower($equipmentRaw), ENT_QUOTES, 'UTF-8') : ''; ?>?
            </h2>
            <p class="mt-1.5 text-sm text-[#575757]">
                Connect with a MOSIL lubrication specialist for technical datasheets, trial quantities, or a plant performance audit.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3.5 shrink-0">
            <button
                type="button"
                class="open-global-contact-modal inline-flex items-center gap-2 rounded-full bg-[#1A3B1B] px-7 py-3.5 text-sm font-bold text-white hover:bg-[#30442C] transition-colors cursor-pointer"
                data-modal-eyebrow="GET THIS RESULT"
                data-modal-title="Book a Performance Audit"
                data-subject="Case Study Audit Request: <?php echo htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8'); ?>">
                <span>Get This Result: Book Audit</span>
                <span class="text-[#F4C300]">&rarr;</span>
            </button>

            <a
                href="<?php echo htmlspecialchars($whatsAppUrl, ENT_QUOTES, 'UTF-8'); ?>"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-2 rounded-full border border-[#1A3B1B]/25 bg-white px-5 py-3.5 text-sm font-bold text-[#1A3B1B] hover:border-[#1A3B1B] transition-colors">
                <span>Share on WhatsApp</span>
            </a>

            <?php if ($caseStudyFileExists): ?>
                <a
                    href="<?php echo htmlspecialchars($caseStudyFileUrl, ENT_QUOTES, 'UTF-8'); ?>"
                    download
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-2 rounded-full border border-[#1A3B1B]/25 bg-white px-5 py-3.5 text-sm font-bold text-[#1A3B1B] hover:border-[#1A3B1B] transition-colors">
                    <span>Download PDF</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- 6. EXPLORE RELEVANT CASE STUDIES -->
<?php if (!empty($suggestedCaseStudies)): ?>
    <section class="w-full bg-white py-16 sm:py-20 cs-no-print">
        <div class="w-full max-w-[1200px] mx-auto px-5 sm:px-8 lg:px-10">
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
