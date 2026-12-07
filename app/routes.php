<?php

require APP_DIR . '/controllers/platform.php';
require APP_DIR . '/controllers/kiosk.php';
require APP_DIR . '/controllers/api.php';
require APP_DIR . '/controllers/admin.php';
require APP_DIR . '/controllers/prospects.php';
require APP_DIR . '/controllers/sales.php';
require APP_DIR . '/controllers/maintenance.php';
require APP_DIR . '/controllers/features.php';
require APP_DIR . '/controllers/subscribers.php';

/**
 * Tiny router. Patterns like /admin/students/{id} pass `id` as a named argument.
 * Every POST is CSRF-checked here so no handler can forget it.
 */
function dispatch(string $path, array $routes): void
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $allowed = false;
    foreach ($routes as $route) {
        [$methods, $pattern, $handler] = $route;
        $re = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[0-9]+)', $pattern) . '$#';
        if (!preg_match($re, $path, $m)) {
            continue;
        }
        $allowed = true;
        if (!in_array($method, explode('|', $methods), true)) {
            continue;
        }
        if ($method === 'POST' && !str_starts_with($handler, 'webhook_')) { // webhooks are verified by signature instead
            csrf_check();
            if (isset($route[3])) { // 4th item = audit label: log this change automatically
                audit_request($route[3]);
            }
        }
        $args = array_map('intval', array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY));
        $handler(...$args);
        return;
    }
    if ($allowed) {
        http_response_code(405);
        exit('Method not allowed');
    }
    not_found();
}

function platform_routes(string $path): void
{
    if (preg_match('#^/for/([a-z-]+)$#', $path, $m) && isset(CAMPAIGNS[$m[1]])) {
        platform_campaign($m[1]);
    }
    if (preg_match('#^/([a-z-]+)$#', $path, $m) && isset(SEO_PAGES[$m[1]])) { // /clock-in-and-out-app etc.
        platform_seo_page($m[1]);
    }
    if (isset(SHARE_LINKS[ltrim($path, '/')])) { // /linkedin, /facebook, /email, /web, /friend
        redirect(base_path() . '/?src=' . SHARE_LINKS[ltrim($path, '/')]);
    }
    dispatch($path, [
        ['GET',      '/',                    'platform_home'],
        ['GET|POST', '/signup',              'platform_signup'],
        ['GET|POST', '/demo',                'platform_demo'],
        ['GET|POST', '/hello',               'platform_hello'],
        ['POST',     '/talk',                'platform_talk'],
        ['GET',      '/talk/slots',          'platform_talk_slots'],
        ['POST',     '/subscribe',           'platform_subscribe'],
        ['GET|POST', '/subscribe/stop',      'platform_subscribe_stop'],
        ['GET',      '/checklist/care',      'platform_checklist_care'],
        ['GET',      '/checklist/work',      'platform_checklist_work'],
        ['GET',      '/whats-new',           'platform_whats_new'],
        ['GET',      '/status',              'platform_status'],
        ['GET',      '/pulse',               'platform_pulse'],
        ['GET',      '/pulse.json',          'platform_pulse_json'],
        ['GET',      '/status.json',         'platform_status_json'],
        ['GET',      '/sitemap.xml',         'seo_sitemap'],
        ['GET|POST', '/report-activity',     'platform_report_activity'],
        ['GET',      '/check-address',       'platform_check_slug'],
        ['GET|POST', '/login',               'platform_find_login'],
        ['GET|POST', '/super/login',         'super_login'],
        ['GET|POST', '/super/verify',        'super_verify'],
        ['GET',      '/super/logout',        'super_logout'],
        ['GET',      '/super/google',        'super_google_start'],
        ['GET',      '/super/google/callback', 'super_google_callback'],
        ['GET|POST', '/super/portals/new',   'super_portal_new'],
        ['GET',      '/super/portals/created', 'super_portal_created'],
        ['POST',     '/super/tenants/{id}/password', 'super_owner_password', 'Reset portal owner password'],
        ['GET|POST', '/super/tenants/{id}/delete', 'super_tenant_delete'],
        ['POST',     '/super/tenants/{id}/restore', 'super_tenant_restore', 'Restored deleted portal'],
        ['GET',      '/super/leads',         'super_leads'],
        ['GET',      '/super/prospects',     'super_prospects'],
        ['GET|POST', '/super/followup',      'super_followup'],
        ['POST',     '/super/prospects/add', 'super_prospects_add', 'Added prospects'],
        ['POST',     '/super/prospects/settings', 'super_prospects_settings', 'Changed outreach settings'],
        ['POST',     '/super/prospects/key', 'super_prospects_key', 'Created prospect finder key'],
        ['POST',     '/super/prospects/test', 'super_prospects_test', 'Sent outreach test emails'],
        ['POST',     '/super/jobs/run',      'super_jobs_run',      'Ran the hourly job by hand'],
        ['GET',      '/super/prospects/{id}/preview', 'super_prospect_preview'],
        ['POST',     '/super/prospects/{id}', 'super_prospect_update', 'Updated prospect'],
        ['GET|POST', '/unsubscribe',         'platform_unsubscribe'],
        ['GET|POST', '/unsubscribe/one-click', 'webhook_unsubscribe_one_click'],
        ['GET',      '/r',                   'platform_track_click'],
        ['GET',      '/o',                   'platform_track_open'],
        ['GET',      '/super/sales',         'super_sales'],
        ['GET',      '/super/sales/list',    'super_sales_list'],
        ['GET|POST', '/api/prospects',       'webhook_prospects'],
        ['GET',      '/super/requests',      'super_requests'],
        ['POST',     '/super/requests/{id}', 'super_request_update', 'Updated feature request'],
        ['POST',     '/super/leads/{id}',    'super_lead_update',   'Updated lead'],
        ['GET',      '/super',               'super_tenants'],
        ['POST',     '/super/tenants/{id}',  'super_update_tenant', 'Changed subscriber plan/status'],
        ['POST',     '/super/demo',          'super_seed_demo',     'Rebuilt demo portal'],
        ['GET|POST', '/super/settings',      'super_settings'],
        ['GET|POST', '/super/check',         'super_restore_check'],
        ['GET|POST', '/super/security',      'super_security',      'Changed provider sign-in security'],
        ['GET',      '/super/audit',         'super_audit'],
        ['GET|POST', '/super/payments',      'super_payments'],
        ['POST',     '/webhooks/stripe',     'webhook_stripe'],
        ['GET',      '/cron',                'web_cron'],
        ['GET',      '/run-cron',            'web_cron'], // use this one when the whole project is in public_html (/cron is the blocked cron/ folder there)
    ]);
}

