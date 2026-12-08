<?php
// Provider console → Sales dashboard, and the tracked links / optional open pixel in outreach emails.

function super_sales(): void
{
    require_super();
    [$from, $to, $group, $preset] = sales_range();
    $d = sales_dashboard($from, $to, $group);
    [$start, $end] = sales_utc_bounds($from, $to);
    $web = traffic_report($start, $end);
    $visits = array_fill_keys(array_keys($d['buckets']), 0);
    foreach (rows('SELECT vid, MIN(at) AS at FROM site_visits WHERE at >= ? AND at < ? GROUP BY vid', [$start, $end]) as $r) {
        [$k] = sales_bucket($r['at'], $group);
        if (isset($visits[$k])) {
            $visits[$k]++;
        }
    }
    $hot = sales_hot_leads(7, 50);
    view('platform/super_sales', compact('from', 'to', 'group', 'preset', 'd', 'web', 'visits', 'hot'), 'platform');
}

/** /r?t=<token>&s=<step>&to=<signup|demo|home>: counts the click, then opens the page. */
function platform_track_click(): void
{
    $token = (string) input('t');
    $to = in_array(input('to'), ['signup', 'demo', 'home', 'hello', 'video'], true) ? (string) input('to') : 'home';
    $p = preg_match('/^[a-f0-9]{32}$/', $token) ? row('SELECT * FROM prospects WHERE token = ?', [$token]) : null;
    if ($p && empty($_SESSION['super'])) { // your own clicks in a preview do not count
        $step = max(1, min(3, (int) input('s')));
        $sentAt = val("SELECT MAX(at) FROM prospect_events WHERE prospect_id = ? AND type = 'sent' AND step = ?", [$p['id'], $step]);
        if (!sales_is_bot($sentAt ? (string) $sentAt : null)) {
            prospect_event((int) $p['id'], 'clicked', $step, $to);
            // Remember them: a sign-up or demo request later, even from another address, is credited to this prospect
            $opt = ['expires' => time() + 90 * 86400, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax'];
            setcookie('cio_p', $token, $opt);
            if (!isset($_COOKIE['cio_src'])) {
                setcookie('cio_src', 'outreach', $opt);
            }
        }
    }
    redirect(prospect_link_target($to, $p));
}

/** /o?t=<token>&s=<step>: 1×1 image for the optional open count. */
function platform_track_open(): void
{
    $token = (string) input('t');
    if (setting('outreach_track_opens', '0') === '1' && preg_match('/^[a-f0-9]{32}$/', $token) && empty($_SESSION['super'])
        && ($id = val('SELECT id FROM prospects WHERE token = ?', [$token]))) {
        $step = max(1, min(3, (int) input('s')));
        if (!val("SELECT 1 FROM prospect_events WHERE prospect_id = ? AND type = 'opened' AND step = ? LIMIT 1", [$id, $step])) {
            prospect_event((int) $id, 'opened', $step);
        }
    }
    header('Content-Type: image/gif');
    header('Cache-Control: no-store, max-age=0');
    echo base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
    exit;
}

/** What each clickable number on the dashboard lists. */
const SALES_LISTS = [
    'found' => 'Prospects found', 'emails' => 'Emails sent', 'emailed' => 'Prospects emailed', 'delivered' => 'Delivered (emailed, not bounced)',
    'bounced' => 'Bounced', 'opened' => 'Opened (estimate)', 'clicked' => 'Clicked a link', 'replied' => 'Replied', 'interested' => 'Interested (replied, demo or sign-up)',
    'demo' => 'Booked a demo', 'signed_up' => 'Signed up', 'unsubscribed' => 'Unsubscribed',
    'visits' => 'Website visits', 'web_demos' => 'Demo requests (all sources)', 'web_signups' => 'Sign-ups (all sources)', 'paying' => 'Paying customers from outreach',
    'subscribers' => 'Checklist sign-ups (email list)',
];

/** /super/sales/list?m=<metric>&range…: the records behind a number on the dashboard, with CSV export. */
function super_sales_list(): void
{
    require_super();
    [$from, $to, $group, $preset] = sales_range();
    [$start, $end] = sales_utc_bounds($from, $to);
    $m = isset(SALES_LISTS[(string) input('m')]) ? (string) input('m') : 'emailed';
    $kind = isset(PROSPECT_KINDS[(string) input('kind')]) ? (string) input('kind') : '';
    $state = preg_match('/^[A-Z]{2}$/', (string) input('state')) ? (string) input('state') : (input('state') === '-' ? '-' : '');
    $source = traffic_tag(input('source')) ?? '';
    $filter = '';
    $fp = [];
    if ($kind !== '') {
        $filter .= ' AND p.kind = ?';
        $fp[] = $kind;
    }
    if ($state !== '') {
        $filter .= $state === '-' ? " AND (p.state IS NULL OR p.state = '')" : ' AND p.state = ?';
        if ($state !== '-') {
            $fp[] = $state;
        }
    }
    $cols = [];
    $rows = [];
    $pcols = ['when' => 'When', 'org' => 'Organization', 'type' => 'Type', 'where' => 'City / state', 'email' => 'Email', 'phone' => 'Phone', 'detail' => 'Detail', 'now' => 'Status now'];
    $prow = fn(array $r, string $detail = '') => ['when' => $r['at'], 'org' => $r['org'], 'type' => PROSPECT_KINDS[$r['kind']] ?? $r['kind'],
        'where' => trim(($r['city'] ?? '') . ($r['state'] ? ', ' . $r['state'] : ''), ', '), 'email' => $r['email'], 'phone' => (string) $r['phone'],
        'detail' => $detail, 'now' => PROSPECT_STATUSES[$r['status']] ?? $r['status'], '_id' => (int) $r['id']];
    $stepName = fn($s) => ['', 'Email 1', 'Follow-up', 'Last note'][(int) $s] ?? '';
    if (in_array($m, ['found', 'emails', 'bounced', 'opened', 'clicked', 'replied', 'demo', 'signed_up', 'unsubscribed'], true)) {
        $type = $m === 'emails' ? 'sent' : $m;
        $people = $m !== 'emails'; // one row per person, except "emails sent"
        $sql = $people
            ? "SELECT p.*, MAX(e.at) AS at, COUNT(*) AS n, GROUP_CONCAT(DISTINCT e.detail) AS details, MAX(e.step) AS step FROM prospect_events e JOIN prospects p ON p.id = e.prospect_id
               WHERE e.type = ? AND e.at >= ? AND e.at < ? $filter GROUP BY p.id ORDER BY at DESC LIMIT 2000"
            : "SELECT p.*, e.at, e.step FROM prospect_events e JOIN prospects p ON p.id = e.prospect_id WHERE e.type = ? AND e.at >= ? AND e.at < ? $filter ORDER BY e.at DESC LIMIT 2000";
        $notes = [];
        if (in_array($m, ['bounced', 'replied'], true)) {
            foreach (rows("SELECT prospect_id, outcome_note FROM prospect_sends WHERE outcome = ?", [$m]) as $s) {
                $notes[(int) $s['prospect_id']] = (string) $s['outcome_note'];
            }
        }
        foreach (rows($sql, array_merge([$type, $start, $end], $fp)) as $r) {
            $detail = match ($m) {
                'emails' => $stepName($r['step']),
                'clicked' => 'Looked at: ' . implode(', ', array_map(fn($x) => ['signup' => 'trial sign-up', 'demo' => 'demo page', 'home' => 'website', 'video' => 'demo video', 'hello' => 'call-back page'][$x] ?? $x, array_filter(explode(',', (string) $r['details'])))) . ((int) $r['n'] > 1 ? ' · ' . (int) $r['n'] . ' clicks' : ''),
                'opened' => 'Opened ' . $stepName($r['step']),
                'found' => 'Added by ' . $r['added_by'],
                default => $notes[(int) $r['id']] ?? '',
            };
            $rows[] = $prow($r, $m === 'clicked' && $detail === 'Looked at: ' ? 'Clicked' : $detail);
        }
        $cols = $pcols;
    } elseif (in_array($m, ['emailed', 'delivered', 'interested'], true)) {
        $types = $m === 'interested' ? "('replied','demo','signed_up')" : "('sent')";
        $list = rows("SELECT p.*, MAX(e.at) AS at, MAX(e.step) AS step FROM prospect_events e JOIN prospects p ON p.id = e.prospect_id
                      WHERE e.type IN $types AND e.at >= ? AND e.at < ? $filter GROUP BY p.id ORDER BY at DESC LIMIT 2000", array_merge([$start, $end], $fp));
        foreach ($list as $r) {
            if ($m === 'delivered' && $r['status'] === 'bounced') {
                continue;
            }
            $rows[] = $prow($r, $m === 'interested' ? '' : 'Last: ' . $stepName($r['step']));
        }
        $cols = $pcols;
    } elseif ($m === 'visits') {
        $sq = $source !== '' ? ' AND source = ?' : '';
        foreach (rows("SELECT vid, MIN(at) AS at, COUNT(*) AS views, SUBSTRING_INDEX(GROUP_CONCAT(path ORDER BY at SEPARATOR ' → '), ' → ', 8) AS pages, MAX(source) AS source,
                       MAX(ref_host) AS ref, MAX(device) AS device FROM site_visits WHERE at >= ? AND at < ? $sq GROUP BY vid ORDER BY at DESC LIMIT 2000",
                       array_merge([$start, $end], $source !== '' ? [$source] : [])) as $r) {
            $rows[] = ['when' => $r['at'], 'source' => $r['source'], 'ref' => (string) $r['ref'], 'pages' => $r['pages'], 'views' => (int) $r['views'], 'device' => $r['device']];
        }
        $cols = ['when' => 'When', 'source' => 'Source', 'ref' => 'Came from site', 'pages' => 'Pages viewed', 'views' => 'Page views', 'device' => 'Device'];
    } elseif ($m === 'subscribers') {
        $sq = $source !== '' ? " AND COALESCE(source, 'direct') = ?" : '';
        foreach (rows("SELECT * FROM subscribers WHERE created_at >= ? AND created_at < ? $sq ORDER BY created_at DESC LIMIT 2000", array_merge([$start, $end], $source !== '' ? [$source] : [])) as $r) {
            $rows[] = ['when' => $r['created_at'], 'email' => $r['email'], 'type' => CHECKLISTS[$r['kind']]['title'] ?? $r['kind'], 'source' => $r['source'] ?: 'direct',
                'now' => $r['unsubscribed_at'] ? 'Unsubscribed' : ($r['signed_up_at'] ? 'Signed up' : ((int) $r['followup_sent'] ? 'Follow-up sent' : ((int) $r['welcome_sent'] ? 'Checklist sent' : 'Waiting to send')))];
        }
        $cols = ['when' => 'When', 'email' => 'Email', 'type' => 'Checklist', 'source' => 'Source', 'now' => 'Status now'];
    } elseif ($m === 'web_demos') {
        $sq = $source !== '' ? " AND COALESCE(source, 'direct') = ?" : '';
        foreach (rows("SELECT * FROM leads WHERE created_at >= ? AND created_at < ? $sq ORDER BY created_at DESC LIMIT 2000", array_merge([$start, $end], $source !== '' ? [$source] : [])) as $r) {
            $rows[] = ['when' => $r['created_at'], 'name' => $r['name'], 'org' => (string) $r['company'], 'email' => $r['email'], 'phone' => (string) $r['phone'], 'source' => $r['source'] ?: 'direct', 'now' => $r['status']];
        }
        $cols = ['when' => 'When', 'name' => 'Name', 'org' => 'Organization', 'email' => 'Email', 'phone' => 'Phone', 'source' => 'Source', 'now' => 'Status'];
    } else { // web_signups, paying
        $where = $m === 'paying'
            ? "status = 'active' AND (source = 'outreach' OR id IN (SELECT u.tenant_id FROM users u JOIN prospects p ON p.email = u.email WHERE u.role = 'owner'))"
            : 'created_at >= ? AND created_at < ?' . ($source !== '' ? " AND COALESCE(source, 'direct') = ?" : '');
        $par = $m === 'paying' ? [] : array_merge([$start, $end], $source !== '' ? [$source] : []);
        foreach (rows("SELECT * FROM tenants WHERE deleted_at IS NULL AND slug <> ? AND $where ORDER BY created_at DESC LIMIT 2000", array_merge([DEMO_SLUG], $par)) as $r) {
            $rows[] = ['when' => $r['created_at'], 'org' => $r['name'], 'type' => industry($r['industry'])['name'] ?? $r['industry'], 'plan' => $r['plan'], 'source' => $r['source'] ?: 'direct', 'now' => billing_state($r)];
        }
        $cols = ['when' => 'Signed up', 'org' => 'Organization', 'type' => 'Industry', 'plan' => 'Plan', 'source' => 'Source', 'now' => 'Status now'];
    }
    $local = fn($utc) => (new DateTime((string) $utc, new DateTimeZone('UTC')))->setTimezone(outreach_tz())->format('M j, Y g:i A');
    foreach ($rows as &$r) {
        $r['when'] = $local($r['when']);
    }
    unset($r);
    $title = SALES_LISTS[$m] . ($kind !== '' ? ' · ' . PROSPECT_KINDS[$kind] : '') . ($state !== '' ? ' · ' . ($state === '-' ? 'no state' : $state) : '') . ($source !== '' ? ' · source: ' . $source : '');
    if (input('export') === 'csv') {
        $out = [array_values($cols)];
        foreach ($rows as $r) {
            $out[] = array_map(fn($k) => $r[$k] ?? '', array_keys($cols));
        }
        send_download('clockinout-' . $m . '-' . $from . '-to-' . $to . '.csv', 'text/csv; charset=utf-8', csv_string($out));
    }
    view('platform/super_sales_list', compact('from', 'to', 'group', 'preset', 'm', 'title', 'cols', 'rows', 'kind', 'state', 'source'), 'platform');
}

/**
 * /hello?t=<prospect token>: the call-back page linked from the plain outreach email. Two fields (name, phone,
 * best time), prefilled from what we know. Saves a lead (source outreach), marks the prospect "Booked demo"
 * and alerts you; also offers the free trial straight away.
 */
function platform_hello(): void
{
    $token = (string) input('t');
    $p = preg_match('/^[a-f0-9]{32}$/', $token) ? row('SELECT * FROM prospects WHERE token = ?', [$token]) : null;
    $times = ['morning' => 'Morning (9–12)', 'midday' => 'Around noon', 'afternoon' => 'Afternoon (1–5)', 'any' => 'Any time'];
    $old = ['name' => (string) ($p['first_name'] ?? ''), 'phone' => (string) ($p['phone'] ?? ''), 'email' => (string) ($p['email'] ?? ''), 'company' => (string) ($p['org'] ?? ''), 'time' => 'any'];
    $errors = [];
    $sent = false;
    if (is_post()) {
        $d = [
            'name'    => mb_substr(trim((string) input('name')), 0, 120),
            'phone'   => mb_substr(preg_replace('/[^0-9+().\- ]/', '', (string) input('phone')), 0, 40),
            'email'   => strtolower(mb_substr(trim((string) input('email')), 0, 190)),
            'company' => mb_substr(trim((string) input('company')), 0, 160),
            'time'    => isset($times[(string) input('time')]) ? (string) input('time') : 'any',
        ];
        if ($d['name'] === '') {
            $errors['name'] = 'Please enter your name.';
        }
        if (strlen(preg_replace('/\D/', '', $d['phone'])) < 7) {
            $errors['phone'] = 'Please enter a phone number.';
        }
        if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please check the email address.';
        }
        if ($d['company'] === '') {
            $errors['company'] = 'Please enter your organization.';
        }
        if (!$errors && (int) val('SELECT COUNT(*) FROM leads WHERE ip = ? AND created_at > ?', [client_ip(), gmdate('Y-m-d H:i:s', time() - 3600)]) >= 5) {
            $errors['form'] = 'Too many requests from your network. Please try again later or email us.';
        }
        if (!$errors && (string) input('website') === '') { // hidden field: only bots fill it in
            $industry = $p ? (prospect_pitch((string) $p['kind'])['industry'] ?? '') : '';
            $lead = ['name' => $d['name'], 'email' => $d['email'] ?: ($p['email'] ?? ''), 'company' => $d['company'], 'phone' => $d['phone'],
                'industry' => $industry, 'employees' => '', 'message' => 'Call-back request · best time: ' . $times[$d['time']] . ($p ? ' · from outreach email ' . strtoupper((string) $p['variant']) : '')];
            $id = insert('leads', $lead + ['status' => 'new', 'ip' => client_ip(), 'source' => 'outreach', 'created_at' => gmdate('Y-m-d H:i:s')]);
            if ($at && $eventId === '' && meet_calendar() !== null) { // Outlook not reachable: a meeting request (Accept adds it) to your calendar mailbox
        $ics[0] = call_ics($slot, 'Call: ' . $lead['company'] . ' — ' . $d['name'], ($join !== '' ? 'Zoom: ' . $join . "\n" : '') . 'Phone: ' . $d['phone']
            . ($d['email'] !== '' ? ' · ' . $d['email'] : '') . ($d['message'] !== '' ? "\n\n" . $d['message'] : ''), 'call-' . $id, $join, (string) meet_calendar());
    }
    $ok = lead_notify($lead + ['source' => 'outreach (call-back)']);
            update('leads', ['emailed' => $ok ? 1 : 0], 'id = ?', [$id]);
            if ($p && in_array($p['status'], ['new', 'active', 'done', 'replied'], true)) {
                update('prospects', ['status' => 'demo', 'next_at' => null], 'id = ?', [$p['id']]);
                prospect_event((int) $p['id'], 'demo');
            }
            if ($lead['email'] !== '') {
                prospect_converted($lead['email'], 'demo');
            }
            $GLOBALS['audit_system'] = true;
            audit('Call-back request', $d['company'] . ' — ' . $d['name'], true, 'best time ' . $times[$d['time']]);
            $sent = true;
        }
        $old = $d;
    }
    view('platform/hello', ['old' => $old, 'errors' => $errors, 'sent' => $sent, 'times' => $times, 'p' => $p, 'token' => $p ? $token : '',
        'metaTitle' => 'Quick call | ' . cfg('app_name'), 'metaDesc' => 'Tell us when to call: a 10-minute look at ClockInOut with your own people.'], 'platform');
}

/** GET /talk/slots: open call times for the chat's time picker (UTC, ISO 8601). */
function platform_talk_slots(): void
{
    json_out(['ok' => true, 'slots' => array_map(fn($t) => str_replace(' ', 'T', $t) . 'Z', call_slots())]);
}

/**
 * POST /talk: from the "Talk to us" corner chat (app/views/partials/talk_widget.php): kind = book (a call at a chosen time),
 * call (call me back) or ask (a question). Saved as a lead and emailed to the sales inbox like the /hello form; same
 * per-network limit and bot trap. A booked call also gets a calendar invite, to you and (with an email) to the visitor.
 */
function platform_talk(): void
{
    $times = ['morning' => 'Morning (9–12)', 'midday' => 'Around noon', 'afternoon' => 'Afternoon (1–5)', 'any' => 'Any time'];
    $kind = in_array(input('kind'), ['book', 'call'], true) ? (string) input('kind') : 'ask';
    $d = [
        'name'    => mb_substr(trim((string) input('name')), 0, 120),
        'company' => mb_substr(trim((string) input('company')), 0, 160),
        'email'   => strtolower(mb_substr(trim((string) input('email')), 0, 190)),
        'phone'   => mb_substr(preg_replace('/[^0-9+().\- ]/', '', (string) input('phone')), 0, 40),
        'message' => mb_substr(trim((string) input('message')), 0, 2000),
        'time'    => isset($times[(string) input('time')]) ? (string) input('time') : 'any',
        'page'    => mb_substr(preg_replace('#[^a-z0-9/_-]#i', '', (string) input('page')), 0, 80),
    ];
    $digits = strlen(preg_replace('/\D/', '', $d['phone']));
    $slot = '';
    if ($kind === 'book') {
        $raw = (string) input('slot');
        $slot = preg_match('/^(\d{4}-\d{2}-\d{2})T(\d{2}:\d{2}):00Z$/', $raw, $m) ? $m[1] . ' ' . $m[2] . ':00' : '';
        if ($slot === '' || !in_array($slot, call_slots(true), true)) {
            json_out(['ok' => false, 'error' => 'That time is no longer free. Please pick another one.', 'retaken' => true], 409);
        }
    }
    if ($d['name'] === '') {
        json_out(['ok' => false, 'error' => 'Please enter your name.'], 422);
    }
    if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
        json_out(['ok' => false, 'error' => 'Please check the email address.'], 422);
    }
    $zoom = $kind === 'book' && meet_mode() === 'zoom';
    if ($zoom && $d['email'] === '') {
        json_out(['ok' => false, 'error' => 'Please enter your email so we can send you the Zoom link.'], 422);
    }
    if ($kind !== 'ask' ? $digits < 7 : ($d['email'] === '' && $digits < 7)) {
        json_out(['ok' => false, 'error' => $kind !== 'ask' ? 'Please enter a phone number.' : 'Please leave an email or phone so we can answer.'], 422);
    }
    if ((int) val('SELECT COUNT(*) FROM leads WHERE ip = ? AND created_at > ?', [client_ip(), gmdate('Y-m-d H:i:s', time() - 3600)]) >= 5) {
        json_out(['ok' => false, 'error' => 'Too many messages from your network. Please try again later or email us.'], 429);
    }
    $first = explode(' ', $d['name'])[0];
    if ((string) input('website') !== '') { // hidden field: only bots fill it in (they still see "thank you")
        json_out(['ok' => true, 'message' => 'Thanks, ' . $first . '!']);
    }
    // The visitor's own time zone (from their browser) for their confirmation; yours for your email
    $vtz = (string) input('tz');
    $vtz = new DateTimeZone(valid_tz($vtz) ? $vtz : outreach_tz()->getName());
    $at = $slot !== '' ? new DateTime($slot, new DateTimeZone('UTC')) : null;
    $mine = $at ? (clone $at)->setTimezone(outreach_tz())->format('D, M j, g:i A T') : '';
    $abbr = $at ? (clone $at)->setTimezone($vtz)->format('T') : '';
    $theirs = $at ? (clone $at)->setTimezone($vtz)->format('l, F j \a\t g:i A') . ' ' . (preg_match('/^[A-Z]{2,5}$/', $abbr) ? $abbr : '(' . str_replace('_', ' ', $vtz->getName()) . ')') : '';
    $what = match ($kind) {
        'book' => 'Call booked from the website: ' . $mine . ' (visitor: ' . $theirs . ')',
        'call' => 'Call-back request from the website chat · best time: ' . $times[$d['time']],
        default => 'Question from the website chat',
    };
    $lead = ['name' => $d['name'], 'email' => $d['email'], 'company' => $d['company'] !== '' ? $d['company'] : '(not given)', 'phone' => $d['phone'],
        'industry' => '', 'employees' => '',
        'message' => $what . ($d['page'] !== '' ? ' · page ' . $d['page'] : '') . ($d['message'] !== '' ? "\n\n" . $d['message'] : '')];
    try {
        $id = insert('leads', $lead + ['status' => 'new', 'ip' => client_ip(), 'source' => lead_source() ?: 'chat', 'created_at' => gmdate('Y-m-d H:i:s')]
            + ($slot !== '' ? ['call_at' => $slot] : []));
    } catch (Throwable $e) {
        if ($slot !== '') { // someone booked the same time a moment earlier (unique call_at)
            json_out(['ok' => false, 'error' => 'That time was just taken. Please pick another one.', 'retaken' => true], 409);
        }
        throw $e;
    }
    // A booked call: a Zoom meeting (when on) and a real Outlook meeting in your calendar with the visitor invited (when a
    // calendar mailbox is set). If either fails, the booking still stands and the .ics emails below carry it.
    $join = '';
    $zoomId = '';
    $eventId = '';
    if ($at) {
        $topic = 'ClockInOut call: ' . $lead['company'] . ' (' . $d['name'] . ')';
        if ($zoom) {
            try {
                $zm = zoom_create_meeting($topic, $slot, 30, 'Call with ' . $d['name'] . ', ' . $lead['company'] . '. Phone: ' . $d['phone']);
                [$join, $zoomId] = [$zm['join_url'], $zm['id']];
            } catch (Throwable $e) {
                error_log('Zoom: ' . $e->getMessage());
                setting_set('meet_zoom_error', mb_substr(gmdate('Y-m-d H:i') . ' UTC: ' . $e->getMessage(), 0, 300));
            }
        }
        if ($d['email'] !== '' && meet_calendar() !== null) {
            try {
                // who and which business in the title; the invite goes out from your own mailbox, so visitor text is cut to
                // plain letters, digits and simple punctuation, without web addresses
                $plain = fn(string $t, int $n) => trim(mb_substr(preg_replace('/\s+/', ' ', preg_replace('/(https?:|www\.|\S+\.(com|net|org|io|co|us|info|biz|ru|xyz)\S*)/i', '', preg_replace("/[^\\p{L}\\p{N} .,'&()-]/u", '', $t))), 0, $n));
                $who = $plain($d['name'], 40);
                $biz = $d['company'] !== '' ? $plain($d['company'], 50) : '';
                $eventId = meet_create_event($slot, 30, cfg('app_name') . ' demo: ' . ($who !== '' ? $who : 'website visitor') . ($biz !== '' ? ' · ' . $biz : ''), talk_invite_html($d, $first, $theirs, $join), $d['email'], $d['name'],
                    $join !== '' ? $join : 'Phone call: we call ' . $d['phone'], 'call-' . $id);
            } catch (Throwable $e) {
                error_log('Calendar: ' . $e->getMessage());
                setting_set('meet_cal_error', mb_substr(gmdate('Y-m-d H:i') . ' UTC: ' . $e->getMessage(), 0, 300));
            }
        }
        if ($join !== '' || $eventId !== '') {
            $lead['message'] .= ($join !== '' ? "\nZoom: " . $join : '') . ($eventId !== '' ? "\nIn your Outlook calendar (" . meet_calendar() . '), invite sent to ' . $d['email'] : '');
            update('leads', ['message' => $lead['message'], 'meet_event_id' => $eventId ?: null, 'zoom_id' => $zoomId ?: null], 'id = ?', [$id]);
        }
    }
    // Your email; with the .ics only when the call is not already in your Outlook calendar
    $ics = $at ? [call_ics($slot, 'Call: ' . $lead['company'] . ' — ' . $d['name'], ($join !== '' ? 'Zoom: ' . $join . "\n" : '') . 'Phone: ' . $d['phone']
        . ($d['email'] !== '' ? ' · ' . $d['email'] : '') . ($d['message'] !== '' ? "\n\n" . $d['message'] : ''), 'call-' . $id, $join)] : [];
    $ok = lead_notify($lead + ['source' => 'website chat' . ($kind === 'book' ? ' (booked call' . ($join !== '' ? ', Zoom' : '') . ')' : ($kind === 'call' ? ' (call-back)' : '')),
        'subject' => $at ? 'Call booked' . ($eventId !== '' ? ' (already in your calendar)' : '') . ': ' . $mine . ' — ' . ($d['company'] !== '' ? $lead['company'] . ' (' . $d['name'] . ')' : $d['name']) : null],
        $eventId !== '' ? [] : $ics, $at && $eventId === '' && meet_calendar() !== null ? [(string) meet_calendar()] : []);
    update('leads', ['emailed' => $ok ? 1 : 0], 'id = ?', [$id]);
    if ($at && $d['email'] !== '' && $eventId === '') { // no Outlook invite went out: our own confirmation with the .ics
        $ics2 = [call_ics($slot, 'Call with ' . cfg('app_name'), $join !== '' ? 'Join on Zoom: ' . $join : 'We call you at ' . $d['phone'], 'call-' . $id, $join)];
        send_mail([$d['email']], 'Your call with ' . cfg('app_name') . ': ' . (clone $at)->setTimezone($vtz)->format('D, M j \a\t g:i A'),
            talk_invite_html($d, $first, $theirs, $join, true), $ics2);
    }
    if ($d['email'] !== '') {
        prospect_converted($d['email'], 'demo');
    }
    prospect_converted_cookie('demo');
    $GLOBALS['audit_system'] = true;
    audit(['book' => 'Call booked', 'call' => 'Call-back request', 'ask' => 'Chat question'][$kind], $lead['company'] . ' — ' . $d['name'], true, $at ? $mine : 'website chat');
    json_out(['ok' => true, 'message' => match ($kind) {
        'book' => 'You are booked, ' . $first . '! ' . ($join !== '' ? 'Your Zoom call is on ' . $theirs . '. The invite with the Zoom link is on its way to ' . $d['email'] . '.'
            : 'We will call you at ' . $d['phone'] . ' on ' . $theirs . '.' . ($d['email'] !== '' ? ' A calendar invite is on its way to ' . $d['email'] . '.' : '')),
        'call' => 'Thanks, ' . $first . '! We will call you at ' . $d['phone'] . ' (' . strtolower($times[$d['time']]) . '), usually within one business day.',
        default => 'Thanks, ' . $first . '! We got your message and will reply ' . ($d['email'] !== '' ? 'to ' . $d['email'] : 'at ' . $d['phone']) . ', usually the same business day.',
    }]);
}

