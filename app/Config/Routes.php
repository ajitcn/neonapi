<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

//home
$routes->group('api/v1', function($routes) {

	//$routes->post('create', 'Api\Member::create');
	$routes->get('home/initial-app-data', 'Api\ApiRequest::initialAppData');
	//$routes->get('edit/(:num)', 'Api\Member::edit/$1');
	//$routes->put('update/(:num)', 'Api\Member::update/$1'); 

});

//member routes
$routes->group('api/v1/member', function($routes) {

	$routes->post('create', 'Api\Member::create');
	$routes->get('show/(:num)', 'Api\Member::show/$1');
	$routes->get('edit/(:num)', 'Api\Member::edit/$1');
	$routes->put('update/(:num)', 'Api\Member::update/$1'); 

});

//auth routes
$routes->group('api/v1/auth', function($routes) {

	$routes->post('member-verification', 'Api\Auth::memberVerification');
	$routes->post('otp-verification', 'Api\Auth::otpVerification');
	$routes->post('logout', 'Api\Auth::logout');
	// $routes->get('show/(:num)', 'Api\Member::show/$1');
	// $routes->get('edit/(:num)', 'Api\Member::edit/$1');
	// $routes->put('update/(:num)', 'Api\Member::update/$1'); 
	
});

//cashfree payment gateway routes
$routes->group('api/v1/cashfree', function($routes) {

	$routes->post('create', 'Api\CashfreeApi::create');
	$routes->get('verify/(:any)', 'Api\CashfreeApi::verify/$1');
	$routes->post('webhook', 'Api\CashfreeApi::webhook');
	 
	
});


//phonepe payment gateway routes
$routes->group('api/v1/phonepe', function($routes) {

	$routes->post('create', 'Api\PhonepeApi::create');
	$routes->post('callback', 'Api\PhonepeApi::callback');
	$routes->get('status/(:any)', 'Api\PhonepeApi::status/$1');
	 
	
});

//paypal payment gateway routes
$routes->group('api/v1/paypal', function($routes) {

	$routes->post('create', 'Api\PaypalApi::create');
	$routes->post('success', 'Api\PaypalApi::success');
	$routes->get('cancel', 'Api\PaypalApi::cancel');
	 
	
});
