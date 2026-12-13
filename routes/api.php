<?php
declare(strict_types=1);

use App\Controllers\AccountController;
use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\ClubController;
use App\Controllers\DashboardController;
use App\Controllers\EventController;
use App\Controllers\MembershipController;
use App\Controllers\PublicController;

/**
 * Declarative API action table mapping action names to [HTTP method, Controller, handler].
 */
return [
    // Public & Authentication
    'me'                 => ['GET',  AuthController::class,       'me'],
    'public-data'        => ['GET',  PublicController::class,     'data'],
    'register'           => ['POST', AuthController::class,       'register'],
    'verify-otp'         => ['POST', AuthController::class,       'verifyOtp'],
    'resend-otp'         => ['POST', AuthController::class,       'resendOtp'],
    'login'              => ['POST', AuthController::class,       'login'],
    'logout'             => ['POST', AuthController::class,       'logout'],

    // Dashboards
    'dashboard'          => ['GET',  DashboardController::class,  'index'],

    // Clubs
    'clubs'              => ['GET',  ClubController::class,       'list'],
    'club-detail'        => ['GET',  ClubController::class,       'detail'],
    'club-profile-data'  => ['GET',  ClubController::class,       'profileData'],
    'club-profile'       => ['POST', ClubController::class,       'updateProfile'],

    // AEI Administration
    'admin-students'     => ['GET',  AdminController::class,      'students'],
    'student-review'     => ['POST', AdminController::class,      'reviewStudent'],
    'admin-clubs'        => ['GET',  AdminController::class,      'clubs'],
    'club-create'        => ['POST', AdminController::class,      'createClub'],
    'club-toggle'        => ['POST', AdminController::class,      'toggleClub'],
    'admin-events'       => ['GET',  AdminController::class,      'events'],
    'event-review'       => ['POST', AdminController::class,      'reviewEvent'],

    // Memberships
    'memberships'        => ['GET',  MembershipController::class, 'list'],
    'membership-request' => ['POST', MembershipController::class, 'request'],
    'membership-cancel'  => ['POST', MembershipController::class, 'cancel'],
    'membership-review'  => ['POST', MembershipController::class, 'review'],

    // Events & Attendance
    'events'             => ['GET',  EventController::class,      'list'],
    'event-create'       => ['POST', EventController::class,      'create'],
    'event-detail'       => ['GET',  EventController::class,      'detail'],
    'event-register'     => ['POST', EventController::class,      'register'],
    'event-participants' => ['GET',  EventController::class,      'participants'],
    'attendance'         => ['POST', EventController::class,      'attendance'],

    // User Account & Notifications
    'profile-update'     => ['POST', AccountController::class,    'updateProfile'],
    'change-password'    => ['POST', AccountController::class,    'changePassword'],
    'notifications'      => ['GET',  AccountController::class,    'notifications'],
    'notification-read'  => ['POST', AccountController::class,    'markNotificationRead'],
];