/** The text of the booked-call invite / confirmation the visitor gets (escaped). $attached: an .ics is attached. */
function talk_invite_html(array $d, string $first, string $theirs, string $join, bool $attached = false): string
{
    $app = e(cfg('app_name'));
    $site = scheme() . '://' . cfg('base_domain') . base_path();
    $phone = trim((string) setting('outreach_phone', ''));
    $how = $join !== ''
        ? 'We meet on <b>Zoom</b> on <b>' . e($theirs) . '</b>.</p>'
          . '<p style="margin:18px 0"><a href="' . e($join) . '" style="display:inline-block;background:#2D8CFF;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 22px;border-radius:8px">Join the Zoom call</a></p>'
          . '<p style="font-size:13px;color:#555">Or open this link: <a href="' . e($join) . '" style="color:#2D8CFF">' . e($join) . '</a><br>'
          . 'No Zoom account needed; you can join from a computer or phone. If Zoom gives you trouble, we call you at <b>' . e($d['phone']) . '</b>.'
        : 'We will call you at <b>' . e($d['phone']) . '</b> on <b>' . e($theirs) . '</b>.';
    return '<div style="font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.55;color:#1F2340;max-width:560px">'
        . '<p>Hi ' . e($first) . ',</p><p>Thanks for booking a free demo with ' . $app . '. ' . $how . '</p>'
        . '<p>It takes about 10 minutes: we show you how it works with your own kind of place and answer your questions.</p>'
        . '<p>' . ($attached ? 'The invite is attached so it lands in your calendar. ' : '') . 'Need another time? Just reply to this email.</p>'
        . '<p>Before the call, here is the <a href="' . e($site . '/#video') . '" style="color:#5B4CE0">40-second demo video</a>.</p>'
        . '<p>Talk soon,<br><b>' . e((string) setting('outreach_name', '') ?: cfg('app_name') . ' team') . '</b><br>' . $app
        . ' &middot; <a href="' . e($site) . '" style="color:#5B4CE0">' . e(cfg('base_domain')) . '</a>' . ($phone !== '' ? ' &middot; ' . e($phone) : '') . '</p></div>';
}

