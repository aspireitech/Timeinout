<?php
// Booked calls as real meetings: a Zoom meeting (Zoom Server-to-Server OAuth app) and an Outlook event in your own calendar
// (Microsoft Graph, Calendars.ReadWrite), with the visitor invited, so Outlook sends them the invite and the call sits in your
// calendar. Busy times in that calendar are hidden from the picker. Everything here is optional: without the config or the
// settings, booking falls back to the .ics emails (call_ics()).
//
// config.php: 'zoom' => ['account_id' => '', 'client_id' => '', 'client_secret' => ''] (server only, never in git).
// Settings (/super → Settings → Talk to a person): meet_mode (phone | zoom), meet_calendar (the Outlook mailbox), zoom_user.

/** How booked calls happen: 'zoom' (a Zoom link) or 'phone' (we call them). */
function meet_mode(): string
{
    return setting('meet_mode', 'phone') === 'zoom' && zoom_ready() ? 'zoom' : 'phone';
}

function zoom_ready(): bool
{
    $z = cfg('zoom', []);
    return !empty($z['account_id']) && !empty($z['client_id']) && !empty($z['client_secret']);
}

/** The Outlook mailbox whose calendar gets the booked calls (Graph mail driver only), or null. */
function meet_calendar(): ?string
{
    $e = strtolower(trim((string) setting('meet_calendar', '')));
    $g = cfg('graph', []);
    if ($e === '' || !filter_var($e, FILTER_VALIDATE_EMAIL) || empty($g['tenant_id']) || empty($g['client_id']) || empty($g['client_secret'])) {
        return null;
    }
    return $e;
}

function zoom_http(string $method, string $url, array $headers, string $body = ''): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers, CURLOPT_POSTFIELDS => $body]);
    $resp = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($resp === false) {
        throw new RuntimeException('Could not reach Zoom: ' . $err);
    }
    return [$code, json_decode((string) $resp, true) ?: []];
}

/** Zoom Server-to-Server OAuth token, cached (encrypted) until shortly before it expires. */
function zoom_token(bool $fresh = false): string
{
    $z = cfg('zoom', []);
    if (!zoom_ready()) {
        throw new RuntimeException("Zoom is not set up: add account_id, client_id and client_secret under 'zoom' in app/config.php.");
    }
    $cache = APP_DIR . '/sessions/zoom_token.json';
    $c = !$fresh && is_file($cache) ? json_decode((string) file_get_contents($cache), true) : null;
    if ($c && ($c['client'] ?? '') === $z['client_id'] && ($c['exp'] ?? 0) > time() + 120) {
        return (string) decrypt_pii($c['token']);
    }
    [$code, $d] = zoom_http('POST', rtrim($z['oauth_url'] ?? 'https://zoom.us', '/') . '/oauth/token?' . http_build_query(['grant_type' => 'account_credentials', 'account_id' => $z['account_id']]),
        ['Authorization: Basic ' . base64_encode($z['client_id'] . ':' . $z['client_secret']), 'Content-Type: application/x-www-form-urlencoded']);
    if ($code !== 200 || empty($d['access_token'])) {
        throw new RuntimeException('Zoom sign-in failed: ' . ($d['reason'] ?? $d['error'] ?? "HTTP $code"));
    }
    @file_put_contents($cache, json_encode(['client' => $z['client_id'], 'exp' => time() + (int) ($d['expires_in'] ?? 3600), 'token' => encrypt_pii($d['access_token'])]));
    @chmod($cache, 0600);
    return (string) $d['access_token'];
}

/** The Zoom user the meetings belong to: the zoom_user setting (an email), else the account that made the Zoom app. */
function zoom_user(): string
{
    $u = strtolower(trim((string) setting('zoom_user', '')));
    return $u !== '' && filter_var($u, FILTER_VALIDATE_EMAIL) ? $u : 'me';
}

/** Creates a scheduled Zoom meeting. Returns ['id', 'join_url', 'password'] or throws. */
function zoom_create_meeting(string $topic, string $startUtc, int $minutes, string $agenda): array
{
    [$code, $d] = zoom_http('POST', rtrim(cfg('zoom')['api_url'] ?? 'https://api.zoom.us', '/') . '/v2/users/' . rawurlencode(zoom_user()) . '/meetings',
        ['Authorization: Bearer ' . zoom_token(), 'Content-Type: application/json'], json_encode([
            'topic' => mb_substr($topic, 0, 200), 'type' => 2, 'duration' => $minutes, 'timezone' => outreach_tz()->getName(),
            'start_time' => gmdate('Y-m-d\TH:i:s\Z', strtotime($startUtc . ' UTC')), 'agenda' => mb_substr($agenda, 0, 1900),
            'settings' => ['join_before_host' => false, 'waiting_room' => true, 'host_video' => true, 'participant_video' => true,
                'mute_upon_entry' => false, 'approval_type' => 2, 'meeting_invitees' => []],
        ]));
    if ($code !== 201 || empty($d['join_url'])) {
        throw new RuntimeException('Zoom meeting not created: ' . ($d['message'] ?? "HTTP $code"));
    }
    return ['id' => (string) $d['id'], 'join_url' => (string) $d['join_url'], 'password' => (string) ($d['password'] ?? '')];
}

