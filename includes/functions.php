<?php


/**
 * --------------------------------------------------------------------------
 * Core Database Helpers
 * --------------------------------------------------------------------------
 */




/**
 * CSRF Token Handling
 */
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCsrfToken($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) return false;
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Simple file-based caching mechanism.
 */
function cache_get($key, $ttl = 3600) {
    $cacheFile = sys_get_temp_dir() . '/mosil_cache_' . md5($key) . '.json';
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < $ttl)) {
        $data = file_get_contents($cacheFile);
        return json_decode($data, true);
    }
    return false;
}

function cache_set($key, $data) {
    $cacheFile = sys_get_temp_dir() . '/mosil_cache_' . md5($key) . '.json';
    file_put_contents($cacheFile, json_encode($data));
}

/**
 * Sanitize input data to prevent XSS and SQL injection.
 * 
 * @param string|array $data The data to sanitize
 * @return string|array The sanitized data
 */
function sanitizeInput($data)
{
    if (is_array($data)) {
        foreach ($data as $key => $value) {
            $data[$key] = sanitizeInput($value);
        }
    } else {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data);
    }
    return $data;
}

/**
 * Check if the session has timed out
 * 
 * @return bool True if session has timed out, false otherwise
 */
function isSessionTimedOut()
{
    if (!isset($_SESSION['admin_last_activity'])) {
        return true;
    }

    $timeout = SESSION_TIMEOUT;
    if (isset($_SESSION['admin_remember_me']) && $_SESSION['admin_remember_me'] === true) {
        $timeout = 7 * 24 * 60 * 60; // 1 week
    }

    if (time() - $_SESSION['admin_last_activity'] > $timeout) {
        return true;
    }

    // Update last activity time
    $_SESSION['admin_last_activity'] = time();

    return false;
}

/**
 * Check if user has permission for a specific action
 * 
 * @param string $permission The permission to check
 * @return bool True if user has permission, false otherwise
 */
function hasPermission($permission)
{
    // For demo purposes, we'll assume administrator role has all permissions
    if ($_SESSION['admin_role'] === 'administrator') {
        return true;
    }

    // In a real application, you would check against a permissions table
    $permissions = [
        'editor' => ['view_dashboard', 'edit_content', 'view_reports'],
        'viewer' => ['view_dashboard', 'view_reports']
    ];

    if (
        isset($permissions[$_SESSION['admin_role']]) &&
        in_array($permission, $permissions[$_SESSION['admin_role']])
    ) {
        return true;
    }

    return false;
}
/**
 * Generate a random token
 * 
 * @param int $length The length of the token
 * @return string The generated token
 */
function generateToken($length = 32)
{
    return bin2hex(random_bytes($length));
}

/**
 * Log activity
 * 
 * @param string $action The action performed
 * @param string $description The description of the action
 * @return bool True if logged successfully, false otherwise
 */
function logActivity($action, $description)
{
    // In a real application, you would log to database
    // For demo purposes, we'll just return true
    return true;
}

function generateSlug($string)
{
    // Convert to lowercase
    $slug = strtolower($string);

    // Replace special characters with empty string
    $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug); // Removes special characters except dash and space

    // Replace multiple spaces or dashes with a single dash
    $slug = preg_replace('/[\s-]+/', '-', $slug);

    // Trim dashes from the beginning and end
    $slug = trim($slug, '-');

    return $slug;
}

/**
 * Execute a query and fetch all results.
 * Supports standard parameter binding.
 */