function tenant_routes(string $path): void
{
    billing_gate($path);
    enforce_password_change($path);
    // A 4th item names the change for the audit log; those posts are logged automatically.
    dispatch($path, [
        // Kiosk (the screen students, parents and teachers use)
        ['GET',      '/',                          'kiosk_home'],
        ['GET|POST', '/login',                     'login_page'],
        ['GET|POST', '/login/verify',              'login_verify'],
        ['GET',      '/logout',                    'logout_action'],
        ['GET|POST', '/account/password',          'account_password',      'Changed own password'],
        ['GET',      '/api/search',                'api_search'],
        ['GET',      '/api/guardians',             'api_guardians'],
        ['GET',      '/api/status',                'api_status'],
        ['GET',      '/api/visitors',              'api_visitors'],
        ['GET',      '/api/materials',             'api_materials'],
        ['POST',     '/api/record',                'api_record'],
        // Admin portal (owners and admins only)
        ['GET',      '/admin',                     'admin_dashboard'],
        ['GET',      '/admin/students',            'admin_students'],
        ['POST',     '/admin/students',            'admin_student_save',    'Added student'],
        ['GET',      '/admin/students/{id}',       'admin_student_edit'],
        ['POST',     '/admin/students/{id}',       'admin_student_save',    'Edited student'],
        ['POST',     '/admin/students/{id}/delete', 'admin_student_delete', 'Deleted student'],
        ['POST',     '/admin/students/{id}/guardians', 'admin_guardian_add', 'Added guardian'],
        ['POST',     '/admin/guardians/{id}/delete', 'admin_guardian_delete', 'Removed guardian'],
        ['GET',      '/admin/teachers',            'admin_teachers'],
        ['POST',     '/admin/teachers',            'admin_teacher_save',    'Added teacher'],
        ['GET',      '/admin/teachers/{id}',       'admin_teacher_edit'],
        ['POST',     '/admin/teachers/{id}',       'admin_teacher_save',    'Edited teacher'],
        ['POST',     '/admin/teachers/{id}/delete', 'admin_teacher_delete', 'Deleted teacher'],
        ['GET',      '/admin/materials',           'admin_materials'],
        ['POST',     '/admin/materials',           'admin_materials',       'Changed materials'],
        ['POST',     '/admin/materials/{id}/delete', 'admin_material_delete', 'Deleted material'],
        ['GET',      '/admin/import',              'admin_import'],
        ['POST',     '/admin/import',              'admin_import'],
        ['GET|POST', '/admin/import/map',          'admin_import_map',      'Imported spreadsheet'],
        ['POST',     '/admin/import/undo',         'admin_import_undo',     'Undid import'],
        ['GET',      '/admin/import/sample-students.csv', 'admin_sample_students'],
        ['GET',      '/admin/import/sample-teachers.csv', 'admin_sample_teachers'],
        ['GET',      '/admin/attendance',          'admin_attendance'],
        ['GET',      '/admin/logs',                'admin_logs'],
        ['GET',      '/admin/logs/export',         'admin_logs_export'],
        ['POST',     '/admin/logs/{id}/delete',    'admin_log_delete',      'Deleted attendance entry'],
        ['GET',      '/admin/reports',             'admin_reports'],
        ['GET',      '/admin/reports/download',    'admin_report_download'],
        ['POST',     '/admin/reports/settings',    'admin_report_settings', 'Changed report schedule'],
        ['POST',     '/admin/reports/send',        'admin_report_send'],
        ['GET',      '/admin/settings',            'admin_settings'],
        ['POST',     '/admin/settings',            'admin_settings',        'Changed settings'],
        ['GET',      '/admin/users',               'admin_users'],
        ['POST',     '/admin/users',               'admin_user_save',       'Added user'],
        ['POST',     '/admin/users/{id}/delete',   'admin_user_delete',     'Removed user'],
        ['POST',     '/admin/users/{id}/password', 'admin_user_password',   'Reset user password'],
        ['POST',     '/admin/password',            'admin_password',        'Changed own password'],
        ['GET',      '/admin/audit',               'admin_audit'],
        ['GET',      '/admin/tiles',               'admin_tiles'],
        ['POST',     '/admin/tiles',               'admin_tile_save',       'Changed kiosk tile'],
        ['POST',     '/admin/tiles/{id}/move',     'admin_tile_move',       'Reordered kiosk tiles'],
        ['POST',     '/admin/tiles/{id}/delete',   'admin_tile_delete',     'Deleted kiosk tile'],
        ['POST',     '/admin/tiles/reset',         'admin_tiles_reset',     'Reset kiosk tiles to industry defaults'],
        ['POST',     '/admin/terms',               'admin_terms_save',      'Changed names used in the app'],
        ['GET',      '/admin/help',                'admin_help'],
        ['GET',      '/admin/whats-new',           'admin_whats_new'],
        ['POST',     '/admin/whats-new',           'admin_feature_request', 'Requested a feature'],
        ['GET',      '/admin/billing',             'admin_billing'],
        ['GET',      '/admin/features',            'admin_features'],
        ['POST',     '/admin/features',            'admin_features',        'Changed optional features'],
        ['POST',     '/admin/features/request',    'admin_features_request', 'Requested add-on or support'],
        ['GET',      '/admin/rollcall',            'admin_rollcall'],
        ['GET',      '/admin/badges',              'admin_badges'],
        ['POST',     '/admin/badges/reissue',      'admin_badge_reissue',   'Reissued a QR badge'],
        ['POST',     '/admin/badges/email',        'admin_badges_email',    'Emailed QR badges'],
        ['GET',      '/badge',                     'tenant_badge_page'],
        ['GET|POST', '/reminders/stop',            'tenant_reminder_stop'],
        ['GET',      '/api/badge',                 'api_badge'],
        ['POST',     '/api/desk-unlock',           'api_desk_unlock'],
        ['POST',     '/admin/badges/settings',     'admin_badges_settings', 'Changed check-in method'],
        ['POST',     '/admin/billing/stripe',      'admin_billing_stripe'],
        ['POST',     '/admin/billing/portal',      'admin_billing_portal'],
        ['POST',     '/admin/billing/wave',        'admin_billing_wave'],
        ['POST',     '/admin/billing/request',     'admin_billing_request', 'Chose a plan'],
        ['POST',     '/admin/billing/free',        'admin_billing_free', 'Chose the Free plan'],
    ]);
}