/** A timestamp as local wall-clock time in your time zone, for Outlook ('Y-m-d\TH:i:s'). */
function meet_local(int $ts): string
{
    $tz = windows_tz(outreach_tz()->getName()) === 'UTC' ? new DateTimeZone('UTC') : outreach_tz();
    return (new DateTime('@' . $ts))->setTimezone($tz)->format('Y-m-d\TH:i:s');
}

/** Outlook (Windows) time-zone name for a US IANA zone; unknown zones fall back to UTC. */
function windows_tz(string $iana): string
{
    return [
        'America/New_York' => 'Eastern Standard Time', 'America/Detroit' => 'Eastern Standard Time', 'America/Indiana/Indianapolis' => 'US Eastern Standard Time',
        'America/Chicago' => 'Central Standard Time', 'America/Denver' => 'Mountain Standard Time', 'America/Boise' => 'Mountain Standard Time',
        'America/Phoenix' => 'US Mountain Standard Time', 'America/Los_Angeles' => 'Pacific Standard Time', 'America/Anchorage' => 'Alaskan Standard Time',
        'Pacific/Honolulu' => 'Hawaiian Standard Time', 'America/Puerto_Rico' => 'SA Western Standard Time', 'UTC' => 'UTC',
    ][$iana] ?? 'UTC';
}

function graph_api(): string
{
    return rtrim(cfg('graph')['api_url'] ?? 'https://graph.microsoft.com', '/') . '/v1.0';
}

/**
 * Busy times in the calendar ([[startTs, endTs], …], tentative and out-of-office count as busy) between now and $days ahead.
 * Cached for 2 minutes for the picker; $fresh skips the cache (used when a booking is made). Empty on any error, so a
 * Microsoft problem never hides the picker.
 */
function meet_busy(int $days = 9, bool $fresh = false): array
{
    $mb = meet_calendar();
    if ($mb === null) {
        return [];
    }
    $cache = APP_DIR . '/sessions/cal_busy.json';
    $c = !$fresh && is_file($cache) ? json_decode((string) file_get_contents($cache), true) : null;
    if ($c && ($c['mb'] ?? '') === hash('sha256', $mb) && ($c['at'] ?? 0) > time() - 120) {
        return $c['busy'];
    }
    $busy = [];
    try {
        [$code, $d] = graph_http('POST', graph_api() . '/users/' . rawurlencode($mb) . '/calendar/getSchedule',
            ['Authorization: Bearer ' . graph_token(), 'Content-Type: application/json', 'Prefer: outlook.timezone="UTC"'], json_encode([
                'schedules' => [$mb], 'availabilityViewInterval' => 30,
                'startTime' => ['dateTime' => gmdate('Y-m-d\TH:i:s'), 'timeZone' => 'UTC'],
                'endTime' => ['dateTime' => gmdate('Y-m-d\TH:i:s', time() + $days * 86400), 'timeZone' => 'UTC'],
            ]));
        if ($code !== 200) {
            throw new RuntimeException('HTTP ' . $code . ': ' . ($d['error']['message'] ?? ''));
        }
        if (!empty($d['value'][0]['error'])) {
            throw new RuntimeException((string) ($d['value'][0]['error']['message'] ?? 'calendar not readable'));
        }
        foreach ($d['value'][0]['scheduleItems'] ?? [] as $it) {
            if (in_array($it['status'] ?? '', ['busy', 'tentative', 'oof'], true)) {
                $busy[] = [strtotime($it['start']['dateTime'] . ' UTC'), strtotime($it['end']['dateTime'] . ' UTC')];
            }
        }
    } catch (Throwable $e) {
        error_log('Calendar busy times: ' . $e->getMessage());
        setting_set('meet_cal_error', mb_substr(gmdate('Y-m-d H:i') . ' UTC: ' . $e->getMessage(), 0, 300));
        return [];
    }
    @file_put_contents($cache, json_encode(['mb' => hash('sha256', $mb), 'at' => time(), 'busy' => $busy]));
    @chmod($cache, 0600);
    return $busy;
}

