<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WorkOSAuthController;
use App\Http\Controllers\GoogleAuthController;
use Illuminate\Support\Facades\Auth;

// Root route redirects to login or dashboard depending on authentication status
Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }
    return redirect()->route('login');
});

// Guest-only routes
Route::middleware('guest')->group(function () {
    Route::get('/login', function () {
        return view('login');
    })->name('login');

    Route::get('/login/workos', [WorkOSAuthController::class, 'login'])->name('login.workos');
    Route::post('/login/bypass', [WorkOSAuthController::class, 'bypassLogin'])->name('login.bypass');
    Route::get('/authenticate', [WorkOSAuthController::class, 'authenticate'])->name('authenticate.callback');
    
    // Google OAuth Routes
    Route::get('/login/google', [GoogleAuthController::class, 'redirectToGoogle'])->name('login.google');
    Route::get('/login/google/callback', [GoogleAuthController::class, 'handleGoogleCallback'])->name('login.google.callback');
});

// Authenticated protected routes
Route::middleware('auth')->group(function () {
    // General Dashboard (Unified preview layout)
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    // Admin Dashboard (Protected by check_role:admin)
    Route::get('/admin/dashboard', function () {
        return view('dashboard');
    })->middleware('check_role:admin')->name('admin.dashboard');

    // Staff Dashboard (Protected by check_role:admin,staff)
    Route::get('/staff/dashboard', function () {
        return view('dashboard');
    })->middleware('check_role:admin,staff')->name('staff.dashboard');

    // Customer Dashboard (Protected by check_role:customer)
    Route::get('/customer/dashboard', function () {
        return view('dashboard');
    })->middleware('check_role:customer')->name('customer.dashboard');

    // Logout Action
    Route::post('/logout', [WorkOSAuthController::class, 'logout'])->name('logout');
});

// Simple JSON API Endpoint (requires authenticated user)
Route::get('/api/user', function () {
    $user = Auth::user();

    if (!$user) {
        return response()->json([
            'status' => 'error',
            'message' => 'Unauthenticated. Please log in first.'
        ], 401);
    }

    return response()->json([
        'status' => 'success',
        'timestamp' => now()->toIso8601String(),
        'app_version' => '1.0.0-WorkOS-Google',
        'session' => [
            'id' => session()->getId(),
            'expires_in_minutes' => config('session.lifetime'),
        ],
        'user' => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'workos_id' => $user->workos_id,
            'google_id' => $user->google_id,
            'created_at' => $user->created_at->toIso8601String(),
        ]
    ]);
})->name('api.user');

