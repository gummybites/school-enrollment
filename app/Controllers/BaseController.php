<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    // protected $session;

    /**
     * @param CLIRequest|IncomingRequest $request
     *
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        $this->helpers = ['form', 'url', 'auth', 'school'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

    }

    protected function activeTerm(): array
    {
        return db_connect()->table('terms')->where('is_active', 1)->get()->getRowArray()
            ?? throw new \RuntimeException('No active term is configured');
    }

    /** Staff may open any student; a student account only its own. */
    protected function authorizeStudent(int $studentId): void
    {
        $user = current_user();
        if ($user['role'] === 'student' && (int) $user['student_id'] !== $studentId) {
            // 404 rather than 403, so ids cannot be probed.
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }

    protected function notFoundUnless(?array $row): array
    {
        return $row ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    protected function backWithErrors(array|string $errors)
    {
        return redirect()->back()->withInput()->with('errors', (array) $errors);
    }
}