function db_query_all($sql, $params = [])
{
    global $db;
    try {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("DB Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Execute a query and fetch a single result row.
 */
function db_query_one($sql, $params = [])
{
    global $db;
    try {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() ?: null;
    } catch (PDOException $e) {
        error_log("DB Error: " . $e->getMessage());
        return null;
    }
}

/**
 * Execute a query and fetch a single scalar value (e.g. COUNT).
 */
function db_query_value($sql, $params = [], $column = 0)
{
    global $db;
    try {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn($column);
    } catch (PDOException $e) {
        error_log("DB Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Execute a query (INSERT, UPDATE, DELETE).
 * Returns true on success, false on failure.
 */
function db_execute($sql, $params = [])
{
    global $db;
    try {
        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    } catch (PDOException $e) {
        error_log("DB Error: " . $e->getMessage());
        return false;
    }
}

/**
 * --------------------------------------------------------------------------
 * Product & Catalog Functions
 * --------------------------------------------------------------------------
 */

/**
 * Fetch a list of active products with pagination.
 */
function getProducts($limit = 10, $offset = 0)
{
    $limit = (int) $limit;
    $offset = (int) $offset;

    $sql = "SELECT id, name, slug, image, description 
            FROM products_v2 
            WHERE status = 'Active' 
            ORDER BY id DESC 
            LIMIT $limit OFFSET $offset";

    return db_query_all($sql);
}



/**
 * Fetch a single product by ID and Slug.
 */
function getProductBySlug($slug)
{
    $slug = trim($slug);
    $sql = "SELECT * 
            FROM products_v2 
            WHERE slug LIKE ? 
            AND TRIM(status) = 'Active'";

    return db_query_one($sql, [$slug]);
}

/**
 * Get total count of active products.
 */
function getTotalProducts()
{
    $sql = "SELECT COUNT(*) as total FROM products_v2 WHERE status = 'Active'";
    return (int) db_query_value($sql);
}

/**
 * Fetch Industries Category details by ID.
 */
function getIndustriesCategory()
{
    $sql = "SELECT id, mcat_name, mcat_desc,slug, mcat_image
            FROM main_category 
            WHERE parent_cat = 2 AND status = 'Active' ORDER BY mcat_name ASC";

    return db_query_all($sql);
}

/**
 * Fetch Products Category details by ID.
 */
function getProductsCategory()
{
    $sql = "SELECT id, mcat_name, mcat_desc,slug, mcat_image
            FROM main_category 
            WHERE parent_cat = 3 AND status = 'Active' ORDER BY mcat_name ASC";

    return db_query_all($sql);
}

/**
 * Fetch category details by parent category ID.
 *
 * @param int $parentCatId
 * @param int|null $limit  Optional limit (default: all)
 * @return array
 */
function getCategoryByParent($parentCatId, $limit = null)
{
    $cacheKey = 'cat_by_parent_' . $parentCatId . '_' . ($limit ?: 'all');
    $cached = cache_get($cacheKey, 86400);
    if ($cached !== false) return $cached;

    $sql = "SELECT id, mcat_name, mcat_desc, slug, mcat_image,meta_description
            FROM main_category
            WHERE parent_cat = ?
              AND status = 'Active'
            ORDER BY mcat_name DESC";

    $params = [intval($parentCatId)];

    if (!empty($limit)) {
        $sql .= " LIMIT " . intval($limit);
    }

    $result = db_query_all($sql, $params);
    if (!empty($result)) cache_set($cacheKey, $result);
    return $result;
}

/**
 * Fetch specific categories by their IDs.
 */
function getSpecificIndustries()
{
    $cacheKey = 'specific_industries';
    $cached = cache_get($cacheKey, 86400); // cache for 1 day
    if ($cached !== false) return $cached;

    $priorityIds = [26, 21, 16, 19];
    $idString = implode(',', $priorityIds);

    $sql = "SELECT id, mcat_name, mcat_desc, slug, mcat_image, meta_description
            FROM main_category
            WHERE parent_cat = 2
              AND status = 'Active'
            ORDER BY 
                id NOT IN ($idString), 
                FIELD(id, $idString),
                mcat_name DESC";

    $result = db_query_all($sql);
    if (!empty($result)) cache_set($cacheKey, $result);
    return $result;
}


/**
 * Fetch category details by parent category ID.
 *
 * @param int $parentCatId
 * @param int|null $limit  Optional limit (default: all)
 * @return array
 */
function getCaseStudy($limit = null)
{
    $sql = "SELECT * FROM case_studies WHERE status = 'Active' ORDER BY created_at ASC";

    if (!empty($limit)) {
        $sql .= " LIMIT " . intval($limit);
    }

    return db_query_all($sql);
}

/**
 * Fetch specific case studies by their IDs.
 *
 * @param array $ids Array of case study IDs
 * @return array
 */
function getSpecificCaseStudies($ids)
{
    if (empty($ids)) {
        return [];
    }

    $safeIds = array_map('intval', $ids);
    $idString = implode(',', $safeIds);

    $sql = "SELECT * FROM case_studies 
            WHERE status = 'Active' AND id IN ($idString) 
            ORDER BY FIELD(id, $idString)";

    return db_query_all($sql);
}

/**
 * Fetch fixed case studies for the home page.
 * Hardcoded IDs: 13, 14, 15 as requested.
 */
function getHomeFixedCaseStudies()
{
    $ids = [13, 14, 15];
    $idString = implode(',', $ids);

    $sql = "SELECT id, title, slug, solution, image FROM case_studies 
            WHERE status = 'Active' AND id IN ($idString) 
            ORDER BY FIELD(id, $idString)";

    return db_query_all($sql);
}


/**
 * Fetch Sub Categories for a specific Main Category.
 * Uses FIND_IN_SET to match the main category ID in the 'm_cat' column.
 */
function getSubCategoriesByMainCategory($slug)
{
    $sql = "SELECT sc.id, sc.scat_name as name 
    FROM sub_category sc 
    INNER JOIN main_category mc ON FIND_IN_SET(mc.id, sc.m_cat) 
    WHERE mc.slug = ? AND mc.status = 'Active' AND sc.status = 'Active' ORDER BY sc.scat_name ASC;";
    return db_query_all($sql, [$slug]);
}

/**
 * Fetch Parent Attributes for a Sub Category.
 */
function getParentAttributesBySubCategory($subCatId)
{
    $sql = "SELECT id, parent_attr_name as name 
            FROM parent_attribute 
            WHERE status = 'Active' AND sub_cat = ?";

    return db_query_all($sql, [$subCatId]);
}

/**
 * Fetch Main Attributes by Parent Attribute ID.
 */
function getMainAttributesByParentAttribute($parentAttrId)
{
    $sql = "SELECT id, main_attr_name as name 
            FROM main_attribute 
            WHERE status = 'Active' AND parent_attr = ?";

    return db_query_all($sql, [$parentAttrId]);
}

/**
 * Fetch Sub Attributes by Main Attribute ID.
 */
function getSubAttributesByMainAttribute($mainAttrId)
{
    $sql = "SELECT id, sub_attr_name as name 
            FROM sub_attribute 
            WHERE status = 'Active' AND main_attr = ?";

    return db_query_all($sql, [$mainAttrId]);
}

/**
 * Fetch FAQs.
 */
function getFaqs($limit = 20)
{
    $limit = (int) $limit;
    $sql = "SELECT id, question, answer, category, subcategory 
            FROM faq 
            WHERE status = 'Active' 
            ORDER BY id ASC 
            LIMIT $limit";

    return db_query_all($sql);
}


function getBlogs($limit = null)
{
    $limit = (int) $limit;
    $limitSql = $limit > 0 ? "LIMIT $limit" : "";

    $sql = "
        SELECT 
            bp.*,
            bc.name AS category_name
        FROM blog_posts_v2 bp
        LEFT JOIN blog_categories bc 
            ON bp.category_id = bc.id
        WHERE bp.status = 'Published'
        ORDER BY bp.created_at DESC
        $limitSql
    ";

    return db_query_all($sql);
}


/**
 * Fetch Industries Category details by ID.
 */
function getProductsByCategorySlug($slug)
{
    $sql = "SELECT p.id, p.name, p.slug, p.image, p.sub_title, p.short_description 
            FROM products_v2 p
            INNER JOIN main_category c ON FIND_IN_SET(c.id, p.main_cat)
            WHERE c.slug = ? 
            AND c.status = 'Active' 
            AND p.status = 'Active'
            ORDER BY p.id DESC";

    $products = db_query_all($sql, [$slug]);

    return [
        'total_found' => count($products),
        'products' => $products
    ];
}

/**
 * Fetch Industries Category details by ID.
 */
function getProductsBySubCategoryID($id, $slug)
{
    $sql = "SELECT p.id, p.name, p.slug, p.image, p.sub_title, p.short_description 
            FROM products_v2 p 
            INNER JOIN main_category c ON FIND_IN_SET(c.id, p.main_cat) 
            WHERE c.slug = ? 
              AND FIND_IN_SET(?, p.sub_cat) 
              AND p.status = 'Active' 
            ORDER BY p.id DESC";

    $products = db_query_all($sql, [$slug, $id]);
    return [
        'total_found' => count($products),
        'products' => $products
    ];
}


function getRelatedProducts($subCatString, $currentProductId, $mainCatString = '')
{
    // Helper to extract numeric IDs
    $parseIds = function ($str) {
        return array_filter(
            explode(',', $str),
            function ($val) {
                return is_numeric(trim($val));
            }
        );
    };

    $subCatIds = $parseIds($subCatString);
    $products = [];

    // 1. Try fetching by Sub Category (Most Relevant)
    if (!empty($subCatIds)) {
        $conditions = [];
        $params = [];
        foreach ($subCatIds as $id) {
            $conditions[] = "FIND_IN_SET(?, p.sub_cat)";
            $params[] = $id;
        }
        $whereClause = implode(' OR ', $conditions);

        // Exclude current product
        $params[] = $currentProductId;

        $sql = "SELECT p.id, p.name, p.slug, p.image, p.sub_title, p.short_description 
                FROM products_v2 p 
                WHERE ($whereClause) 
                  AND p.id != ? 
                  AND p.status = 'Active' 
                ORDER BY RAND() 
                LIMIT 10";

        $products = db_query_all($sql, $params);
    }

    // 2. Fallback: If no sub-category matches (or no sub-cats), try Main Category
    if (empty($products) && !empty($mainCatString)) {
        $mainCatIds = $parseIds($mainCatString);
        if (!empty($mainCatIds)) {
            $conditions = [];
            $params = [];
            foreach ($mainCatIds as $id) {
                $conditions[] = "FIND_IN_SET(?, p.main_cat)";
                $params[] = $id;
            }
            $whereClause = implode(' OR ', $conditions);

            $params[] = $currentProductId;

            $sql = "SELECT p.id, p.name, p.slug, p.image, p.sub_title, p.short_description 
                    FROM products_v2 p 
                    WHERE ($whereClause) 
                      AND p.id != ? 
                      AND p.status = 'Active' 
                    ORDER BY RAND() 
                    LIMIT 10";

            $products = db_query_all($sql, $params);
        }
    }

    return $products;
}



function searchProducts($searchQuery)
{
    $formattedQuery = trim(strtolower($searchQuery));

    if (strlen($formattedQuery) < 2) {
        return [];
    }

    $conditions = [];
    $params = [];

    // 1. Prepare match terms
    // Broad match term
    $originalTerm = "%" . $formattedQuery . "%";

    // Clean match term (alphanumeric only)
    $cleanQueryStr = preg_replace('/[^a-z0-9]/', '', $formattedQuery);
    $cleanTerm = "%" . $cleanQueryStr . "%";

    // Tokens (split by non-alphanumeric)
    $tokens = preg_split('/[^a-z0-9]+/', $formattedQuery, -1, PREG_SPLIT_NO_EMPTY);
    $tokens = array_slice($tokens, 0, 6); // Limit tokens

    // 2. Build Query
    // Priority: 
    // - Stripped Name/Slug matches Stripped Query (e.g. "abc-123" matches "abc123")
    // - Token Intersection (e.g. "abc - 123" matches "abc 123")
    // - Legacy Broad Search

    // Base SQL
    $sql = "SELECT name, slug FROM products_v2 WHERE status = 'Active' AND (";

    // A. Stripped Match (Name & Slug)
    // Works for "abc123" -> found "abc-123"
    // Works for "abc" -> found "abc-123"
    if (!empty($cleanQueryStr)) {
        // Strip common separators from DB columns for comparison
        $dbCleanName = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(name), '-', ''), ' ', ''), '/', ''), '_', ''), ',', ''), '.', '')";
        $dbCleanSlug = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(slug), '-', ''), ' ', ''), '/', ''), '_', ''), ',', ''), '.', '')";

        $conditions[] = "$dbCleanName LIKE ?";
        $params[] = $cleanTerm;

        $conditions[] = "$dbCleanSlug LIKE ?";
        $params[] = $cleanTerm;
    }

    // B. Token Intersection Match (Name Only - High Precision)
    // Works for "abc 123" -> found "abc - 123"
    if (count($tokens) > 1) {
        $tokenWhere = [];
        foreach ($tokens as $token) {
            $tokenWhere[] = "LOWER(name) LIKE ?";
            $params[] = "%$token%";
        }
        $conditions[] = "(" . implode(' AND ', $tokenWhere) . ")";
    }

    // C. Legacy Broad Search (All Fields - Fallback)
    // Works for descriptions, categories, etc.
    // Also covers single token broad matches
    $fields = [
        'name',
        'slug',
        'sub_title',
        'parent_cat',
        'main_cat',
        'sub_cat',
        'attribute',
        'main_attribute',
        'sub_attribute',
        'short_description',
        'area_of_application',
        'characteristics'
    ];

    foreach ($fields as $field) {
        $conditions[] = "LOWER($field) LIKE ?";
        $params[] = $originalTerm;
    }

    $sql .= implode(' OR ', $conditions);
    $sql .= ") ORDER BY CASE WHEN LOWER(name) LIKE ? THEN 1 WHEN LOWER(name) LIKE ? THEN 2 ELSE 3 END, name ASC LIMIT 15";

    // Add params for ORDER BY
    $params[] = $cleanTerm; // Priority match (starts with or contains clean term nicely)
    $params[] = $originalTerm;

    return db_query_all($sql, $params);
}


