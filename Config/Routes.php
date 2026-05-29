<?php

namespace Config;

$routes = Services::routes();

// ── Main entry point ────────────────────────────────────────────────────────
$routes->get('daily_reporting',              'DailyReporting::dashboard', ['namespace' => 'DailyReporting\Controllers']);
$routes->get('daily_reporting/dashboard',    'DailyReporting::dashboard', ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/dashboard',   'DailyReporting::dashboard', ['namespace' => 'DailyReporting\Controllers']);

// ── List Data (appTable AJAX feed) ──────────────────────────────────────────
$routes->post('daily_reporting/list_data',   'DailyReporting::list_data', ['namespace' => 'DailyReporting\Controllers']);
$routes->get('daily_reporting/list_data',    'DailyReporting::list_data', ['namespace' => 'DailyReporting\Controllers']);

// ── Submit & View Report ─────────────────────────────────────────────────────
$routes->get('daily_reporting/submit',               'DailyReporting::submit',      ['namespace' => 'DailyReporting\Controllers']);
$routes->get('daily_reporting/submit/(:num)',        'DailyReporting::submit/$1',   ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/save_report',         'DailyReporting::save_report', ['namespace' => 'DailyReporting\Controllers']);
$routes->get('daily_reporting/view_report/(:num)',   'DailyReporting::view_report/$1', ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/update_status',       'DailyReporting::update_status',  ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/delete_report',       'DailyReporting::delete_report',  ['namespace' => 'DailyReporting\Controllers']);

// ── Pipeline / Kanban ────────────────────────────────────────────────────────
$routes->get('daily_reporting/pipeline',             'DailyReporting::pipeline',            ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/pipeline',            'DailyReporting::pipeline',            ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/pipeline_data',       'DailyReporting::pipeline_data',       ['namespace' => 'DailyReporting\Controllers']);
$routes->get('daily_reporting/pipeline_data',        'DailyReporting::pipeline_data',       ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/save_pipeline_status', 'DailyReporting::save_pipeline_status', ['namespace' => 'DailyReporting\Controllers']);

// ── Form Builder (admin only) ─────────────────────────────────────────────────
$routes->get('daily_reporting/form_builder',         'DailyReporting::form_builder',        ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/form_builder',        'DailyReporting::form_builder',        ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/field_modal_form',    'DailyReporting::field_modal_form',    ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/save_field',          'DailyReporting::save_field',          ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/delete_field',        'DailyReporting::delete_field',        ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/reorder_fields',      'DailyReporting::reorder_fields',      ['namespace' => 'DailyReporting\Controllers']);

// ── Departments (admin only) ──────────────────────────────────────────────────
$routes->get('daily_reporting/departments',             'DailyReporting::departments',           ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/departments',            'DailyReporting::departments',           ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/department_modal_form',  'DailyReporting::department_modal_form', ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/save_department',        'DailyReporting::save_department',       ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/delete_department',      'DailyReporting::delete_department',     ['namespace' => 'DailyReporting\Controllers']);

// ── Members management ────────────────────────────────────────────────────────
$routes->get('daily_reporting/members',                 'DailyReporting::members',               ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/members',                'DailyReporting::members',               ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/members_list_data',      'DailyReporting::members_list_data',     ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/member_modal_form',      'DailyReporting::member_modal_form',     ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/save_member',            'DailyReporting::save_member',           ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/delete_member',          'DailyReporting::delete_member',         ['namespace' => 'DailyReporting\Controllers']);

// ── AJAX Helpers ──────────────────────────────────────────────────────────────
$routes->post('daily_reporting/get_fields_for_dept', 'DailyReporting::get_fields_for_dept', ['namespace' => 'DailyReporting\Controllers']);

// ── Morning Briefing (v0.3) ───────────────────────────────────────────────────
$routes->get('daily_reporting/briefing',              'DailyReporting::briefing',            ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/briefing',             'DailyReporting::briefing',            ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/briefing_user_data',   'DailyReporting::briefing_user_data',  ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/save_task',            'DailyReporting::save_task',           ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/skip_task',            'DailyReporting::skip_task',           ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting/update_task_status',   'DailyReporting::update_task_status',  ['namespace' => 'DailyReporting\Controllers']);

// ── Settings ──────────────────────────────────────────────────────────────────
$routes->get('daily_reporting_settings',             'DailyReporting_settings::index',  ['namespace' => 'DailyReporting\Controllers']);
$routes->post('daily_reporting_settings/save_settings', 'DailyReporting_settings::save_settings', ['namespace' => 'DailyReporting\Controllers']);
// ── Registered during v0.4 upgrade (aligned with PreProduction) ──
$routes->post('daily_reporting/save_update', 'DailyReporting::save_update', ['namespace' => 'DailyReporting\Controllers']);
