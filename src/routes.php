<?php
declare(strict_types=1);

// [method, path, 'Controller@action', roles]   roles: [] = public, ['*'] = any signed-in user, or a role list.
$staffCatalog = ['registrar', 'dean', 'council'];
$gradeViewers = ['academic_affairs', 'registrar', 'dean', 'council'];

return [
    // --- Auth ---
    ['GET',  '/login',            'Auth@loginForm',     []],
    ['POST', '/login',            'Auth@login',         []],
    ['POST', '/logout',           'Auth@logout',        ['*']],
    ['GET',  '/activate',         'Auth@activateForm',  []],
    ['POST', '/activate',         'Auth@activate',      []],
    ['GET',  '/verify',           'Auth@verifyForm',    ['student']],
    ['POST', '/verify',           'Auth@verify',        ['student']],
    ['POST', '/verify/resend',    'Auth@verifyResend',        ['student']],
    ['GET',  '/password',         'Auth@passwordForm',  ['*']],
    ['POST', '/password',         'Auth@password',      ['*']],
    ['GET',  '/lang/{code}',      'Auth@lang',          []],

    // --- Home ---
    ['GET',  '/',                 'Home@index',         ['*']],

    // --- Student documents ---
    ['GET',  '/documents',                 'Documents@index',         ['student']],
    ['POST', '/documents/upload',          'Documents@upload',        ['student']],
    ['POST', '/documents/change-request',  'Documents@changeRequest', ['student']],
    ['GET',  '/files/document/{id}',       'Documents@file',          ['student', 'registrar']],
    ['GET',  '/files/plan/{id}',           'Catalog@planFile',        ['*']],

    // --- Registrar: documents review ---
    ['GET',  '/review/documents',                  'Review@index',       ['registrar']],
    ['GET',  '/review/documents/{id}',             'Review@show',        ['registrar']],
    ['POST', '/review/document/{id}/decide',       'Review@decide',      ['registrar']],
    ['POST', '/review/documents/{id}/equivalence', 'Review@equivalence', ['registrar']],
    ['POST', '/review/change/{id}/decide',         'Review@changeDecide', ['registrar']],

    // --- Students (admission) ---
    ['GET',  '/students',               'Students@index',   ['admission', 'registrar']],
    ['POST', '/students/create',        'Students@create',  ['admission', 'registrar']],
    ['POST', '/students/import',        'Students@import',  ['admission', 'registrar']],
    ['POST', '/students/{id}/update',   'Students@update',  ['admission', 'registrar']],
    ['GET',  '/templates/students',     'Students@template', ['admission', 'registrar']],

    // --- Catalog: terms, courses, plans ---
    ['GET',  '/catalog/courses',         'Catalog@courses',       $staffCatalog],
    ['POST', '/catalog/courses/save',    'Catalog@courseSave',    $staffCatalog],
    ['POST', '/catalog/courses/import',  'Catalog@courseImport',  $staffCatalog],
    ['GET',  '/templates/courses',       'Catalog@courseTemplate', $staffCatalog],
    ['GET',  '/catalog/terms',           'Catalog@terms',         $staffCatalog],
    ['POST', '/catalog/terms/save',      'Catalog@termSave',      $staffCatalog],
    ['POST', '/catalog/terms/{id}/toggle', 'Catalog@termToggle',  $staffCatalog],
    ['GET',  '/catalog/plans',           'Catalog@plans',         $staffCatalog],
    ['POST', '/catalog/plans/upload',    'Catalog@planUpload',    $staffCatalog],

    // --- Registration of courses ---
    ['GET',  '/registration',                 'Registration@form',     ['student']],
    ['POST', '/registration/save',            'Registration@save',     ['student']],
    ['GET',  '/registration/{id}/print',      'Registration@print',    ['student', 'advisor', 'dept_head', 'registrar', 'dean', 'council']],
    ['GET',  '/approvals',                    'Registration@queue',    ['advisor', 'dept_head', 'registrar']],
    ['POST', '/approvals/{id}/decide',        'Registration@decide',   ['advisor', 'dept_head', 'registrar']],

    // --- Grades ---
    ['GET',  '/grades',                       'Grades@index',    $gradeViewers],
    ['POST', '/grades/upload',                'Grades@upload',   ['academic_affairs']],
    ['GET',  '/grades/{id}',                  'Grades@show',     $gradeViewers],
    ['POST', '/grades/{id}/advance',          'Grades@advance',  $gradeViewers],
    ['GET',  '/templates/grades',             'Grades@template', ['academic_affairs']],
    ['GET',  '/files/grades/{id}',            'Grades@file',     ['academic_affairs', 'registrar']],

    // --- Student results & appeals ---
    ['GET',  '/results',                      'Results@index',   ['student']],
    ['POST', '/results/{id}/appeal',          'Results@appeal',  ['student']],

    // --- Appeals (staff) ---
    ['GET',  '/appeals',                      'Appeals@index',   ['dean', 'council', 'academic_affairs', 'dept_head']],
    ['POST', '/appeals/{id}/decide',          'Appeals@decide',  ['dean', 'council']],
    ['POST', '/appeals/{id}/correct',         'Appeals@correct', ['academic_affairs']],

    // --- Reports / audit / admin ---
    ['GET',  '/reports',                      'Reports@index',   ['registrar', 'dean', 'council', 'academic_affairs']],
    ['GET',  '/reports/grades.xlsx',          'Reports@gradesXlsx', ['registrar', 'dean', 'council', 'academic_affairs']],
    ['GET',  '/audit',                        'Admin@audit',     ['registrar', 'dean', 'council']],
    ['GET',  '/admin/users',                  'Admin@users',     ['it_admin']],
    ['POST', '/admin/users/create',           'Admin@userCreate', ['it_admin']],
    ['POST', '/admin/users/{id}/reset',       'Admin@userReset', ['it_admin']],
    ['POST', '/admin/users/{id}/toggle',      'Admin@userToggle', ['it_admin']],
    ['GET',  '/admin/health',                 'Admin@health',    ['it_admin']],
];