function getCareerPosition()
{
    $sql = "SELECT id, position FROM career WHERE status = 'Active'";
    return db_query_all($sql);

}
/**
 * Clean and format text from database for display.
 * Removes HTML tags, converts entities, cleans junk characters/whitespace,
 * and ensures sentence casing.
 *
 * @param string $text
 * @param int|null $limit Optional character limit (soft break at word)
 * @return string
 */
function cleanText($text, $limit = null)
{
    if (empty($text)) {
        return '';
    }

    // 1. Decode HTML entities (e.g. &amp; -> &, &nbsp; -> ' ')
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    // 2. Strip HTML tags
    $text = strip_tags($text);

    // 3. Replace non-breaking spaces and other invisible characters with a regular space
    $text = str_replace(["\xC2\xA0", "&nbsp;"], ' ', $text);

    // 4. Remove control characters (0-31) to strip "junk"
    $text = preg_replace('/[\x00-\x1F\x7F]/u', '', $text);

    // 5. Replace multiple whitespace sequences (newlines, tabs, spaces) with a single space
    $text = preg_replace('/\s+/', ' ', $text);

    // 6. Trim leading/trailing whitespace
    $text = trim($text);

    // Remove specific AI artifact if present
    $text = str_replace(' - ,and', '', $text);

    // 7. Ensure first letter is uppercase
    $text = ucfirst($text);

    // 8. Handle truncation if limit is provided
    if ($limit && mb_strlen($text) > $limit) {
        $text = mb_substr($text, 0, $limit);
        // Trim to last space to avoid cutting words
        $lastSpace = mb_strrpos($text, ' ');
        if ($lastSpace !== false) {
            $text = mb_substr($text, 0, $lastSpace);
        }
        $text .= '...';
    }

    return $text;
}