/** true when the 30-minute slot starting at $startUtc overlaps a busy time. */
function meet_slot_busy(string $startUtc, array $busy): bool
{
    $s = strtotime($startUtc . ' UTC');
    foreach ($busy as [$a, $b]) {
        if ($s < $b && $s + 1800 > $a) {
            return true;
        }
    }
    return false;
}

/**
 * Puts the call in your Outlook calendar with the visitor as attendee; Outlook then emails them a real invite (accept /
 * decline / propose a new time). $html is the invite text. Returns the event id, or throws.
 */
function meet_create_event(string $startUtc, int $minutes, string $subject, string $html, string $toEmail, string $toName, string $location, string $ref): string
{
    $mb = meet_calendar();
    if ($mb === null) {
        throw new RuntimeException('No calendar mailbox set.');
    }
    $t = strtotime($startUtc . ' UTC');
    $ev = [
        'subject' => mb_substr($subject, 0, 250),
        'body' => ['contentType' => 'HTML', 'content' => $html],
        // in your own time zone (Outlook shows it as e.g. 9:00 AM Mountain Time; the visitor's calendar converts it to theirs)
        'start' => ['dateTime' => meet_local($t), 'timeZone' => windows_tz(outreach_tz()->getName())],
        'end' => ['dateTime' => meet_local($t + $minutes * 60), 'timeZone' => windows_tz(outreach_tz()->getName())],
        'location' => ['displayName' => mb_substr($location, 0, 250)],
        'attendees' => [['emailAddress' => ['address' => $toEmail, 'name' => $toName], 'type' => 'required']],
        'allowNewTimeProposals' => true, 'isReminderOn' => true, 'reminderMinutesBeforeStart' => 15,
        'responseRequested' => true, 'transactionId' => mb_substr('cio-' . $ref, 0, 64),
    ];
    if (preg_match('#^https://#', $location)) {
        $ev['location']['locationUri'] = $location;
        $ev['location']['displayName'] = 'Zoom: ' . $location;
    }
    [$code, $d] = graph_http('POST', graph_api() . '/users/' . rawurlencode($mb) . '/events',
        ['Authorization: Bearer ' . graph_token(), 'Content-Type: application/json'], json_encode($ev));
    if ($code !== 201 || empty($d['id'])) {
        throw new RuntimeException('Outlook event not created: ' . ($d['error']['message'] ?? "HTTP $code")
            . ($code === 403 ? ' (add the Calendars.ReadWrite application permission with admin consent, and allow ' . $mb . ' in the Exchange access policy)' : ''));
    }
    @unlink(APP_DIR . '/sessions/cal_busy.json');
    return (string) $d['id'];
}

/** Deletes a Zoom meeting (cancelled call). Missing meetings count as deleted. */
function zoom_delete_meeting(string $id): void
{
    [$code, $d] = zoom_http('DELETE', rtrim(cfg('zoom')['api_url'] ?? 'https://api.zoom.us', '/') . '/v2/meetings/' . rawurlencode($id),
        ['Authorization: Bearer ' . zoom_token()]);
    if (!in_array($code, [200, 204, 404], true)) {
        throw new RuntimeException('Zoom meeting not deleted: ' . ($d['message'] ?? "HTTP $code"));
    }
}

/** Moves a Zoom meeting to a new start time (the call was moved in Outlook). */
function zoom_move_meeting(string $id, string $startUtc): void
{
    [$code, $d] = zoom_http('PATCH', rtrim(cfg('zoom')['api_url'] ?? 'https://api.zoom.us', '/') . '/v2/meetings/' . rawurlencode($id),
        ['Authorization: Bearer ' . zoom_token(), 'Content-Type: application/json'],
        json_encode(['start_time' => gmdate('Y-m-d\TH:i:s\Z', strtotime($startUtc . ' UTC')), 'timezone' => outreach_tz()->getName()]));
    if (!in_array($code, [200, 204], true)) {
        throw new RuntimeException('Zoom meeting not moved: ' . ($d['message'] ?? "HTTP $code"));
    }
}

/**
 * Cancels a booked call: the Outlook meeting (Outlook tells the visitor) when $cancelOutlook, the Zoom meeting, and frees
 * the time in the picker. $why is noted on the lead.
 */
