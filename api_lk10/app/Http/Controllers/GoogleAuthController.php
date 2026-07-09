<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;

class GoogleAuthController extends Controller
{
    /**
     * Redirect the user to the Google OAuth Page.
     */
    public function redirectToGoogle()
    {
        $clientId = config('services.google.client_id');
        $clientSecret = config('services.google.client_secret');

        // Check if placeholders or empty keys are configured
        if (!$clientId || !$clientSecret || $clientId === 'your-google-client-id' || $clientSecret === 'your-google-client-secret') {
            return redirect('/login')->with('error', 'Google OAuth credentials are not configured. Please insert your keys in the .env file.');
        }

        try {
            return Socialite::driver('google')->redirect();
        } catch (\Exception $e) {
            return redirect('/login')->with('error', 'Error generating Google auth URL: ' . $e->getMessage());
        }
    }

    /**
     * Handle the callback redirection from Google.
     */
    public function handleGoogleCallback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Laravel\Socialite\Two\InvalidStateException $e) {
            \Illuminate\Support\Facades\Log::error('Google Auth State Mismatch: ', ['exception' => $e]);
            return redirect('/login')->with('error', 'Google Authentication failed: State mismatch (Invalid State). Please try again.');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Google Auth General Error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect('/login')->with('error', 'Google Authentication failed: ' . ($e->getMessage() ?: get_class($e)));
        }

        // Find or create local user
        $user = User::where('google_id', $googleUser->getId())->first();

        if (!$user) {
            // Check if user with this email already exists (e.g. registered via WorkOS or local bypass)
            $user = User::where('email', $googleUser->getEmail())->first();

            if ($user) {
                // Link the google_id to the existing user account
                $user->update([
                    'google_id' => $googleUser->getId(),
                ]);
            } else {
                // Create a new user with Google details
                $role = User::determineRoleFromEmail($googleUser->getEmail());
                $user = User::create([
                    'name' => $googleUser->getName() ?: 'Google User',
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'role' => $role,
                ]);
            }
        }

        // Log the user into the local session
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended('/dashboard')->with('success', 'Logged in successfully via Google!');
    }
}