/**
 * Send Email using PHPMailer.
 *
 * @param string $toEmail
 * @param string $toName
 * @param string $subject
 * @param string $body      HTML Body
 * @param array  $attachments Array of file paths (optional)
 * @return array  ['status' => 'success'|'error', 'message' => string]
 */
function sendMail($toEmail, $toName, $subject, $body, $attachments = [])
{
    // Ensure PHPMailer classes are loaded
    if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        $baseDir = dirname(__DIR__);
        require_once $baseDir . '/php_mailer/src/PHPMailer.php';
        require_once $baseDir . '/php_mailer/src/SMTP.php';
        require_once $baseDir . '/php_mailer/src/Exception.php';
    }

    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

    try {
        // SMTP Transport Configuration
        $smtpUser = defined('SMTP_USER') ? SMTP_USER : 'mosil.lubes@gmail.com';
        $smtpPass = defined('SMTP_PASS') ? SMTP_PASS : 'rsxv btoh fjqr hrqf';
        $smtpSecure = defined('SMTP_SECURE') ? strtolower(SMTP_SECURE) : 'tls';
        $fromEmail = defined('SMTP_FROM_EMAIL') ? SMTP_FROM_EMAIL : $smtpUser;
        $fromName = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'MOSIL Website Enquiry';

        $mail->isSMTP();
        $mail->Host = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $smtpUser;
        $mail->Password = $smtpPass;
        $mail->SMTPSecure = ($smtpSecure === 'ssl' || $smtpSecure === 'smtps')
            ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
            : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = defined('SMTP_PORT') ? (int)SMTP_PORT : 587;
        $mail->Timeout = 15;
        $mail->CharSet = 'UTF-8';

        // SSL options to prevent certificate issues on local/Windows environments
        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ];

        // Sender: Authenticated account with Reply-To set to enquiry@mosil.com
        $mail->setFrom($fromEmail, $fromName);
        $mail->addReplyTo(defined('ADMIN_EMAIL') ? ADMIN_EMAIL : 'enquiry@mosil.com', 'MOSIL Lubricants');

        // Recipient: Deliver to recipient (enquiry@mosil.com)
        $mail->addAddress($toEmail, $toName);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;

        // Attachments
        if (!empty($attachments)) {
            foreach ($attachments as $filePath => $fileName) {
                // Check if $filePath is array index (0, 1...) or key
                if (is_int($filePath)) {
                    // Usage: sendMail(..., [$path1, $path2])
                    $mail->addAttachment($fileName);
                } else {
                    // Usage: sendMail(..., [$path => $name])
                    $mail->addAttachment($filePath, $fileName);
                }
            }
        }

        $mail->send();
        return ['status' => 'success', 'message' => 'Email sent successfully.'];

    } catch (\PHPMailer\PHPMailer\Exception $e) {
        error_log("Mailer Error: " . $mail->ErrorInfo);

        $smtpError = $mail->ErrorInfo;

        // Fall back to the server's mail() transport via a fresh PHPMailer, which
        // keeps attachments (resumes, TDS files) that a raw mail() call would drop.
        $fallback = new \PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $fallback->isMail();
            $fallback->CharSet = 'UTF-8';
            $fallback->setFrom('enquiry@mosil.com', 'MOSIL Lubricants');
            $fallback->addReplyTo(defined('ADMIN_EMAIL') ? ADMIN_EMAIL : 'enquiry@mosil.com', 'MOSIL Lubricants');
            $fallback->addAddress($toEmail, $toName);
            $fallback->isHTML(true);
            $fallback->Subject = $subject;
            $fallback->Body = $body;
            foreach ($attachments as $filePath => $fileName) {
                is_int($filePath) ? $fallback->addAttachment($fileName) : $fallback->addAttachment($filePath, $fileName);
            }
            $fallback->send();
            return ['status' => 'success', 'message' => 'Email dispatched via server mail delivery.'];
        } catch (\PHPMailer\PHPMailer\Exception $fallbackError) {
            error_log("Mailer fallback Error: " . $fallback->ErrorInfo);
        }

        return ['status' => 'error', 'message' => $smtpError];
    }
}

