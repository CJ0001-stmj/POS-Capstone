<?php
/**
 * AI Seasonal Promotion Engine
 * -----------------------------
 * Gemini 3.5 Flash reads: (1) a deterministic event calendar
 * (season_calendar.php - dates computed in PHP, never guessed by the
 * model), (2) real near-expiration / slow-selling candidates from the
 * existing detectors, and (3) the same sale-analytics numbers shown on
 * analytics.php - top products by revenue/units/profit, low performers
 * (low units + margin over the last 30 days), category mix, and the
 * month-over-month revenue/profit trend. It suggests which real
 * products fit which upcoming event and whether a percent-off, Buy 1
 * Take 1, or bundle deal fits best - anchoring bestsellers to events
 * and pushing discounts toward stock that analytics shows is actually
 * underperforming.
 *
 * Every product name Gemini returns is matched back against the real
 * active-product list before anything is written - an unmatched name is
 * dropped, never fuzzy-matched or guessed at. No promotion is ever
 * created from a product the model invented.
 */

require_once __DIR__ . '/promotion_engine.php';
require_once __DIR__ . '/season_calendar.php';

// Kept short on purpose - 45 days used to pull in an event like Ber
// Months (Sep 1) from as early as Aug, well before it's an actual
// seasonal lead time, tagging deals with a season/holiday that hasn't
// started yet. 14 days = promo goes out about 2 weeks ahead, the same
// runway a real event sale needs to be worth setting up.
const AI_PROMO_LOOKAHEAD_DAYS = 14;

/**
 * Same product-ranking shape analytics.php shows (revenue, units,
 * profit, all-time), one query reused with a different ORDER BY so the
 * three rankings below always agree with what the admin sees on the
 * Analytics page.
 */
function ai_promo_ranked_products(PDO $pdo, string $orderBy, int $limit = 15): array {
    $sql = "SELECT p.name, SUM(si.quantity) AS units_sold, SUM(si.line_total) AS revenue,
                   (SUM(si.line_total) - SUM(si.quantity * COALESCE(p.cost, 0))) AS profit
            FROM sale_items si
            JOIN sales s ON s.id = si.sale_id AND s.status = 'completed'
            JOIN products p ON p.id = si.product_id
            GROUP BY p.id, p.name
            ORDER BY {$orderBy} DESC LIMIT {$limit}";
    return array_map(
        fn($r) => [
            'name'    => $r['name'],
            'units'   => (int)$r['units_sold'],
            'revenue' => round((float)$r['revenue'], 2),
            'profit'  => round((float)$r['profit'], 2),
        ],
        $pdo->query($sql)->fetchAll()
    );
}

