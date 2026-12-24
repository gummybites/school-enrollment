<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('login', 'Auth::form');
$routes->post('login', 'Auth::login');

// Any signed-in user. Student accounts are limited to their own records in the controllers.
$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->post('logout', 'Auth::logout');
    $routes->get('/', 'Dashboard::index');
    $routes->get('students/(:num)', 'Students::show/$1');
    $routes->post('students/(:num)/enroll', 'Enrollments::open/$1');
    $routes->get('enrollments/(:num)', 'Enrollments::show/$1');
    $routes->post('enrollments/(:num)/add', 'Enrollments::add/$1');
    $routes->post('enrollments/(:num)/remove', 'Enrollments::remove/$1');
    $routes->get('enrollments/(:num)/preview/(:num)', 'Enrollments::preview/$1/$2');
    $routes->post('enrollments/(:num)/finalize', 'Enrollments::finalize/$1');
    $routes->get('enrollments/(:num)/print', 'Enrollments::printForm/$1');
});

$routes->group('', ['filter' => 'auth:admin,registrar'], static function (RouteCollection $routes): void {
    $routes->get('students', 'Students::index');
    $routes->get('students/new', 'Students::new');
    $routes->post('students', 'Students::create');
    $routes->get('students/(:num)/edit', 'Students::edit/$1');
    $routes->post('students/(:num)', 'Students::update/$1');
    $routes->post('students/(:num)/grades', 'Students::grade/$1');
    $routes->get('enrollments', 'Enrollments::index');
    $routes->post('enrollments/(:num)/reopen', 'Enrollments::reopen/$1');
    $routes->post('enrollments/(:num)/cancel', 'Enrollments::cancel/$1');
    $routes->get('subjects', 'Subjects::index');
    $routes->get('sections', 'Sections::index');
});

$routes->group('', ['filter' => 'auth:admin'], static function (RouteCollection $routes): void {
    $routes->get('subjects/new', 'Subjects::form');
    $routes->get('subjects/(:num)/edit', 'Subjects::form/$1');
    $routes->post('subjects', 'Subjects::save');
    $routes->post('subjects/(:num)', 'Subjects::save/$1');
    $routes->get('sections/new', 'Sections::form');
    $routes->get('sections/(:num)/edit', 'Sections::form/$1');
    $routes->post('sections', 'Sections::save');
    $routes->post('sections/(:num)', 'Sections::save/$1');
    $routes->get('fees', 'Fees::index');
    $routes->post('fees', 'Fees::save');
    $routes->get('users', 'Users::index');
    $routes->post('users', 'Users::create');
    $routes->post('users/(:num)', 'Users::update/$1');
});