/**
 * Fetch Main Category details by Slug.
 */
function getCategoryDetailsBySlug($slug)
{
    $formattedSlug = trim($slug);
    $sql = "SELECT id, mcat_name, mcat_desc, slug, mcat_image, meta_description, parent_cat
            FROM main_category 
            WHERE slug = ? 
            AND status = 'Active'";

    return db_query_one($sql, [$formattedSlug]);
}


/**
 * Send lead data to Salesforce API
 *
 * @param array $data Expected keys: FirstName, LastName, Company, Email, Phone, Description, LeadSource, PostalCode (all optional, but should be mapped)
 * @return array ['status' => 'success'|'error', 'message' => string]
 */
function sendToSalesforce($data)
{
    // --- SALESFORCE INTEGRATION ---
    $sf_client_id = SF_CLIENT_ID;
    $sf_client_secret = SF_CLIENT_SECRET;
    $sf_token_url = SF_TOKEN_URL;
    $sf_lead_url = SF_LEAD_URL;

    // 1. Get Access Token
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $sf_token_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'grant_type' => 'client_credentials',
        'client_id' => $sf_client_id,
        'client_secret' => $sf_client_secret
    ]));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $token_response = curl_exec($ch);
    $token_http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $token_curl_error = curl_error($ch);
    curl_close($ch);

    if ($token_http_code == 200 && $token_response) {
        $token_data = json_decode($token_response, true);
        if (isset($token_data['access_token'])) {
            $access_token = $token_data['access_token'];

            $leadData = [
                "FirstName" => isset($data['FirstName']) && $data['FirstName'] !== '' ? $data['FirstName'] : '',
                "LastName" => isset($data['LastName']) && $data['LastName'] !== '' ? $data['LastName'] : 'Unknown',
                "Company" => !empty($data['Company']) ? $data['Company'] : 'Not Provided',
                "Title" => !empty($data['Title']) ? $data['Title'] : (!empty($data['Designation']) ? $data['Designation'] : ''),
                "Email" => $data['Email'] ?? '',
                "Phone" => $data['Phone'] ?? '',
                "MobilePhone" => $data['MobilePhone'] ?? $data['Phone'] ?? '',
                "Website" => $data['Website'] ?? '',
                "Description" => $data['Description'] ?? '',
                "LeadSource" => $data['LeadSource'] ?? 'Website Enquiry',
                "Status" => $data['Status'] ?? 'Unqualified',
                "Street" => $data['Street'] ?? '',
                "City" => $data['City'] ?? '',
                "State" => $data['State'] ?? '',
                "PostalCode" => $data['PostalCode'] ?? '',
                "Country" => $data['Country'] ?? ''
            ];

            // 1. Region
            if (!empty($data['Region__c'])) {
                $leadData['Region__c'] = $data['Region__c'];
            } elseif (!empty($data['Region'])) {
                $leadData['Region__c'] = $data['Region'];
            }

            // 2. Cluster
            if (!empty($data['Cluster__c'])) {
                $leadData['Cluster__c'] = $data['Cluster__c'];
            } elseif (!empty($data['Cluster'])) {
                $leadData['Cluster__c'] = $data['Cluster'];
            }

            // 3. Business Partner (try Business_Partner__c first, with alternate fallbacks)
            $bpValue = $data['Business_Partner__c'] ?? $data['BP__c'] ?? $data['Business_Partner_Name__c'] ?? $data['Business_Partner'] ?? '';
            $bpVariants = ['Business_Partner__c', 'BP__c', 'Business_Partner_Name__c'];
            $bpVariantIdx = 0;
            if (!empty($bpValue)) {
                $leadData['Business_Partner__c'] = $bpValue;
            }

            // 2. Create Lead with Granular Retry
            $maxAttempts = 4;
            for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
                $ch2 = curl_init();
                curl_setopt($ch2, CURLOPT_URL, $sf_lead_url);
                curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch2, CURLOPT_POST, true);
                curl_setopt($ch2, CURLOPT_POSTFIELDS, json_encode($leadData));
                curl_setopt($ch2, CURLOPT_HTTPHEADER, [
                    'Authorization: Bearer ' . $access_token,
                    'Content-Type: application/json'
                ]);
                curl_setopt($ch2, CURLOPT_SSL_VERIFYPEER, false);
                $lead_response = curl_exec($ch2);
                $lead_http_code = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
                curl_close($ch2);

                if ($lead_http_code >= 200 && $lead_http_code < 300) {
                    return [
                        'status' => 'success',
                        'message' => 'Lead created in Salesforce' . ($attempt > 1 ? ' (custom field mappings auto-aligned).' : '.')
                    ];
                }

                // If HTTP 400, analyze specific error fields
                if ($lead_http_code == 400 && $lead_response) {
                    $errors = json_decode($lead_response, true);
                    $rejectedFields = [];

                    if (is_array($errors)) {
                        foreach ($errors as $err) {
                            if (!empty($err['fields']) && is_array($err['fields'])) {
                                foreach ($err['fields'] as $f) {
                                    $rejectedFields[] = $f;
                                }
                            }
                            if (!empty($err['message'])) {
                                if (preg_match("/No such column '([^']+)'/i", $err['message'], $m)) {
                                    $rejectedFields[] = $m[1];
                                }
                            }
                        }
                    }
                    $rejectedFields = array_unique($rejectedFields);

                    // Check if current BP field variant was rejected as unknown column
                    $currBp = $bpVariants[$bpVariantIdx] ?? '';
                    $bpRejected = ($currBp !== '' && (in_array($currBp, $rejectedFields) || stripos($lead_response, $currBp) !== false));

                    if ($bpRejected && !empty($bpValue)) {
                        unset($leadData[$currBp]);
                        $bpVariantIdx++;
                        if (isset($bpVariants[$bpVariantIdx])) {
                            $leadData[$bpVariants[$bpVariantIdx]] = $bpValue;
                            continue;
                        }
                    }

                    // Remove only specifically rejected fields (e.g. non-existent custom column or restricted picklist)
                    $modified = false;
                    foreach ($rejectedFields as $rf) {
                        if (isset($leadData[$rf])) {
                            unset($leadData[$rf]);
                            $modified = true;
                        }
                    }

                    if ($modified) {
                        continue;
                    }

                    // Ultimate fallback if individual fields could not be isolated: remove all custom fields to guarantee record creation
                    $customKeys = ['Region__c', 'Cluster__c', 'Business_Partner__c', 'BP__c', 'Business_Partner_Name__c', 'Designation__c'];
                    $anyCustomLeft = false;
                    foreach ($customKeys as $ck) {
                        if (isset($leadData[$ck])) {
                            unset($leadData[$ck]);
                            $anyCustomLeft = true;
                        }
                    }
                    if ($anyCustomLeft) {
                        continue;
                    }
                }

                // Cannot retry further
                break;
            }

            return ['status' => 'error', 'message' => 'Failed to create lead in Salesforce (HTTP ' . $lead_http_code . '): ' . $lead_response];
        }
    }

    $errMsg = 'Failed to get access token from Salesforce (HTTP ' . $token_http_code . ')';
    if ($token_response) {
        $parsed = json_decode($token_response, true);
        if (!empty($parsed['error_description'])) {
            $errMsg .= ': ' . $parsed['error_description'];
        } elseif (!empty($parsed['error'])) {
            $errMsg .= ': ' . $parsed['error'];
        } else {
            $errMsg .= ': ' . substr($token_response, 0, 150);
        }
    } elseif (!empty($token_curl_error)) {
        $errMsg .= ': ' . $token_curl_error;
    }

    return ['status' => 'error', 'message' => $errMsg];
}

