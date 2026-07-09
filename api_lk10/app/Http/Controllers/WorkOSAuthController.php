<?php

namespace App\Http\Controllers;

use App\Http\Requests\BypassLoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use WorkOS\WorkOS;

class WorkOSAuthController extends Controller
{
    /**
     * Redirect the user to the WorkOS AuthKit Login Page.
     */
    public function login()
    {
        $apiKey = config('services.workos.api_key');
        $clientId = config('services.workos.client_id');
        $redirectUri = config('services.workos.redirect_uri');

        // Check if placeholders or empty keys are configured
        if (!$apiKey || !$clientId || $apiKey === 'sk_test_placeholder' || $clientId === 'client_placeholder') {
            return redirect('/login')->with('error', 'WorkOS API Keys are not configured. Please register at workos.com and insert your keys in the .env file, or use the Developer Bypass login below.');
        }

        try {
            $workos = new WorkOS($apiKey, $clientId);
            $authorizationUrl = $workos->userManagement()->getAuthorizationUrl(
                redirectUri: $redirectUri
            );

            return redirect($authorizationUrl);
        } catch (\Exception $e) {
            return redirect('/login')->with('error', 'Error generating WorkOS auth URL: ' . $e->getMessage());
        }
    }

    /**
     * Handle the callback redirection from WorkOS AuthKit.
     */
    public function authenticate(Request $request)
    {
        // 1. Input Validation - Ensure authorization 'code' is present
        $request->validate([
            'code' => 'required|string',
        ]);

        $code = $request->input('code');
        $apiKey = config('services.workos.api_key');
        $clientId = config('services.workos.client_id');

        try {
            $workos = new WorkOS($apiKey, $clientId);
            
            // Exchange authorization code for the authenticated session and user details
            $response = $workos->userManagement()->authenticateWithCode($code);
            $workosUser = $response->user;

            // 2. Find or create the user locally
            $role = User::determineRoleFromEmail($workosUser->email);

            $user = User::firstOrCreate(
                ['email' => $workosUser->email],
                [
                    'name' => trim(($workosUser->firstName ?? '') . ' ' . ($workosUser->lastName ?? '')) ?: 'WorkOS User',
                    'workos_id' => $workosUser->id,
                    'role' => $role,
                ]
            );

            // Update workos_id if it wasn't set (e.g. user previously created locally)
            if (!$user->workos_id) {
                $user->update(['workos_id' => $workosUser->id]);
            }

            // Log the user into the local session
            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->intended('/dashboard')->with('success', 'Logged in successfully via WorkOS AuthKit!');
        } catch (\Exception $e) {
            return redirect('/login')->with('error', 'Authentication failed: ' . $e->getMessage());
        }
    }

    /**
     * Developer bypass to test login roles locally without WorkOS keys.
     */
    public function bypassLogin(BypassLoginRequest $request)
    {
        $role = $request->input('role');
        $email = $role . '@gmail.com';
        $name = ucfirst($role) . ' User (Developer Bypass)';

        // Find or create local user
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'role' => $role,
                'workos_id' => 'bypass_' . $role,
            ]
        );

        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/dashboard')->with('success', 'Logged in via Developer Bypass as: ' . strtoupper($role));
    }

    /**
     * Log out the authenticated user.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('success', 'Logged out successfully.');
    }
}