function meet_cancel_lead(array $l, string $why, bool $cancelOutlook): void
{
    $notes = [];
    if ($cancelOutlook && !empty($l['meet_event_id']) && meet_calendar() !== null) {
        try {
            [$code, $d] = graph_http('POST', graph_api() . '/users/' . rawurlencode((string) meet_calendar()) . '/events/' . rawurlencode((string) $l['meet_event_id']) . '/cancel',
                ['Authorization: Bearer ' . graph_token(), 'Content-Type: application/json'], json_encode(['comment' => 'Sorry, we need to cancel this call. Pick a new time at ' . scheme() . '://' . cfg('base_domain') . base_path() . '/hello']));
            $notes[] = in_array($code, [202, 404], true) ? 'Outlook meeting cancelled (visitor told)' : 'Outlook meeting NOT cancelled: HTTP ' . $code . ' ' . ($d['error']['message'] ?? '');
        } catch (Throwable $e) {
            $notes[] = 'Outlook meeting NOT cancelled: ' . $e->getMessage();
        }
    }
    if (!empty($l['zoom_id']) && zoom_ready()) {
        try {
            zoom_delete_meeting((string) $l['zoom_id']);
            $notes[] = 'Zoom meeting deleted';
        } catch (Throwable $e) {
            $notes[] = 'Zoom meeting NOT deleted: ' . $e->getMessage();
        }
    }
    update('leads', ['call_at' => null, 'meet_event_id' => null, 'zoom_id' => null,
        'message' => mb_substr($l['message'] . "\nCancelled " . gmdate('M j H:i') . ' UTC (' . $why . ')' . ($notes ? ': ' . implode('; ', $notes) : '') . '; the time is open again.', 0, 4000)],
        'id = ?', [$l['id']]);
    $GLOBALS['audit_system'] = true;
    audit('Booked call cancelled', $l['company'] . ' — ' . $l['name'], true, $why);
}

/**
 * Keeps bookings in step with your Outlook calendar: a call deleted or cancelled there is cancelled here too (Zoom meeting
 * deleted, time open again in the picker); a call moved there moves here (and on Zoom). Runs at most every 2 minutes from
 * the picker, and from the hourly job ($force).
 */
function meet_sync(bool $force = false): array
{
    if (meet_calendar() === null) {
        return [];
    }
    if (!$force && (int) setting('meet_sync_at', '0') > time() - 120) {
        return [];
    }
    setting_set('meet_sync_at', (string) time());
    $lines = [];
    try {
        $list = rows("SELECT * FROM leads WHERE call_at >= ? AND meet_event_id IS NOT NULL AND meet_event_id <> '' ORDER BY call_at LIMIT 50", [gmdate('Y-m-d H:i:s', time() - 3600)]);
    } catch (Throwable $e) {
        return []; // before migration 28
    }
    foreach ($list as $l) {
        try {
            [$code, $d] = graph_http('GET', graph_api() . '/users/' . rawurlencode((string) meet_calendar()) . '/events/' . rawurlencode((string) $l['meet_event_id'])
                . '?$select=isCancelled,start', ['Authorization: Bearer ' . graph_token(), 'Prefer: outlook.timezone="UTC"'], '');
        } catch (Throwable $e) {
            $lines[] = 'Calendar check failed: ' . $e->getMessage();
            break;
        }
        if ($code === 404 || ($code === 200 && !empty($d['isCancelled']))) {
            meet_cancel_lead($l, 'deleted in Outlook', false);
            $lines[] = 'Call with ' . $l['name'] . ' was deleted in Outlook: cancelled here, time open again.';
            continue;
        }
        if ($code !== 200 || empty($d['start']['dateTime'])) {
            $lines[] = 'Calendar check: HTTP ' . $code . ' ' . ($d['error']['message'] ?? '');
            break;
        }
        $start = gmdate('Y-m-d H:i:s', strtotime(substr((string) $d['start']['dateTime'], 0, 19) . ' UTC'));
        if ($start !== $l['call_at']) {
            $zoomNote = '';
            if (!empty($l['zoom_id']) && zoom_ready()) {
                try {
                    zoom_move_meeting((string) $l['zoom_id'], $start);
                } catch (Throwable $e) {
                    $zoomNote = ' (Zoom NOT moved: ' . $e->getMessage() . ')';
                }
            }
            $msg = mb_substr($l['message'] . "\nMoved in Outlook to " . (new DateTime($start . ' UTC'))->setTimezone(outreach_tz())->format('D, M j, g:i A T') . $zoomNote, 0, 4000);
            try {
                update('leads', ['call_at' => $start, 'message' => $msg], 'id = ?', [$l['id']]);
            } catch (Throwable $e) { // that half hour is already booked: the Outlook meeting still blocks it
                update('leads', ['call_at' => null, 'message' => $msg], 'id = ?', [$l['id']]);
            }
            $lines[] = 'Call with ' . $l['name'] . ' moved in Outlook to ' . $start . ' UTC.';
        }
    }
    return $lines;
}
