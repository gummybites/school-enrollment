<?php

namespace App\Controllers;

class Auth extends BaseController
{
    public function form()
    {
        return current_user() === null ? view('auth/login') : redirect()->to('/');
    }

    public function login()
    {
        // 10 attempts a minute per address slows down password guessing.
        if (! service('throttler')->check('login_' . md5($this->request->getIPAddress()), 10, MINUTE)) {
            return redirect()->to('/login')->with('errors', ['Too many attempts. Wait a minute and try again.']);
        }

        $username = (string) $this->request->getPost('username');
        $user     = db_connect()->table('users')->where(['username' => $username, 'is_active' => 1])->get()->getRowArray();

        if ($user === null || ! password_verify((string) $this->request->getPost('password'), $user['password_hash'])) {
            return redirect()->to('/login')->withInput()->with('errors', ['Wrong username or password.']);
        }

        session()->regenerate(true);
        session()->set('user_id', $user['id']);

        return redirect()->to('/');
    }

    public function logout()
    {
        session()->destroy();

        return redirect()->to('/login');
    }
}