function ai_promo_gather_payload(PDO $pdo): array {
    $events = upcoming_seasonal_events(AI_PROMO_LOOKAHEAD_DAYS);

    $nearExpiration = array_map(
        fn($p) => ['name' => $p['name'], 'stock' => (int)$p['stock_qty'], 'expiry_date' => $p['expiry_date']],
        detect_near_expiration($pdo)
    );
    $slowSelling = array_map(
        fn($p) => ['name' => $p['name'], 'stock' => (int)$p['stock_qty']],
        detect_slow_selling($pdo)
    );

    // ---- same analytics.php numbers, reused so the AI scan agrees with
    // ---- what's actually on the Analytics page, not a separate view of it.
    $topByRevenue = ai_promo_ranked_products($pdo, 'revenue');
    $topByUnits   = ai_promo_ranked_products($pdo, 'units_sold');
    $topByProfit  = ai_promo_ranked_products($pdo, 'profit');

    // Low performers: active products with weak last-30-day units AND
    // thin/negative margin - analytics.php's slow-mover signal, plus the
    // margin analytics.php's product ranking already computes.
    $lowPerformers = $pdo->query(
        "SELECT p.name, p.stock_qty,
                COALESCE(SUM(CASE WHEN s.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN si.quantity ELSE 0 END), 0) AS units_last_30d,
                COALESCE(SUM(CASE WHEN s.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN si.line_total ELSE 0 END), 0)
                    - COALESCE(SUM(CASE WHEN s.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN si.quantity * COALESCE(p.cost, 0) ELSE 0 END), 0)
                    AS profit_last_30d
         FROM products p
         LEFT JOIN sale_items si ON si.product_id = p.id
         LEFT JOIN sales s ON s.id = si.sale_id AND s.status = 'completed'
         WHERE p.is_active = 1
         GROUP BY p.id, p.name, p.stock_qty
         HAVING units_last_30d <= 3
         ORDER BY units_last_30d ASC, profit_last_30d ASC
         LIMIT 15"
    )->fetchAll();

    $categoryMix = $pdo->query(
        "SELECT c.name, COALESCE(SUM(si.line_total), 0) AS revenue
         FROM categories c
         LEFT JOIN products p ON p.category_id = c.id
         LEFT JOIN sale_items si ON si.product_id = p.id
         LEFT JOIN sales s ON s.id = si.sale_id AND s.status = 'completed'
         GROUP BY c.id, c.name
         HAVING revenue > 0
         ORDER BY revenue DESC"
    )->fetchAll();

    // Month-over-month revenue/profit, same comparison as the growth
    // indicator on analytics.php's KPI header.
    $thisMonth = $pdo->query(
        "SELECT COALESCE(SUM(si.line_total), 0) AS revenue,
                COALESCE(SUM(si.line_total) - SUM(si.quantity * COALESCE(p.cost, 0)), 0) AS profit
         FROM sales s JOIN sale_items si ON si.sale_id = s.id
         LEFT JOIN products p ON p.id = si.product_id
         WHERE s.status = 'completed' AND s.created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')"
    )->fetch();
    $lastMonth = $pdo->query(
        "SELECT COALESCE(SUM(si.line_total), 0) AS revenue,
                COALESCE(SUM(si.line_total) - SUM(si.quantity * COALESCE(p.cost, 0)), 0) AS profit
         FROM sales s JOIN sale_items si ON si.sale_id = s.id
         LEFT JOIN products p ON p.id = si.product_id
         WHERE s.status = 'completed'
           AND s.created_at >= DATE_FORMAT(NOW() - INTERVAL 1 MONTH, '%Y-%m-01')
           AND s.created_at < DATE_FORMAT(NOW(), '%Y-%m-01')"
    )->fetch();

    $activeProducts = $pdo->query(
        "SELECT name FROM products WHERE is_active = 1 AND stock_qty > 0 ORDER BY name"
    )->fetchAll(PDO::FETCH_COLUMN);

    return [
        'today'              => (new DateTime())->format('Y-m-d'),
        'upcoming_events'    => $events,
        'near_expiration'    => $nearExpiration,
        'slow_selling'       => $slowSelling,
        'top_by_revenue'     => $topByRevenue,
        'top_by_units'       => $topByUnits,
        'top_by_profit'      => $topByProfit,
        'low_performers'     => array_map(fn($p) => [
            'name'             => $p['name'],
            'stock'            => (int)$p['stock_qty'],
            'units_last_30d'   => (int)$p['units_last_30d'],
            'profit_last_30d'  => round((float)$p['profit_last_30d'], 2),
        ], $lowPerformers),
        'category_mix'       => array_map(fn($c) => ['name' => $c['name'], 'revenue' => round((float)$c['revenue'], 2)], $categoryMix),
        'sales_trend'        => [
            'this_month_revenue' => round((float)$thisMonth['revenue'], 2),
            'this_month_profit'  => round((float)$thisMonth['profit'], 2),
            'last_month_revenue' => round((float)$lastMonth['revenue'], 2),
            'last_month_profit'  => round((float)$lastMonth['profit'], 2),
        ],
        'active_products'    => array_values($activeProducts),
    ];
}

