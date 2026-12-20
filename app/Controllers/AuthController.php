<?php

namespace App\Controllers;

use App\Libraries\LoginAttemptLimiter;
use App\Models\UserModel;

class AuthController extends BaseController
{
    public function login()
    {
        if (auth()->loggedIn()) {
            return redirect()->to(site_url('dashboard'));
        }

        return view('auth/login', [
            'username' => old('username', ''),
            'errors'   => session('validationErrors') ?? [],
        ]);
    }

    public function authenticate()
    {
        $rules = [
            'username' => 'required|max_length[255]',
            'password' => 'required|max_length[255]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('validationErrors', $this->validator->getErrors());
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

            return redirect()->back()->with('error', 'The username or password is incorrect.');
        }

        $user = auth()->user();

        if ($user->inGroup('admin')) {
            auth()->logout();

            return redirect()->to(site_url('admin'))
                ->with('error', 'Use the administrator sign-in page.')
                ->withCookies();
        }

        if (! $user->inGroup('registrar', 'instructor', 'student')) {
            auth()->logout();

            return redirect()->back()
                ->with('error', 'This account does not have a supported role.')
                ->withCookies();
        }

        if ($user->inGroup('student') && ! db_connect()->table('students')->where('student_id', $user->role_id)->countAllResults()) {
            auth()->logout();

            return redirect()->back()
                ->with('error', 'This student account is not linked to a student record.')
                ->withCookies();
        }

        if ($user->inGroup('instructor') && ! db_connect()->table('instructors')->where('instructor_id', $user->role_id)->countAllResults()) {
            auth()->logout();

            return redirect()->back()
                ->with('error', 'This instructor account is not linked to an instructor record.')
                ->withCookies();
        }

        return redirect()->to(site_url('dashboard'))->withCookies();
    }

    public function logout()
    {
        auth()->logout();

        return redirect()->to(site_url('login'))->with('message', 'You have been signed out.');
    }

    public function password()
    {
        return view('auth/change_password');
    }

    public function updatePassword()
    {
        $rules = [
            'current_password' => 'required|max_length[255]',
            'password'         => 'permit_empty|min_length[8]|max_length[255]',
            'password_confirm' => 'permit_empty|matches[password]',
            'username'         => 'required|max_length[255]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('error', 'Enter the required account details and use a password of at least 8 characters.');
        }

        $user = auth()->user();
        $identity = $user->getEmailIdentity();
        $currentPassword = (string) $this->request->getPost('current_password');

        if ($identity === null || $identity->secret2 === null || ! service('passwords')->verify($currentPassword, $identity->secret2)) {
            return redirect()->back()->with('error', 'Your current password is incorrect.');
        }

        $newUsername = trim((string) $this->request->getPost('username'));
        $existing = model(UserModel::class)
            ->where('username', $newUsername)
            ->where('id !=', $user->id)
            ->first();

        if ($existing !== null) {
            return redirect()->back()->withInput()->with('error', 'That username is already in use.');
        }

        $newPassword = trim((string) $this->request->getPost('password'));
        if ($newPassword !== '') {
            $passwordCheck = service('passwords')->check($newPassword, $user);
            if (! $passwordCheck->isOK()) {
                return redirect()->back()->with('error', $passwordCheck->reason());
            }
            $user->setPassword($newPassword);
        }

        $user->username = $newUsername;
        if (! model(UserModel::class)->save($user)) {
            return redirect()->back()->withInput()->with('error', 'The account details could not be saved.');
        }

        return redirect()->to(site_url('account/password'))->with('message', 'Your account details have been updated.');
    }
}
