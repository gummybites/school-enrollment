<?php

namespace App\Controllers;

use App\Services\EnrollmentException;
use App\Services\EnrollmentService;

class Enrollments extends BaseController
{
    public function index()
    {
        $term = $this->activeTerm();

        return view('enrollments/index', [
            'term'        => $term,
            'enrollments' => db_connect()->table('enrollments e')
                ->select('e.id, e.status, s.student_no, s.first_name, s.middle_name, s.last_name, a.total_units, a.total')
                ->join('students s', 's.id = e.student_id')
                ->join('assessments a', 'a.enrollment_id = e.id', 'left')
                ->where('e.term_id', $term['id'])->orderBy('s.last_name')->get()->getResultArray(),
        ]);
    }

    public function open(int $studentId)
    {
        $this->authorizeStudent($studentId);

        try {
            $id = (new EnrollmentService())->open($studentId, (int) $this->activeTerm()['id']);
        } catch (EnrollmentException $e) {
            return $this->backWithErrors($e->getMessage());
        }

        return redirect()->to("/enrollments/{$id}");
    }

    public function show(int $id)
    {
        return view('enrollments/show', $this->pageData($this->find($id)));
    }

    public function add(int $id)
    {
        return $this->change($id, 'Subject added', static fn (EnrollmentService $s, int $section) => $s->addSection($id, $section));
    }

    public function remove(int $id)
    {
        return $this->change($id, 'Subject removed', static fn (EnrollmentService $s, int $section) => $s->removeSection($id, $section));
    }

    public function preview(int $id, int $planId)
    {
        $this->find($id);

        try {
            return view('enrollments/_fees', ['fees' => (new EnrollmentService())->preview($id, $planId)]);
        } catch (EnrollmentException $e) {
            return $this->response->setStatusCode(404)->setBody(esc($e->getMessage()));
        }
    }

    public function finalize(int $id)
    {
        $this->find($id);

        return $this->act($id, 'Enrollment assessed', static fn (EnrollmentService $s) => $s->finalize($id, (int) service('request')->getPost('plan_id')));
    }

    public function reopen(int $id)
    {
        $this->find($id);

        return $this->act($id, 'Enrollment reopened', static fn (EnrollmentService $s) => $s->reopen($id));
    }

    public function cancel(int $id)
    {
        $this->find($id);

        return $this->act($id, 'Enrollment cancelled and slots released', static fn (EnrollmentService $s) => $s->cancel($id));
    }

    public function printForm(int $id)
    {
        $enrollment = $this->find($id);
        if ($enrollment['status'] !== 'assessed') {
            return redirect()->to("/enrollments/{$id}")->with('errors', ['Assess the enrollment before printing the registration form.']);
        }

        return view('enrollments/print', [
            'enrollment' => $enrollment,
            'load'       => (new EnrollmentService())->load($id),
        ] + $this->assessment($id));
    }

    /** The enrollment joined with its student and term, if this user may see it. */
    private function find(int $id): array
    {
        $row = $this->notFoundUnless(db_connect()->table('enrollments e')
            ->select('e.*, s.student_no, s.first_name, s.middle_name, s.last_name, s.year_level, s.scholarship_percent, p.code AS program, t.name AS term_name')
            ->join('students s', 's.id = e.student_id')
            ->join('programs p', 'p.id = s.program_id')
            ->join('terms t', 't.id = e.term_id')
            ->where('e.id', $id)->get()->getRowArray());

        $this->authorizeStudent((int) $row['student_id']);

        return $row;
    }

    private function assessment(int $id): array
    {
        $db         = db_connect();
        $assessment = $db->table('assessments a')->select('a.*, p.name AS plan_name')
            ->join('payment_plans p', 'p.id = a.plan_id')
            ->where('a.enrollment_id', $id)->get()->getRowArray();

        if ($assessment === null) {
            return ['assessment' => null, 'lines' => [], 'installments' => []];
        }

        return [
            'assessment'   => $assessment,
            'lines'        => $db->table('assessment_lines')->where('assessment_id', $assessment['id'])->orderBy('line_no')->get()->getResultArray(),
            'installments' => $db->table('installments')->where('assessment_id', $assessment['id'])->orderBy('seq')->get()->getResultArray(),
        ];
    }

    private function pageData(array $enrollment): array
    {
        $id      = (int) $enrollment['id'];
        $service = new EnrollmentService();
        $plans   = db_connect()->table('payment_plans')->orderBy('id')->get()->getResultArray();
        $draft   = $enrollment['status'] === 'draft';
        $load    = $service->load($id);

        return [
            'enrollment' => $enrollment,
            'load'       => $load,
            'offerings'  => $draft ? $service->offerings($id) : [],
            'plans'      => $plans,
            'fees'       => $draft && $load !== [] ? $service->preview($id, (int) $plans[0]['id']) : null,
        ] + $this->assessment($id);
    }

    /** AJAX add/remove: answer with a message and the re-rendered builder. */
    private function change(int $id, string $success, callable $action)
    {
        $enrollment = $this->find($id);
        $ok         = true;
        $message    = $success;

        try {
            $action(new EnrollmentService(), (int) $this->request->getPost('section_id'));
        } catch (EnrollmentException $e) {
            $ok      = false;
            $message = $e->getMessage();
        }

        return $this->response->setStatusCode($ok ? 200 : 409)->setJSON([
            'ok'      => $ok,
            'message' => $message,
            'html'    => view('enrollments/_builder', $this->pageData($enrollment)),
        ]);
    }

    private function act(int $id, string $success, callable $action)
    {
        try {
            $action(new EnrollmentService());
        } catch (EnrollmentException $e) {
            return redirect()->to("/enrollments/{$id}")->with('errors', [$e->getMessage()]);
        }

        return redirect()->to("/enrollments/{$id}")->with('message', $success);
    }
}