function call_gemini_promo(string $url, string $body, int $timeout = 25): array {
    $curlErr = '';
    $raw = false; $errno = 0; $httpCode = 0; $retryAfter = 0;
    $maxAttempts = 3;
    $backoffs = [500000, 1500000]; // 0.5s, then 1.5s — fallback when Google gives no Retry-After
    for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HEADER         => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        $response  = curl_exec($ch);
        $errno     = curl_errno($ch);
        $curlErr   = curl_error($ch);
        $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerLen = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);

        $raw = $response === false ? false : substr($response, $headerLen);
        $headers = $response === false ? '' : substr($response, 0, $headerLen);
        $retryAfter = 0;
        if (preg_match('/^Retry-After:\s*(\d+)/mi', $headers, $m)) {
            $retryAfter = (int) $m[1];
        }

        if (!$errno && $httpCode < 400) {
            return [$raw, $errno, $httpCode, $curlErr];
        }
        if (($httpCode === 503 || $httpCode === 429 || $httpCode === 0) && $attempt < $maxAttempts - 1) {
            usleep($retryAfter > 0 ? $retryAfter * 1000000 : ($backoffs[$attempt] ?? 1500000));
            continue;
        }
        return [$raw, $errno, $httpCode, $curlErr];
    }
    return [$raw, $errno, $httpCode, $curlErr];
}

/**
 * Full round trip: gather real data -> ask Gemini -> validate -> write
 * real promotion rows. Returns a summary for the UI.
 *
 * @throws RuntimeException on missing key, Gemini error, or unparsable
 *         response - the caller (promotions_api.php) turns this into
 *         the same JSON error shape the other endpoints use.
 */
