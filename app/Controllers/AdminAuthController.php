<?php

namespace App\Controllers;

use App\Libraries\LoginAttemptLimiter;

class AdminAuthController extends BaseController
{
    public function login()
    {
        if (auth()->loggedIn()) {
            if (auth()->user()->inGroup('admin')) {
                return redirect()->to(site_url('admin/dashboard'));
            }

            return redirect()->to(site_url('dashboard'))
                ->with('error', 'Sign out of your current account before using administrator sign-in.');
        }

        return view('auth/admin_login', [
            'username' => old('username', ''),
        ]);
    }

    public function authenticate()
    {
        if (auth()->loggedIn()) {
            return redirect()->to(site_url('dashboard'))
                ->with('error', 'Sign out of your current account before using administrator sign-in.');
        }

        if (! $this->validate([
            'username' => 'required|max_length[255]',
            'password' => 'required|max_length[255]',
        ])) {
            return redirect()->back()->with('error', 'Enter a valid administrator username and password.');
        }

        $username = trim((string) $this->request->getPost('username'));
        $limiter = new LoginAttemptLimiter();
        $ipAddress = $this->request->getIPAddress();

        $lockoutExpiresAt = $limiter->lockoutExpiresAt($username, $ipAddress);
        if ($lockoutExpiresAt !== null) {
            return redirect()->back()
                ->with('error', LoginAttemptLimiter::LOCKOUT_MESSAGE)
                ->with('lockoutUntil', $lockoutExpiresAt);
        }

        $remember = $this->request->getPost('remember') === '1';
        $authenticator = auth('session')->getAuthenticator();
        $result = $authenticator->remember($remember)->attempt([
            'username' => $username,
            'password' => (string) $this->request->getPost('password'),
        ]);

        if (! $result->isOK()) {
            $lockoutExpiresAt = $limiter->lockoutExpiresAt($username, $ipAddress);
            if ($lockoutExpiresAt !== null) {
                return redirect()->back()
                    ->with('error', LoginAttemptLimiter::LOCKOUT_MESSAGE)
                    ->with('lockoutUntil', $lockoutExpiresAt);
            }

            return redirect()->back()->with('error', 'The administrator username or password is incorrect.');
        }

        if (! auth()->user()->inGroup('admin')) {
            auth()->logout();

            return redirect()->to(site_url('admin'))
                ->with('error', 'This sign-in page is for administrator accounts only.')
                ->withCookies();
        }

        return redirect()->to(site_url('admin/dashboard'))->withCookies();
    }
}