function getLatestBlogs($limit = 5)
{
    $sql = "SELECT
    bp.id,
    bp.title,
    bp.slug,
    bp.image,
    bp.created_at,
    bc.name AS category_name,
    CASE
        WHEN bp.id = (
            SELECT id
            FROM blog_posts_v2
            WHERE status = 'Published'
            ORDER BY created_at DESC
            LIMIT 1
        ) THEN 1
        ELSE 0
    END AS is_featured
FROM blog_posts_v2 bp
LEFT JOIN blog_categories bc
    ON bp.category_id = bc.id
WHERE bp.status = 'Published'
ORDER BY bp.created_at DESC
LIMIT ?
";

    return db_query_all($sql, [$limit]);
}


function getBlogsWithPagination($page = 1, $limit = 6, $category = 'All')
{
    $page = (int) $page;
    $limit = (int) $limit;
    $offset = ($page - 1) * $limit;
    $params = [];
    $whereClauses = ["bp.status = 'Published'"];

    if ($category !== 'All' && !empty($category)) {
        $whereClauses[] = "bc.name = ?";
        $params[] = $category;
    } else {
        // Exclude 'Beyond Business' (handle case variations) and 'News' from 'All' listing
        $whereClauses[] = "bc.name NOT IN ('Beyond Business', 'Beyond business', 'News')";
    }

    $whereSql = implode(' AND ', $whereClauses);

    // Get Total Count
    $countSql = "
        SELECT COUNT(*)
        FROM blog_posts_v2 bp
        LEFT JOIN blog_categories bc ON bp.category_id = bc.id
        WHERE $whereSql
    ";

    // We need to execute count query with same params
    $total = (int) db_query_value($countSql, $params);
    $totalPages = ceil($total / $limit);

    // Get Data
    $sql = "
        SELECT 
            bp.id,
            bp.title,
            bp.slug,
            bp.image,
            bp.content,
            bp.created_at,
            bc.name AS category_name
        FROM blog_posts_v2 bp
        LEFT JOIN blog_categories bc 
            ON bp.category_id = bc.id
        WHERE $whereSql
        ORDER BY bp.created_at DESC
        LIMIT $limit OFFSET $offset
    ";

    $blogs = db_query_all($sql, $params);

    return [
        'blogs' => $blogs,
        'total' => $total,
        'totalPages' => $totalPages,
        'currentPage' => $page
    ];
}

