<?php
/**
 * Deterministic seasonal-event calendar.
 * Dates are computed here in plain PHP - never left to the AI model -
 * so "which event is coming up and when" is always exactly right.
 * Gemini's job (in promotion_ai_engine.php) is only to match real
 * products against these confirmed dates, not to invent the calendar.
 *
 * TODO: set your store's actual opening date below (STORE_ANNIVERSARY
 * month/day) - currently a placeholder (Aug 1).
 */

const STORE_ANNIVERSARY_MONTH = 8;
const STORE_ANNIVERSARY_DAY   = 1;

const PH_SEASONAL_EVENTS = [
    ['name' => 'New Year',                          'type' => 'fixed',       'month' => 1,  'day' => 1,                          'tags' => ['party', 'snacks', 'drinks', 'noodles']],
    ["name" => "Valentine's Day",                    'type' => 'fixed',       'month' => 2,  'day' => 14,                         'tags' => ['chocolate', 'sweet', 'drinks', 'snacks', 'gift']],
    ['name' => 'Summer Season',                      'type' => 'fixed',       'month' => 3,  'day' => 1,                          'tags' => ['cold drinks', 'ice cream', 'snacks']],
    ["name" => "Mother's Day",                        'type' => 'nth_weekday', 'month' => 5,  'weekday' => 0, 'nth' => 2,          'tags' => ['snacks', 'sweet', 'gift']],
    ['name' => 'Store Anniversary',                  'type' => 'fixed',       'month' => STORE_ANNIVERSARY_MONTH, 'day' => STORE_ANNIVERSARY_DAY, 'tags' => ['bestseller', 'storewide', 'gift']],
    ["name" => "Father's Day",                        'type' => 'nth_weekday', 'month' => 6,  'weekday' => 0, 'nth' => 3,          'tags' => ['snacks', 'drinks']],
    ['name' => 'Back to School',                     'type' => 'fixed',       'month' => 6,  'day' => 1,                          'tags' => ['snacks', 'instant food', 'drinks']],
    ['name' => 'Ber Months / Christmas Season Start', 'type' => 'fixed',       'month' => 9,  'day' => 1,                          'tags' => ['snacks', 'instant food', 'drinks', 'holiday']],
    ["name" => "Undas (All Saints')",                 'type' => 'fixed',       'month' => 11, 'day' => 1,                          'tags' => ['snacks', 'instant food', 'drinks']],
    ['name' => 'Christmas Day',                       'type' => 'fixed',       'month' => 12, 'day' => 25,                         'tags' => ['snacks', 'drinks', 'holiday', 'gift']],
    ["name" => "New Year's Eve / Media Noche",        'type' => 'fixed',       'month' => 12, 'day' => 31,                         'tags' => ['party', 'noodles', 'drinks', 'snacks']],
];

function nth_weekday_of_month(int $year, int $month, int $weekday, int $nth): DateTime {
    // weekday: 0=Sunday..6=Saturday (matches DateTime::format('w'))
    $d = new DateTime(sprintf('%d-%02d-01', $year, $month));
    $firstWeekday = (int)$d->format('w');
    $offset = ($weekday - $firstWeekday + 7) % 7;
    $day = 1 + $offset + ($nth - 1) * 7;
    return new DateTime(sprintf('%d-%02d-%02d', $year, $month, $day));
}

function next_occurrence(array $event, DateTime $from): DateTime {
    $year = (int)$from->format('Y');
    if ($event['type'] === 'nth_weekday') {
        $occ = nth_weekday_of_month($year, $event['month'], $event['weekday'], $event['nth']);
        if ($occ < $from) {
            $occ = nth_weekday_of_month($year + 1, $event['month'], $event['weekday'], $event['nth']);
        }
        return $occ;
    }
    $occ = new DateTime(sprintf('%d-%02d-%02d', $year, $event['month'], $event['day']));
    if ($occ < $from) {
        $occ = new DateTime(sprintf('%d-%02d-%02d', $year + 1, $event['month'], $event['day']));
    }
    return $occ;
}

/**
 * Events landing within $withinDays of $from (default: now), soonest first.
 */
function upcoming_seasonal_events(int $withinDays = 30, ?DateTime $from = null): array {
    $from = $from ? clone $from : new DateTime();
    $from->setTime(0, 0, 0);
    $out = [];
    foreach (PH_SEASONAL_EVENTS as $event) {
        $occ = next_occurrence($event, $from);
        $daysUntil = (int)$from->diff($occ)->format('%r%a');
        if ($daysUntil >= 0 && $daysUntil <= $withinDays) {
            $out[] = [
                'name'       => $event['name'],
                'date'       => $occ->format('M j, Y'),
                'days_until' => $daysUntil,
                'tags'       => $event['tags'],
            ];
        }
    }
    usort($out, fn($a, $b) => $a['days_until'] <=> $b['days_until']);
    return $out;
}
