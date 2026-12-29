<?php
// Get slug from URL
$slug = isset($_GET['slug']) ? $_GET['slug'] : '';
$slug = htmlspecialchars($slug, ENT_QUOTES, 'UTF-8');

// Fetch the case study details
$caseStudy = getCaseStudyBySlug($slug);

// If case study not found, redirect to case study listing
if (!$caseStudy) {
    echo '<script>window.location.href = "' . SITE_URL . '/case-studies";</script>';
    exit;
}

// Fetch suggested case studies for the bottom section (exclude current)
$suggestedData = getCaseStudiesWithPagination(1, 6);
$suggestedCaseStudies = array_values(array_filter($suggestedData['caseStudies'] ?? [], function ($item) use ($caseStudy) {
    return (int)($item['id'] ?? 0) !== (int)($caseStudy['id'] ?? 0);
}));
$suggestedCaseStudies = array_slice($suggestedCaseStudies, 0, 4);

// Set Page Title for SEO
$pageTitle = htmlspecialchars($caseStudy['title']) . ' | MOSIL Case Study';
$metaDescription = !empty($caseStudy['introduction'])
    ? cleanText($caseStudy['introduction'], 155)
    : cleanText($caseStudy['solution'] ?? $caseStudy['title'], 155);

/**
 * Extract clean bullet points from HTML or plain text fields.
 */