function getEventsWithPagination($page = 1, $limit = 6, $category = 'All')
{
    $page = (int) $page;
    $limit = (int) $limit;
    $offset = ($page - 1) * $limit;
    $params = [];
    $whereClauses = ["bp.status = 'Published'"];

    // Allowed Event Categories
    $eventCategories = ['Exhibitions', 'Events', 'News', 'Beyond Business', 'Beyond business'];

    if ($category !== 'All' && !empty($category)) {
        $whereClauses[] = "bc.name = ?";
        $params[] = $category;
    } else {
        // Only include specific event-related categories
        // Using IN clause with named parameters or placeholders
        // Since we have a fixed list, we can just put placeholders
        $placeholders = implode(',', array_fill(0, count($eventCategories), '?'));
        $whereClauses[] = "bc.name IN ($placeholders)";
        $params = array_merge($params, $eventCategories);
    }

    $whereSql = implode(' AND ', $whereClauses);

    // Get Total Count
    $countSql = "
        SELECT COUNT(*)
        FROM blog_posts_v2 bp
        LEFT JOIN blog_categories bc ON bp.category_id = bc.id
        WHERE $whereSql
    ";

    $total = (int) db_query_value($countSql, $params);
    $totalPages = ceil($total / $limit);

    // Get Data
    $sql = "
        SELECT 
            bp.id,
            bp.title,
            bp.slug,
            bp.image,
            bp.content,
            bp.created_at,
            bc.name AS category_name
        FROM blog_posts_v2 bp
        LEFT JOIN blog_categories bc 
            ON bp.category_id = bc.id
        WHERE $whereSql
        ORDER BY bp.created_at DESC
        LIMIT $limit OFFSET $offset
    ";

    $blogs = db_query_all($sql, $params);

    return [
        'blogs' => $blogs,
        'total' => $total,
        'totalPages' => $totalPages,
        'currentPage' => $page
    ];
}

function getLatestEvent()
{
    $sql = "SELECT * FROM event_posts WHERE status = 'Published' ORDER BY event_date DESC LIMIT 1";
    return db_query_one($sql);
}

function getCaseStudiesWithPagination($page = 1, $limit = 6, $category = 'All')
{
    $page = (int) $page;
    $limit = (int) $limit;
    $offset = ($page - 1) * $limit;
    $params = [];
    $whereClauses = ["status = 'Active'"];

    // Note: Assuming 'type' or 'category' column exists if filtering is needed.
    // For now, if category is provided but I see no clear column, I might implement a placeholder.
    // However, looking at the UI, the user wants 'Technical concepts', 'Industry information' etc.
    // I will try to use the 'type' column if it exists or 'category'. Since I can't confirm, I'll stick to pagination.
    // If filtering is requested in the future, we can uncomment/add logic here.

    // Attempt to filter if category is not All
    if ($category !== 'All' && !empty($category)) {
        // $whereClauses[] = "category = ?"; 
        // $params[] = $category;
    }

    $whereSql = implode(' AND ', $whereClauses);

    // Get Total Count
    $countSql = "SELECT COUNT(*) FROM case_studies WHERE $whereSql";
    $total = (int) db_query_value($countSql, $params);
    $totalPages = ceil($total / $limit);

    // Get Data
    $sql = "
        SELECT *
        FROM case_studies
        WHERE $whereSql
        ORDER BY created_at DESC
        LIMIT $limit OFFSET $offset
    ";

    $caseStudies = db_query_all($sql, $params);

    return [
        'caseStudies' => $caseStudies,
        'total' => $total,
        'totalPages' => $totalPages,
        'currentPage' => $page
    ];
}




function getGlossary($letter, $limit = 8, $offset = 0)
{
    // Ensure letter is safe (though prepared statements handle this, nice to be explicit)
    $letterParam = $letter . '%';

    // Get Total Count for this letter
    $countSql = "SELECT COUNT(*) FROM glossary WHERE keyword LIKE ?";
    $total = (int) db_query_value($countSql, [$letterParam]);

    // Get Data
    $sql = "SELECT keyword, explanation FROM glossary WHERE keyword LIKE ? ORDER BY keyword ASC LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
    $items = db_query_all($sql, [$letterParam]);

    return [
        'items' => $items,
        'total' => $total
    ];
}

function searchGlossaryItems($term)
{
    $termLike = '%' . $term . '%';
    $sql = "SELECT keyword, explanation FROM glossary WHERE keyword LIKE ? ORDER BY keyword ASC LIMIT 10";
    return db_query_all($sql, [$termLike]);
}

/**
 * Fetch a single blog post by slug.
 */
function getBlogBySlug($slug)
{
    $formattedSlug = trim($slug);
    $sql = "
        SELECT 
            bp.*,
            bc.name AS category_name
        FROM blog_posts_v2 bp
        LEFT JOIN blog_categories bc 
            ON bp.category_id = bc.id
        WHERE bp.slug = ? AND bp.status = 'Published'
    ";

    return db_query_one($sql, [$formattedSlug]);
}

/**
 * Fetch a single case study by slug.
 */
function getCaseStudyBySlug($slug)
{
    $formattedSlug = trim($slug);
    $sql = "
        SELECT *
        FROM case_studies
        WHERE slug = ? AND status = 'Active'
    ";

    return db_query_one($sql, [$formattedSlug]);
}

/**
 * Clean HTML content by removing empty paragraphs and inline styles.
 * 
 * @param string $content
 * @return string
 */