function apply_ai_seasonal_promotions(PDO $pdo): array {
    require_once __DIR__ . '/../env-loader.php';
    $apiKey = getenv('GEMINI_API_KEY') ?: '';
    if ($apiKey === '') {
        throw new RuntimeException('GEMINI_API_KEY is not configured on the server.');
    }
    $model = getenv('GEMINI_MODEL') ?: 'gemini-3.5-flash';
    $url   = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

    $payload = ai_promo_gather_payload($pdo);

    if (empty($payload['upcoming_events']) && empty($payload['near_expiration']) && empty($payload['slow_selling'])) {
        return [
            'events' => [], 'clearance' => [], 'created' => 0, 'skipped' => 0,
            'note' => 'Nothing to act on right now - no event within ' . AI_PROMO_LOOKAHEAD_DAYS . ' days, no near-expiration or slow-selling stock.',
        ];
    }

    $prompt = <<<'PROMPT'
You are a promotions planner for a small Filipino retail store. Today's
date, the upcoming-event calendar, and every product list below are
confirmed and accurate - do not question or recompute the dates.

{$this_json}

Based ONLY on this data, respond with STRICT JSON (no markdown fences, no
commentary outside the JSON) matching exactly this shape:

{
  "event_suggestions": [
    {
      "event": "must exactly match a name in upcoming_events",
      "summary": "1 sentence on why this event fits this store's customers",
      "deals": [
        {
          "promo_type": "percent | buy1take1 | bundle",
          "products": ["exact name(s) copied from active_products, top_by_revenue, top_by_units, top_by_profit, low_performers, near_expiration, or slow_selling"],
          "percent": 20,
          "buy_qty": 1,
          "get_qty": 1,
          "get_discount_percent": 100,
          "bundle_price": 149,
          "reason_tag": "seasonal_event | near_expiration | slow_selling",
          "note": "short reason tying the deal to the event and/or clearing stock"
        }
      ]
    }
  ],
  "clearance_deals": [
    {
      "promo_type": "percent | buy1take1 | bundle",
      "products": ["exact name(s) from near_expiration or slow_selling"],
      "percent": 20,
      "buy_qty": 1,
      "get_qty": 1,
      "get_discount_percent": 100,
      "bundle_price": 149,
      "reason_tag": "near_expiration | slow_selling",
      "note": "short reason"
    }
  ]
}

Rules:
- Never invent a product name. Every string in "products" must be copied
  character-for-character from active_products, top_by_revenue,
  top_by_units, top_by_profit, low_performers, near_expiration, or
  slow_selling above.
- Every deal's "products" must include at least one name that also
  appears in top_by_revenue, top_by_units, top_by_profit,
  low_performers, near_expiration, or slow_selling - active_products is
  only for filling out a bundle/pairing alongside one of those, never
  the sole basis for a deal. A deal built only from active_products
  names with no analytics backing is dropped silently, so don't bother
  proposing one.
- Only include the fields relevant to the chosen promo_type: "percent"
  for percent, "buy_qty"/"get_qty"/"get_discount_percent" for
  buy1take1, "bundle_price" for bundle. Omit the rest.
- Use top_by_revenue/top_by_units/top_by_profit to pick which real
  bestsellers anchor each event - a proven seller draws people in for a
  seasonal deal, so prefer a small percent-off on these over guessing.
- Prioritize low_performers, near_expiration, and slow_selling products
  for buy1take1 or bundle deals tied to an event whose tags plausibly
  fit them - that clears stock analytics shows is actually
  underperforming and gives the event a concrete reason to run.
- Only suggest deals for events actually listed in upcoming_events -
  never add an event that isn't there.
- Use sales_trend (this month vs last month revenue/profit) and
  category_mix only as context for how aggressive to be - a down month
  or a category losing share is a reason to lean toward bigger, more
  urgent deals on that category's low_performers, not a product pick by
  itself.
- "clearance_deals" is for low_performers/near_expiration/slow_selling
  stock that does not fit any upcoming event - keep these separate from
  event_suggestions.
- Keep numbers reasonable: percent 10-50, get_discount_percent typically
  100 (free) or 50, bundle_price below the sum of the items' usual prices.
- If nothing sensible fits an event, omit that event entirely rather
  than forcing a deal.
PROMPT;
    $prompt = str_replace('{$this_json}', json_encode($payload, JSON_UNESCAPED_UNICODE), $prompt);

    $body = json_encode([
        'contents'         => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
        'generationConfig' => ['temperature' => 0.4, 'responseMimeType' => 'application/json'],
    ]);

    [$raw, $errno, $httpCode, $curlErr] = call_gemini_promo($url . '?key=' . urlencode($apiKey), $body);

    if ($errno || $httpCode >= 400 || $raw === false) {
        error_log('Gemini promo-ai error (HTTP ' . $httpCode . ', curl errno ' . $errno . ' ' . $curlErr . '): ' . $raw);
        if ($httpCode === 503) {
            throw new RuntimeException('Gemini is overloaded right now (HTTP 503). Please try the scan again in a bit.');
        }
        if ($httpCode === 429) {
            throw new RuntimeException('Gemini rate limit / quota hit (HTTP 429). Check your quota in Google AI Studio, or wait a bit before scanning again.');
        }
        throw new RuntimeException(
            $httpCode > 0
                ? "Gemini request failed (HTTP {$httpCode})."
                : 'Gemini request failed (connection error' . ($curlErr ? ": {$curlErr}" : '') . ').'
        );
    }

    $decoded = json_decode($raw, true);
    $text    = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? null;
    if (!$text) {
        throw new RuntimeException('Gemini returned no content.');
    }

    $suggestions = json_decode($text, true);
    if (!is_array($suggestions)) {
        throw new RuntimeException('Could not parse Gemini response.');
    }

    $analyticsBackedNames = array_merge(
        array_column($payload['top_by_revenue'], 'name'),
        array_column($payload['top_by_units'], 'name'),
        array_column($payload['top_by_profit'], 'name'),
        array_column($payload['low_performers'], 'name'),
        array_column($payload['near_expiration'], 'name'),
        array_column($payload['slow_selling'], 'name')
    );

    return ai_promo_write_suggestions($pdo, $suggestions, $payload['active_products'], $analyticsBackedNames);
}