function csExtractPoints($rawHtml, $limit = 6)
{
    if (empty($rawHtml)) {
        return [];
    }

    $decoded = html_entity_decode($rawHtml, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $decoded = str_replace(["\xC2\xA0", "&nbsp;"], ' ', $decoded);

    $points = [];
    if (preg_match_all('/<li[^>]*>(.*?)<\/li>/is', $decoded, $matches) && !empty($matches[1])) {
        foreach ($matches[1] as $m) {
            $txt = trim(preg_replace('/\s+/', ' ', strip_tags($m)));
            if ($txt !== '') {
                $points[] = $txt;
            }
        }
    }

    if (empty($points)) {
        $text = str_ireplace(['</p>', '<br>', '<br/>', '<br />', '</div>'], "\n", $decoded);
        $text = strip_tags($text);
        $lines = preg_split('/\r?\n+/', $text);
        foreach ($lines as $line) {
            $line = trim(preg_replace('/\s+/', ' ', $line), " \t\n\r\0\x0B•-");
            if ($line !== '') {
                $points[] = $line;
            }
        }
        // If still a single long paragraph, split into sentences
        if (count($points) === 1 && mb_strlen($points[0]) > 140) {
            $sentences = preg_split('/(?<=[.!?])\s+(?=[A-Z0-9])/', $points[0]);
            $cleanSentences = array_values(array_filter(array_map('trim', $sentences)));
            if (count($cleanSentences) > 1) {
                $points = $cleanSentences;
            }
        }
    }

    return array_slice($points, 0, $limit);
}

/**
 * Build up to 4 highlight cards for the Key Results banner.
 */
function csBuildKeyMetrics($resultHtml, $benefitsHtml)
{
    $combined = array_merge(csExtractPoints($resultHtml, 4), csExtractPoints($benefitsHtml, 4));
    $unique = [];
    foreach ($combined as $item) {
        $key = strtolower($item);
        if (!isset($unique[$key])) {
            $unique[$key] = $item;
        }
    }
    $items = array_slice(array_values($unique), 0, 4);

    $metrics = [];
    foreach ($items as $text) {
        $headline = '';
        $caption = $text;
        if (preg_match('/(\d+(?:\.\d+)?\s*(?:x|X|%|\+|hrs?|hours?|days?|months?|years?|lakh|lakhs|cr))/i', $text, $m)) {
            $headline = strtoupper(trim($m[1]));
            $caption = trim(preg_replace('/\s+/', ' ', str_replace($m[1], '', $text)), " -–:,.");
            if ($caption === '') {
                $caption = $text;
            }
        }
        $metrics[] = [
            'headline' => $headline,
            'caption' => $caption
        ];
    }
    return $metrics;
}

$titleRaw = trim(cleanText($caseStudy['title'] ?? ''));
$titleMain = $titleRaw;
$titleHighlight = '';
if (strpos($titleRaw, ':') !== false) {
    $parts = explode(':', $titleRaw, 2);
    $titleMain = trim($parts[0]) . ':';
    $titleHighlight = trim($parts[1]);
}

$introSummary = !empty($caseStudy['introduction'])
    ? cleanText($caseStudy['introduction'], 220)
    : cleanText($caseStudy['challenge'] ?? $caseStudy['solution'] ?? '', 220);

$challengePoints = csExtractPoints($caseStudy['challenge'] ?? '', 5);
$expectationPoints = csExtractPoints($caseStudy['expectation'] ?? '', 3);
$solutionPoints = csExtractPoints($caseStudy['solution'] ?? '', 5);
$recommendationPoints = csExtractPoints($caseStudy['recommendation'] ?? '', 3);
$resultPoints = csExtractPoints($caseStudy['result'] ?? '', 5);
$benefitPoints = csExtractPoints($caseStudy['benefits'] ?? '', 4);

$performancePoints = array_slice(array_values(array_unique(array_merge($resultPoints, $benefitPoints))), 0, 5);
$keyMetrics = csBuildKeyMetrics($caseStudy['result'] ?? '', $caseStudy['benefits'] ?? '');

$caseStudyFile = trim($caseStudy['case_study_file'] ?? '');
$caseStudyFileExists = $caseStudyFile !== '' && file_exists(__DIR__ . '/../assets/uploads/case_studies/' . basename($caseStudyFile));
$shareUrl = rtrim(SITE_URL, '/') . '/case-studies/' . urlencode($caseStudy['slug'] ?? $slug);
$whatsAppUrl = 'https://wa.me/?text=' . rawurlencode($titleRaw . ' - MOSIL Case Study: ' . $shareUrl);
$quoteText = !empty($resultPoints[0])
    ? $resultPoints[0]
    : (!empty($recommendationPoints[0]) ? $recommendationPoints[0] : $introSummary);
?>

<section class="h-[100px] sticky top-0 z-10 bg-white"></section>

<!-- Dark Industrial Hero Banner -->
<section class="relative overflow-hidden bg-[#0E2210] text-white">
    <?php if (!empty($caseStudy['image'])): ?>
        <div class="absolute inset-0 z-0">
            <img src="<?php echo SITE_URL; ?>/assets/uploads/case_studies/<?php echo htmlspecialchars($caseStudy['image']); ?>"
                alt="<?php echo htmlspecialchars($titleRaw); ?>"
                class="w-full h-full object-cover object-center opacity-40 lg:opacity-55 scale-105">
            <div class="absolute inset-0 bg-gradient-to-r from-[#0B1B0D] via-[#0E2210]/92 to-[#0E2210]/45"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-[#0B1B0D] via-transparent to-[#0B1B0D]/60"></div>
        </div>
    <?php endif; ?>

    <div class="container relative z-10 px-4 lg:px-0 py-8 md:py-14">
        <!-- Breadcrumbs -->
        <nav class="flex items-center gap-1.5 text-[13px] md:text-[14px] text-white/70 flex-wrap mb-6">
            <a href="<?php echo SITE_URL; ?>/" class="hover:text-primary transition-colors">Home</a>
            <span>&rsaquo;</span>
            <a href="<?php echo SITE_URL; ?>/newsroom" class="hover:text-primary transition-colors">Newsroom</a>
            <span>&rsaquo;</span>
            <a href="<?php echo SITE_URL; ?>/case-studies" class="hover:text-primary transition-colors">Case Studies</a>
            <span>&rsaquo;</span>
            <span class="text-primary font-semibold line-clamp-1"><?php echo htmlspecialchars($titleRaw); ?></span>
        </nav>

        <div class="max-w-3xl space-y-5">
            <!-- Industry / Date Pill -->
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-md bg-white text-[#1A3B1B] text-xs font-bold tracking-wide shadow-sm">
                    <svg class="w-4 h-4 text-[#1A3B1B]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                    <span><?php echo !empty($caseStudy['industry_segment']) ? htmlspecialchars($caseStudy['industry_segment']) : 'Industrial Application'; ?></span>
                </span>
                <span class="inline-flex items-center px-3 py-1.5 rounded-md bg-white/10 backdrop-blur-sm border border-white/15 text-xs text-white/90">
                    Case Study &bull; <?php echo formatDateWithCurrentYear($caseStudy['created_at'], 'F d'); ?>
                </span>
            </div>

            <!-- Hero Headline -->
            <h1 class="text-[28px] sm:text-[36px] md:text-[46px] font-bold leading-[1.15] tracking-tight text-white">
                <?php echo htmlspecialchars($titleMain); ?>
                <?php if ($titleHighlight !== ''): ?>
                    <span class="text-primary"> <?php echo htmlspecialchars($titleHighlight); ?></span>
                <?php endif; ?>
            </h1>

            <!-- Subtitle / Intro -->
            <?php if ($introSummary !== ''): ?>
                <p class="text-[15px] md:text-[17px] text-white/85 leading-[160%] max-w-2xl">
                    <?php echo htmlspecialchars($introSummary); ?>
                </p>
            <?php endif; ?>

            <!-- 3 Quick Spec / Outcome Badges -->
            <div class="pt-3 flex flex-wrap items-center gap-6 md:gap-10 border-t border-white/15">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full border border-white/30 bg-white/10 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-[10px] uppercase tracking-wider text-white/60">Equipment</div>
                        <div class="text-sm font-semibold text-white">
                            <?php echo !empty($caseStudy['equipment']) ? htmlspecialchars($caseStudy['equipment']) : 'Higher Reliability'; ?>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full border border-white/30 bg-white/10 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-[10px] uppercase tracking-wider text-white/60">Application</div>
                        <div class="text-sm font-semibold text-white">
                            <?php echo !empty($caseStudy['application']) ? htmlspecialchars($caseStudy['application']) : 'Lower Maintenance Cost'; ?>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full border border-white/30 bg-white/10 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-[10px] uppercase tracking-wider text-white/60">Impact</div>
                        <div class="text-sm font-semibold text-white">Improved Plant Availability</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 3-Column Breakdown: Challenge / Solution / Performance Multiplied -->
<section class="bg-[#EDF2ED] py-8 md:py-12 border-b border-[#DCE5DC]">
    <div class="container px-4 lg:px-0">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- Column 1: THE CHALLENGE -->
            <div class="bg-white/90 backdrop-blur-sm rounded-xl border border-[#DCE5DC] p-6 md:p-7 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center gap-3.5 pb-4 mb-4 border-b border-[#EAEFEA]">
                        <div class="w-11 h-11 rounded-full bg-[#E6EFE4] text-[#1A3B1B] flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-[#1A3B1B] font-bold text-base md:text-lg tracking-wide uppercase">The Challenge</h2>
                            <p class="text-xs text-[#666666]">What was going wrong.</p>
                        </div>
                    </div>

                    <?php if (!empty($challengePoints)): ?>
                        <ul class="space-y-2.5 text-[14px] md:text-[15px] text-[#3B3B3B] leading-[155%]">
                            <?php foreach ($challengePoints as $pt): ?>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-2 w-1.5 h-1.5 rounded-full bg-[#1A3B1B] shrink-0"></span>
                                    <span><?php echo htmlspecialchars($pt); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php elseif (!empty($caseStudy['introduction'])): ?>
                        <div class="text-[14px] md:text-[15px] text-[#3B3B3B] leading-[160%]">
                            <?php echo clean_content($caseStudy['introduction']); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($expectationPoints)): ?>
                    <div class="mt-5 pt-4 border-t border-[#EAEFEA]">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#1A3B1B] mb-2">Target Expectation</div>
                        <ul class="space-y-1.5 text-xs md:text-[13px] text-[#575757]">
                            <?php foreach ($expectationPoints as $ep): ?>
                                <li class="flex items-start gap-2">
                                    <span class="text-primary font-bold">&rsaquo;</span>
                                    <span><?php echo htmlspecialchars($ep); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Column 2: THE MOSIL SOLUTION -->
            <div class="bg-white/90 backdrop-blur-sm rounded-xl border border-[#DCE5DC] p-6 md:p-7 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center gap-3.5 pb-4 mb-4 border-b border-[#EAEFEA]">
                        <div class="w-11 h-11 rounded-full bg-[#E6EFE4] text-[#1A3B1B] flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-[#1A3B1B] font-bold text-base md:text-lg tracking-wide uppercase">The MOSIL Solution</h2>
                            <p class="text-xs text-[#666666]">What MOSIL recommended.</p>
                        </div>
                    </div>

                    <?php if (!empty($solutionPoints)): ?>
                        <ul class="space-y-2.5 text-[14px] md:text-[15px] text-[#3B3B3B] leading-[155%]">
                            <?php foreach ($solutionPoints as $pt): ?>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-2 w-1.5 h-1.5 rounded-full bg-[#1A3B1B] shrink-0"></span>
                                    <span><?php echo htmlspecialchars($pt); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <?php if (!empty($recommendationPoints)): ?>
                    <div class="mt-5 pt-4 border-t border-[#EAEFEA]">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#1A3B1B] mb-2">Engineering Recommendation</div>
                        <ul class="space-y-1.5 text-xs md:text-[13px] text-[#575757]">
                            <?php foreach ($recommendationPoints as $rp): ?>
                                <li class="flex items-start gap-2">
                                    <span class="text-primary font-bold">&rsaquo;</span>
                                    <span><?php echo htmlspecialchars($rp); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Column 3: PERFORMANCE MULTIPLIED -->
            <div class="bg-white/90 backdrop-blur-sm rounded-xl border border-[#DCE5DC] p-6 md:p-7 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center gap-3.5 pb-4 mb-4 border-b border-[#EAEFEA]">
                        <div class="w-11 h-11 rounded-full bg-[#E6EFE4] text-[#1A3B1B] flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-[#1A3B1B] font-bold text-base md:text-lg tracking-wide uppercase">Performance Multiplied</h2>
                            <p class="text-xs text-[#666666]">What changed.</p>
                        </div>
                    </div>

                    <?php if (!empty($performancePoints)): ?>
                        <ul class="space-y-2.5 text-[14px] md:text-[15px] text-[#3B3B3B] leading-[155%]">
                            <?php foreach ($performancePoints as $pt): ?>
                                <li class="flex items-start gap-2.5">
                                    <svg class="w-4 h-4 text-[#1A3B1B] mt-1 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span><?php echo htmlspecialchars($pt); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <?php if (!empty($caseStudy['industry_segment']) || !empty($caseStudy['equipment'])): ?>
                    <div class="mt-5 pt-4 border-t border-[#EAEFEA] flex flex-wrap gap-2">
                        <?php if (!empty($caseStudy['industry_segment'])): ?>
                            <span class="px-2.5 py-1 rounded bg-[#EDF2ED] text-[#1A3B1B] text-xs font-semibold">
                                <?php echo htmlspecialchars($caseStudy['industry_segment']); ?>
                            </span>
                        <?php endif; ?>
                        <?php if (!empty($caseStudy['equipment'])): ?>
                            <span class="px-2.5 py-1 rounded bg-[#FEF9E6] text-[#1A3B1B] border border-[#F9DC6B] text-xs font-semibold">
                                <?php echo htmlspecialchars($caseStudy['equipment']); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</section>

<!-- Dark Green Key Results Strip -->
<section class="relative overflow-hidden bg-[#0E2410] text-white py-8 md:py-10">
    <?php if (!empty($caseStudy['image'])): ?>
        <div class="absolute inset-0 z-0 opacity-15 pointer-events-none">
            <img src="<?php echo SITE_URL; ?>/assets/uploads/case_studies/<?php echo htmlspecialchars($caseStudy['image']); ?>"
                alt="" class="w-full h-full object-cover" loading="lazy">
        </div>
    <?php endif; ?>

    <div class="container relative z-10 px-4 lg:px-0">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-4 space-y-1.5">
                <span class="text-xs font-bold uppercase tracking-[0.16em] text-white/75">Key Results.</span>
                <h2 class="text-[24px] md:text-[30px] font-bold leading-[1.2] text-primary">
                    Measurable impact on performance and cost.
                </h2>
            </div>

            <?php
            $metricGridMap = [
                2 => 'lg:grid-cols-2',
                3 => 'lg:grid-cols-3',
                4 => 'lg:grid-cols-4',
            ];
            $metricGridClass = $metricGridMap[max(2, min(4, count($keyMetrics) ?: 3))] ?? 'lg:grid-cols-3';
            ?>
            <div class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-2 <?php echo $metricGridClass; ?> gap-6">
                <?php if (!empty($keyMetrics)): ?>
                    <?php foreach ($keyMetrics as $km): ?>
                        <div class="border-l border-white/20 pl-4 md:pl-5 flex flex-col justify-between gap-2">
                            <?php if ($km['headline'] !== ''): ?>
                                <div class="text-[28px] md:text-[34px] font-extrabold leading-none text-primary">
                                    <?php echo htmlspecialchars($km['headline']); ?>
                                </div>
                                <p class="text-xs md:text-sm text-white/85 leading-snug">
                                    <?php echo htmlspecialchars($km['caption']); ?>
                                </p>
                            <?php else: ?>
                                <div class="w-7 h-7 rounded-full bg-primary/20 text-primary flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                </div>
                                <p class="text-xs md:text-sm text-white/90 leading-snug font-medium">
                                    <?php echo htmlspecialchars($km['caption']); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="border-l border-white/20 pl-5">
                        <div class="text-[28px] font-extrabold text-primary">Higher</div>
                        <p class="text-sm text-white/85 mt-1">Component &amp; bearing service life</p>
                    </div>
                    <div class="border-l border-white/20 pl-5">
                        <div class="text-[28px] font-extrabold text-primary">Reduced</div>
                        <p class="text-sm text-white/85 mt-1">Unplanned downtime &amp; relubrication</p>
                    </div>
                    <div class="border-l border-white/20 pl-5">
                        <div class="text-[28px] font-extrabold text-primary">Lower</div>
                        <p class="text-sm text-white/85 mt-1">Total maintenance &amp; operating cost</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Bottom Technical Overview, Engineering Note & Action Stack -->
<section class="bg-[#EDF2ED] py-8 md:py-12 border-b border-[#DCE5DC]">
    <div class="container px-4 lg:px-0">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">

            <!-- Left Card: Case Context / Application Summary -->
            <div class="lg:col-span-4 bg-white/90 rounded-xl border border-[#DCE5DC] p-6 shadow-sm flex flex-col justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5 mb-3">
                        <div class="w-8 h-8 rounded-full bg-[#E6EFE4] text-[#1A3B1B] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-[#1A3B1B] uppercase tracking-wider">Application Profile</h3>
                    </div>

                    <?php if (!empty($caseStudy['introduction'])): ?>
                        <div class="text-xs md:text-sm text-[#4B4D4B] leading-[160%] space-y-2">
                            <?php echo clean_content($caseStudy['introduction']); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <dl class="pt-3 border-t border-[#EAEFEA] grid grid-cols-1 gap-2 text-xs">
                    <?php if (!empty($caseStudy['industry_segment'])): ?>
                        <div class="flex justify-between gap-2">
                            <dt class="text-[#757575]">Industry:</dt>
                            <dd class="font-semibold text-[#1A3B1B] text-right"><?php echo htmlspecialchars($caseStudy['industry_segment']); ?></dd>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($caseStudy['equipment'])): ?>
                        <div class="flex justify-between gap-2">
                            <dt class="text-[#757575]">Equipment:</dt>
                            <dd class="font-semibold text-[#1A3B1B] text-right"><?php echo htmlspecialchars($caseStudy['equipment']); ?></dd>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($caseStudy['application'])): ?>
                        <div class="flex justify-between gap-2">
                            <dt class="text-[#757575]">Application:</dt>
                            <dd class="font-semibold text-[#1A3B1B] text-right"><?php echo htmlspecialchars($caseStudy['application']); ?></dd>
                        </div>
                    <?php endif; ?>
                </dl>
            </div>

            <!-- Middle Card: Outcome Quote / TriboIntel Highlight -->
            <div class="lg:col-span-4 bg-white/90 rounded-xl border border-[#DCE5DC] p-6 shadow-sm flex flex-col justify-between">
                <div class="relative">
                    <span class="text-5xl leading-none font-serif text-[#1A3B1B]/15 select-none block -mb-3">&ldquo;</span>
                    <p class="text-[14px] md:text-[15px] text-[#2E2E2E] leading-[165%] font-medium">
                        <?php echo htmlspecialchars($quoteText); ?>
                    </p>
                </div>

                <div class="pt-5 mt-5 border-t border-[#EAEFEA] flex items-center gap-3">
                    <div class="w-11 h-11 rounded-full bg-[#1A3B1B] text-primary flex items-center justify-center font-bold text-sm shrink-0">
                        M
                    </div>
                    <div>
                        <div class="text-sm font-bold text-[#1A3B1B]">MOSIL TriboIntel&trade; Engineering</div>
                        <div class="text-xs text-[#666666]">
                            <?php echo !empty($caseStudy['industry_segment']) ? htmlspecialchars($caseStudy['industry_segment']) . ' Application Desk' : 'Field Validation Report'; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Action Buttons -->
            <div class="lg:col-span-4 flex flex-col justify-center gap-3">
                <button type="button"
                    class="open-global-contact-modal w-full py-4 px-6 rounded-xl bg-primary hover:brightness-95 text-[#1A3B1B] font-bold text-[15px] md:text-base shadow-md hover:shadow-lg transition-all flex items-center justify-between gap-3 cursor-pointer"
                    data-modal-eyebrow="Case Study Performance Audit"
                    data-modal-title="Get This Result for Your Plant"
                    data-subject="<?php echo htmlspecialchars('Performance Audit: ' . $titleRaw); ?>">
                    <span class="flex items-center gap-3 text-left">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span>Get this result: book a performance audit</span>
                    </span>
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </button>

                <a href="<?php echo htmlspecialchars($whatsAppUrl); ?>" target="_blank" rel="noopener noreferrer"
                    class="w-full py-3.5 px-6 rounded-xl bg-white hover:bg-[#F7FAF7] text-[#1A3B1B] border border-[#1A3B1B]/25 font-semibold text-sm md:text-[15px] transition-all flex items-center justify-center gap-2.5">
                    <svg class="w-5 h-5 text-[#1A3B1B]" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.344 5l-1.406 5.156 5.281-1.375c1.469.797 3.109 1.219 4.75 1.219 5.516 0 9.969-4.453 9.969-9.969S17.547 2 12.031 2zm5.813 14.125c-.25.703-1.438 1.344-2 1.422-.516.078-1.172.109-1.891-.125-.438-.141-1-.328-1.719-.641-3.016-1.297-4.984-4.328-5.141-4.531-.156-.203-1.234-1.641-1.234-3.125s.781-2.219 1.063-2.516c.281-.297.609-.375.813-.375s.406 0 .594.016c.188 0 .438-.078.688.516.25.609.859 2.094.938 2.25.078.156.125.344.016.547-.109.203-.156.344-.313.516-.156.172-.328.391-.469.531-.156.156-.328.328-.141.641.188.313.844 1.391 1.813 2.25 1.25 1.109 2.297 1.453 2.609 1.609.313.156.484.125.672-.078.188-.203.781-.906.984-1.219.203-.313.422-.266.703-.156.281.109 1.797.844 2.109 1 .313.156.516.234.594.359.078.125.078.734-.172 1.438z"/>
                    </svg>
                    <span>Share on WhatsApp</span>
                </a>

                <?php if ($caseStudyFileExists): ?>
                    <a href="<?php echo SITE_URL; ?>/assets/uploads/case_studies/<?php echo rawurlencode(basename($caseStudyFile)); ?>"
                        download
                        class="w-full py-3.5 px-6 rounded-xl bg-white hover:bg-[#F7FAF7] text-[#1A3B1B] border border-[#1A3B1B]/25 font-semibold text-sm md:text-[15px] transition-all flex items-center justify-center gap-2.5">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span>Download PDF</span>
                    </a>
                <?php else: ?>
                    <button type="button" onclick="window.print()"
                        class="w-full py-3.5 px-6 rounded-xl bg-white hover:bg-[#F7FAF7] text-[#1A3B1B] border border-[#1A3B1B]/25 font-semibold text-sm md:text-[15px] transition-all flex items-center justify-center gap-2.5 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span>Download PDF</span>
                    </button>
                <?php endif; ?>
            </div>

        </div>
    </div>
</section>

<!-- Related Case Studies Section -->
<section class="w-full md:py-16 py-8 bg-white">
    <div class="container px-4 lg:px-0">

        <div class="py-3.5">
            <div class="border-b-2 border-primary pb-1 flex md:items-center items-end justify-between">
                <h2
                    class="text-main-green font-normal text-2xl md:text-[40px] leading-[120%] tracking-normal capitalize">
                    Explore Relevant Case Studies</h2>
                <div class="hidden md:inline-flex justify-start items-center gap-4">
                    <button
                        class="swiper-prev w-8 h-8 flex items-center justify-center rounded-full border-2 border-[#1A3B1B] cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 rotate-180" viewBox="0 0 16 16"
                            fill="none">
                            <path
                                d="M8.88331 3.17188L13.325 7.61353M13.325 7.61353L8.88331 12.0552M13.325 7.61353L1.90356 7.61353"
                                stroke="#1A3B1B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>

                    <button
                        class="swiper-next w-8 h-8 flex items-center justify-center rounded-full border-2 border-[#1A3B1B] cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 16 16" fill="none">
                            <path
                                d="M8.88331 3.17188L13.325 7.61353M13.325 7.61353L8.88331 12.0552M13.325 7.61353L1.90356 7.61353"
                                stroke="#1A3B1B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <div class="swiper caseStudyDetailSwiper overflow-hidden md:mt-8 mt-4">
            <div class="swiper-wrapper">
                <?php foreach ($suggestedCaseStudies as $item): ?>
                    <div class="swiper-slide h-auto">
                        <div class="flex flex-col h-full bg-white rounded-lg border border-[#EAEAEA] overflow-hidden group shadow-sm hover:shadow-md transition-shadow">
                            <!-- Image -->
                            <div class="relative h-[220px] w-full overflow-hidden">
                                <img src="<?php echo SITE_URL; ?>/assets/uploads/case_studies/<?php echo htmlspecialchars($item['image']); ?>"
                                    alt="<?php echo htmlspecialchars($item['title']); ?>"
                                    class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110">

                                <div
                                    class="absolute bottom-2 left-2 px-2.5 py-1 bg-primary text-main-green font-bold text-[10px] leading-[135%] tracking-[0.01em] uppercase rounded">
                                    Case Study
                                </div>
                            </div>

                            <!-- Content -->
                            <div class="p-5 flex flex-col flex-1">
                                <h3 class="font-bold text-[18px] leading-[140%] text-[#3B3B3B] mb-2 line-clamp-2">
                                    <?php echo htmlspecialchars($item['title']); ?>
                                </h3>
                                <p class="text-[#757575] text-[15px] leading-[150%] mb-4 line-clamp-2 flex-grow">
                                    <?php echo htmlspecialchars(cleanText($item['solution'] ?? $item['introduction'] ?? '', 110)); ?>
                                </p>
                                <div class="mt-auto">
                                    <p class="text-[#A3A3A3] text-[13px] mb-2.5">
                                        <?php echo formatDateWithCurrentYear($item['created_at'], 'F d'); ?>
                                    </p>
                                    <a href="<?php echo SITE_URL; ?>/case-studies/<?php echo htmlspecialchars($item['slug']); ?>"
                                        class="inline-block text-[#1A3B1B] font-bold text-[16px] border-b-2 border-transparent hover:border-primary transition-all">
                                        Read Case Study &rarr;
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="md:hidden flex justify-end items-center gap-4 mt-4">
                <button
                    class="swiper-prev w-8 h-8 flex items-center justify-center rounded-full border-2 border-[#1A3B1B] cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 rotate-180" viewBox="0 0 16 16" fill="none">
                        <path
                            d="M8.88331 3.17188L13.325 7.61353M13.325 7.61353L8.88331 12.0552M13.325 7.61353L1.90356 7.61353"
                            stroke="#1A3B1B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>

                <button
                    class="swiper-next w-8 h-8 flex items-center justify-center rounded-full border-2 border-[#1A3B1B] cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 16 16" fill="none">
                        <path
                            d="M8.88331 3.17188L13.325 7.61353M13.325 7.61353L8.88331 12.0552M13.325 7.61353L1.90356 7.61353"
                            stroke="#1A3B1B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>
            </div>
        </div>
    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const nextButtons = document.querySelectorAll('.swiper-next');
        const prevButtons = document.querySelectorAll('.swiper-prev');

        const caseStudySwiper = new Swiper('.caseStudyDetailSwiper', {
            slidesPerView: 1,
            spaceBetween: 20,
            speed: 800,
            grabCursor: true,
            breakpoints: {
                640: {
                    slidesPerView: 2,
                },
                1024: {
                    slidesPerView: 3,
                    spaceBetween: 30,
                },
                1280: {
                    slidesPerView: 3.2,
                }
            },
            on: {
                init: function (swiper) {
                    updateNavButtons(swiper);
                },
                slideChange: function (swiper) {
                    updateNavButtons(swiper);
                },
                lock: function () {
                    toggleButtonsVisibility(false);
                },
                unlock: function () {
                    toggleButtonsVisibility(true);
                }
            }
        });

        function updateNavButtons(swiper) {
            if (swiper.isBeginning) {
                prevButtons.forEach(btn => btn.classList.add('swiper-button-disabled'));
            } else {
                prevButtons.forEach(btn => btn.classList.remove('swiper-button-disabled'));
            }

            if (swiper.isEnd) {
                nextButtons.forEach(btn => btn.classList.add('swiper-button-disabled'));
            } else {
                nextButtons.forEach(btn => btn.classList.remove('swiper-button-disabled'));
            }
        }

        function toggleButtonsVisibility(show) {
            const display = show ? '' : 'none';
            nextButtons.forEach(btn => btn.style.display = display);
            prevButtons.forEach(btn => btn.style.display = display);
        }

        nextButtons.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                caseStudySwiper.slideNext();
            });
        });

        prevButtons.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                caseStudySwiper.slidePrev();
            });
        });
    });
</script>