/**
 * /pulse?k=<secret>: the owner's private, read-only dashboard (no sign-in, for a phone bookmark). The secret is a long random
 * value made in /super → Settings and can be replaced there at any time; a wrong or missing key gets a plain 404.
 */
/** /pulse.json: the same private dashboard as numbers only (no personal details), same secret. */
function platform_pulse_json(): void
{
    platform_pulse(true);
}

function platform_pulse(bool $json = false): void
{
    $key = (string) setting('pulse_key', '');
    // The secret comes in the link (?k=) or, for /pulse.json, in an X-Pulse-Key header (so it never sits in a URL or log)
    $sent = (string) ($_SERVER['HTTP_X_PULSE_KEY'] ?? input('k'));
    // /pulse.json also opens with the prospect API key (X-Api-Key), which already reads more than this. One saved key
    // per website is all a monitoring environment can send, and the prospect finder needs that one.
    $apiHash = (string) setting('prospect_api_key_hash', '');
    $apiKey = (string) ($_SERVER['HTTP_X_API_KEY'] ?? '');
    $apiOk = $json && $apiHash !== '' && $apiKey !== '' && hash_equals($apiHash, hash('sha256', $apiKey));
    if (!$apiOk && (strlen($key) < 32 || !hash_equals($key, $sent))) {
        usleep(250000);
        http_response_code(404);
        echo 'Not found';
        exit;
    }
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    header('Referrer-Policy: no-referrer'); // the secret link is never sent to other sites
    if ($json) {
        // Numbers only, for monitoring by a script or an assistant: no names, emails or phone numbers
        $d = pulse_data();
        unset($d['people']);
        $since = gmdate('Y-m-d H:i:s', time() - 30 * 86400);
        $web30 = traffic_report($since, gmdate('Y-m-d H:i:s', time() + 60));
        $d['web_30d'] = ['visits' => $web30['visits'], 'demos' => $web30['demos'], 'signups' => $web30['signups'], 'mobile' => $web30['mobile'], 'by_source' => $web30['by_source']];
        $d['leads_30d'] = array_map(fn($r) => ['day' => $r['d'], 'source' => $r['source'], 'n' => (int) $r['n']],
            rows('SELECT DATE(created_at) d, COALESCE(source, \'\') source, COUNT(*) n FROM leads WHERE created_at >= ? GROUP BY d, source ORDER BY d', [$since]));
        header('Content-Type: application/json; charset=utf-8');
        exit(json_encode($d, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    }
    view('platform/pulse', ['d' => pulse_data()]);
}