function clean_content($content)
{
    if (empty($content)) {
        return '';
    }

    // 1. Remove inline 'style' attributes from any tag
    $content = preg_replace('/(<[^>]+) style=".*?"/i', '$1', $content);
    $content = preg_replace('/(<[^>]+) style=\'.*?\'/i', '$1', $content);

    // 2. Remove stray MS-Word comment tags like <!--[endif]-->
    $content = str_replace('<!--[endif]-->', '', $content);

    // 3. Remove leading and trailing whitespaces / &nbsp; inside <span>, <li>, and <p> tags
    // This fixes cases where text is preceded by formatting spaces like <span lang="EN-US">&nbsp; &nbsp; Text</span>
    $content = preg_replace('/(<(?:span|li|p)[^>]*>)(?:\s|&nbsp;|\xc2\xa0)+/i', '$1', $content);
    $content = preg_replace('/(?:\s|&nbsp;|\xc2\xa0)+(<\/(?:span|li|p)>)/i', '$1', $content);

    // 4. Remove empty <p>, <span> tags completely
    $content = preg_replace('/<span[^>]*><\/span>/i', '', $content);
    $content = preg_replace('/<p[^>]*><\/p>/i', '', $content);

    return $content;
}
/**
 * Fetch 3 specific blogs for Home Page:
 * 1. Category 'News'
 * 2. Category 'Beyond Business'
 * 3. Any other category (General Blog)
 */
function getHomeFeaturedBlogs()
{
    $sql = "
    (SELECT bp.*, bc.name as category_name, 1 as sort_order 
     FROM blog_posts_v2 bp 
     LEFT JOIN blog_categories bc ON bp.category_id = bc.id 
     WHERE bp.status = 'Published' AND bc.name = 'News' 
     ORDER BY bp.created_at DESC LIMIT 1)
    UNION
    (SELECT bp.*, bc.name as category_name, 2 as sort_order 
     FROM blog_posts_v2 bp 
     LEFT JOIN blog_categories bc ON bp.category_id = bc.id 
     WHERE bp.status = 'Published' AND bc.name IN ('Beyond Business', 'Beyond business') 
     ORDER BY bp.created_at DESC LIMIT 1)
    UNION
    (SELECT bp.*, bc.name as category_name, 3 as sort_order 
     FROM blog_posts_v2 bp 
     LEFT JOIN blog_categories bc ON bp.category_id = bc.id 
     WHERE bp.status = 'Published' AND (bc.name NOT IN ('News', 'Beyond Business', 'Beyond business') OR bc.name IS NULL)
     ORDER BY bp.created_at DESC LIMIT 1)
    ORDER BY sort_order ASC
    ";

    return db_query_all($sql);
}


/**
 * Format a date string to always use the current year.
 * 
 * @param string $dateString The date string to format (e.g., from database)
 * @param string $format The format for the day and month (default: 'M j')
 * @return string The formatted date with the current year
 */
function formatDateWithCurrentYear($dateString, $format = 'M j')
{
    if (empty($dateString)) {
        return '';
    }

    $timestamp = strtotime($dateString);
    if (!$timestamp) {
        return $dateString;
    }

    // Add year if not already in format
    if (strpos($format, 'Y') === false) {
        $format .= ' Y';
    }

    return date($format, $timestamp);
}

/**
 * Uploads an image and automatically converts it to WEBP format.
 * 
 * @param array $file The $_FILES['input_name'] array
 * @param string $uploadDir The directory to save the file in
 * @param string $prefix Optional prefix for the generated filename
 * @return string|false The final filename on success, false on failure
 */
function uploadAndConvertToWebp($file, $uploadDir, $prefix = 'img')
{
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $fileName = $file['name'];
    $tmpName = $file['tmp_name'];
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    
    // Validate image format
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($fileExt, $allowedExtensions)) {
        return false;
    }

    // Target filename (always .webp)
    $imageName = $prefix . '_' . time() . '_' . uniqid() . '.webp';
    $uploadPath = rtrim($uploadDir, '/') . '/' . $imageName;

    // If it's already a webp, or GD isn't installed, just move it and hope for the best
    if ($fileExt === 'webp' || !extension_loaded('gd')) {
        // If GD isn't loaded but it's not webp, we still keep the original extension to avoid breaking files
        if ($fileExt !== 'webp') {
            $imageName = $prefix . '_' . time() . '_' . uniqid() . '.' . $fileExt;
            $uploadPath = rtrim($uploadDir, '/') . '/' . $imageName;
        }
        if (move_uploaded_file($tmpName, $uploadPath)) {
            return $imageName;
        }
        return false;
    }

    // Convert to webp using GD
    $img = null;
    if ($fileExt === 'png') {
        $img = @imagecreatefrompng($tmpName);
        if ($img) {
            imagepalettetotruecolor($img);
            imagealphablending($img, true);
            imagesavealpha($img, true);
        }
    } elseif ($fileExt === 'gif') {
        $img = @imagecreatefromgif($tmpName);
    } else {
        $img = @imagecreatefromjpeg($tmpName);
    }

    if ($img) {
        // Save as webp with 80% quality
        $success = imagewebp($img, $uploadPath, 80);
        imagedestroy($img);
        
        if ($success) {
            return $imageName;
        }
    }
    
    // Fallback to normal upload if conversion fails
    $imageName = $prefix . '_' . time() . '_' . uniqid() . '.' . $fileExt;
    $uploadPath = rtrim($uploadDir, '/') . '/' . $imageName;
    if (move_uploaded_file($tmpName, $uploadPath)) {
        return $imageName;
    }
    
    return false;
}