<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** "auth" requires a login; "auth:admin,registrar" also requires one of those roles. */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        helper('auth');
        $user = current_user();

        if ($user === null) {
            return $request->isAJAX()
                ? service('response')->setStatusCode(401)->setJSON(['ok' => false, 'message' => 'Please sign in again'])
                : redirect()->to('/login');
        }

        if ($arguments !== null && ! in_array($user['role'], $arguments, true)) {
            return service('response')->setStatusCode(403)->setBody(view('errors/forbidden'));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