/**
 * Validates every product name against $validNames and writes one
 * promotions row (+ promotion_products links) per deal that has at
 * least one matched product. Unmatched names are dropped and counted
 * in "skipped" - never guessed at or partially matched.
 *
 * $analyticsBackedNames is the union of every real analytics.php-driven
 * list (top sellers by revenue/units/profit, low performers,
 * near-expiration, slow-selling) - a deal only gets written if at
 * least one of its matched products actually shows up in that real
 * data. Without this, Gemini could anchor a "Ber Months / Christmas"
 * (or any) event promo on a product it just picked from the plain
 * active-product list with zero sales performance behind it, which
 * writes a seasonal_event/ai_generated row that then looks like a
 * data-driven promotion in the Promotions table and skews reporting -
 * exactly the "not based on real analytics data" gap being fixed here.
 */
function ai_promo_write_suggestions(PDO $pdo, array $suggestions, array $validNames, array $analyticsBackedNames): array {
    $validSet = [];
    foreach ($validNames as $n) {
        $validSet[mb_strtolower(trim($n))] = $n;
    }

    $backedSet = [];
    foreach ($analyticsBackedNames as $n) {
        $backedSet[mb_strtolower(trim((string)$n))] = true;
    }

    $rows = $pdo->query("SELECT id, name FROM products WHERE is_active = 1")->fetchAll();
    $nameToId = [];
    foreach ($rows as $r) {
        $nameToId[mb_strtolower(trim($r['name']))] = (int)$r['id'];
    }

    $created = 0;
    $skippedProducts = 0;
    $skippedUngrounded = 0;
    $eventsOut = [];
    $clearanceOut = [];

    $insertDeal = function (array $deal, ?string $eventName) use ($pdo, $validSet, $backedSet, $nameToId, &$created, &$skippedProducts, &$skippedUngrounded) {
        $names = $deal['products'] ?? [];
        if (!is_array($names) || empty($names)) {
            return null;
        }

        $matchedIds = [];
        $matchedNames = [];
        $hasAnalyticsBacking = false;
        foreach ($names as $n) {
            $key = mb_strtolower(trim((string)$n));
            if (isset($validSet[$key]) && isset($nameToId[$key])) {
                $matchedIds[] = $nameToId[$key];
                $matchedNames[] = $validSet[$key];
                if (isset($backedSet[$key])) {
                    $hasAnalyticsBacking = true;
                }
            } else {
                $skippedProducts++;
            }
        }
        if (empty($matchedIds)) {
            return null;
        }
        // Every deal must have at least one product with real sales-data
        // backing - a match against active_products alone (existence
        // only) isn't enough grounding to write a promotion from.
        if (!$hasAnalyticsBacking) {
            $skippedUngrounded += count($matchedIds);
            return null;
        }

        $promoType = in_array($deal['promo_type'] ?? '', ['percent', 'buy1take1', 'bundle'], true) ? $deal['promo_type'] : 'percent';
        $reasonTag = in_array($deal['reason_tag'] ?? '', ['seasonal_event', 'near_expiration', 'slow_selling'], true) ? $deal['reason_tag'] : 'seasonal_event';

        $percent = 0.0;
        $buyQty = 1;
        $getQty = 0;
        $getDiscountPercent = 100.0;
        $bundlePrice = null;

        if ($promoType === 'percent') {
            $percent = max(0.0, min(90.0, (float)($deal['percent'] ?? 15)));
        } elseif ($promoType === 'buy1take1') {
            $buyQty = max(1, (int)($deal['buy_qty'] ?? 1));
            $getQty = max(1, (int)($deal['get_qty'] ?? 1));
            $getDiscountPercent = max(0.0, min(100.0, (float)($deal['get_discount_percent'] ?? 100)));
        } elseif ($promoType === 'bundle') {
            $bundlePrice = isset($deal['bundle_price']) ? max(0.0, (float)$deal['bundle_price']) : null;
            if ($bundlePrice === null) {
                return null; // bundle needs a real price, never invent one
            }
        }

        $label = $eventName ?: 'Clearance Deal';
        $name = $label . ' — ' . implode(' + ', array_slice($matchedNames, 0, 3));
        $notes = trim((string)($deal['note'] ?? ''));

        // Dedup: kill any active AI-made promo already sitting on one of
        // these same products before writing the new one. Without this,
        // every rescan just piles another row on top - same product ends
        // up with 2-3 overlapping "Clearance Deal" promos in the table
        // (buy1take1 AND 30% AND 25%, all active at once).
        $ph = implode(',', array_fill(0, count($matchedIds), '?'));
        $old = $pdo->prepare(
            "SELECT DISTINCT promo.id
             FROM promotions promo
             JOIN promotion_products pp ON pp.promotion_id = promo.id
             WHERE promo.ai_generated = 1 AND promo.is_active = 1
               AND pp.product_id IN ($ph)"
        );
        $old->execute($matchedIds);
        $oldIds = $old->fetchAll(PDO::FETCH_COLUMN);
        if ($oldIds) {
            $offPh = implode(',', array_fill(0, count($oldIds), '?'));
            $pdo->prepare("UPDATE promotions SET is_active = 0 WHERE id IN ($offPh)")->execute($oldIds);
            $pdo->prepare("DELETE FROM promotion_products WHERE promotion_id IN ($offPh)")->execute($oldIds);
        }

        $ins = $pdo->prepare(
            "INSERT INTO promotions
                (name, scope, reason, auto_generated, ai_generated, promo_type,
                 discount_percent, buy_qty, get_qty, get_discount_percent, bundle_price,
                 notes, event_name, is_active)
             VALUES
                (:name, 'product', :reason, 1, 1, :promo_type,
                 :percent, :buy_qty, :get_qty, :get_discount_percent, :bundle_price,
                 :notes, :event_name, 1)"
        );
        $ins->execute([
            'name'                 => $name,
            'reason'               => $reasonTag,
            'promo_type'           => $promoType,
            'percent'              => $percent,
            'buy_qty'              => $buyQty,
            'get_qty'              => $getQty,
            'get_discount_percent' => $getDiscountPercent,
            'bundle_price'         => $bundlePrice,
            'notes'                => $notes,
            'event_name'           => $eventName,
        ]);
        $promoId = (int)$pdo->lastInsertId();

        $link = $pdo->prepare("INSERT IGNORE INTO promotion_products (promotion_id, product_id) VALUES (:p, :prod)");
        foreach ($matchedIds as $pid) {
            $link->execute(['p' => $promoId, 'prod' => $pid]);
        }

        $created++;
        return ['id' => $promoId, 'name' => $name, 'promo_type' => $promoType, 'products' => $matchedNames];
    };

    foreach ($suggestions['event_suggestions'] ?? [] as $ev) {
        $eventName = trim((string)($ev['event'] ?? ''));
        if ($eventName === '') {
            continue;
        }
        $dealsOut = [];
        foreach ($ev['deals'] ?? [] as $deal) {
            $r = $insertDeal($deal, $eventName);
            if ($r) {
                $dealsOut[] = $r;
            }
        }
        if ($dealsOut) {
            $eventsOut[] = ['event' => $eventName, 'summary' => $ev['summary'] ?? '', 'deals' => $dealsOut];
        }
    }

    foreach ($suggestions['clearance_deals'] ?? [] as $deal) {
        $r = $insertDeal($deal, null);
        if ($r) {
            $clearanceOut[] = $r;
        }
    }

    return [
        'events'             => $eventsOut,
        'clearance'          => $clearanceOut,
        'created'            => $created,
        'skipped'            => $skippedProducts,
        'skipped_ungrounded' => $skippedUngrounded,
    ];
}