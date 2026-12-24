<?php

namespace App\Controllers;

use App\Models\StudentModel;

class Students extends BaseController
{
    public function index()
    {
        $q    = trim((string) $this->request->getGet('q'));
        $data = ['q' => $q, 'students' => (new StudentModel())->search($q)];

        // The search box asks for just the table rows.
        return view($this->request->isAJAX() ? 'students/_rows' : 'students/index', $data);
    }

    public function show(int $id)
    {
        $this->authorizeStudent($id);
        $db      = db_connect();
        $student = $this->notFoundUnless($db->table('students s')
            ->select('s.*, p.code AS program, p.name AS program_name')
            ->join('programs p', 'p.id = s.program_id')
            ->where('s.id', $id)->get()->getRowArray());

        return view('students/show', [
            'student' => $student,
            'term'    => $this->activeTerm(),
            'grades'  => $db->table('student_grades g')->select('g.*, j.code, j.title, t.code AS term_code')
                ->join('subjects j', 'j.id = g.subject_id')->join('terms t', 't.id = g.term_id')
                ->where('g.student_id', $id)->orderBy('t.code')->orderBy('j.code')->get()->getResultArray(),
            'enrollments' => $db->table('enrollments e')->select('e.*, t.name AS term_name')
                ->join('terms t', 't.id = e.term_id')->where('e.student_id', $id)->orderBy('t.code', 'DESC')->get()->getResultArray(),
            'subjects' => $db->table('subjects')->orderBy('code')->get()->getResultArray(),
            'terms'    => $db->table('terms')->orderBy('code', 'DESC')->get()->getResultArray(),
        ]);
    }

    public function new()
    {
        return $this->form(null);
    }

    public function edit(int $id)
    {
        return $this->form($this->notFoundUnless((new StudentModel())->find($id)));
    }

    public function create()
    {
        $model = new StudentModel();
        $id    = $model->insert($this->input(), true);
        if ($id === false) {
            return $this->backWithErrors($model->errors());
        }

        // Derived from the id, so two registrars can never be given the same number.
        db_connect()->table('students')->where('id', $id)->update(['student_no' => sprintf('%s-%05d', date('Y'), $id)]);

        return redirect()->to("/students/{$id}")->with('message', 'Student record created');
    }

    public function update(int $id)
    {
        $model = new StudentModel();
        $this->notFoundUnless($model->find($id));

        if (! $model->update($id, $this->input())) {
            return $this->backWithErrors($model->errors());
        }

        return redirect()->to("/students/{$id}")->with('message', 'Student record saved');
    }

    public function grade(int $id)
    {
        $this->notFoundUnless((new StudentModel())->find($id));

        if (! $this->validate([
            'subject_id' => 'required|is_not_unique[subjects.id]',
            'term_id'    => 'required|is_not_unique[terms.id]',
            'remarks'    => 'required|in_list[passed,failed,incomplete]',
            'grade'      => 'permit_empty|decimal|greater_than_equal_to[1]|less_than_equal_to[5]',
        ])) {
            return $this->backWithErrors($this->validator->getErrors());
        }

        $data = $this->validator->getValidated() + ['student_id' => $id];
        $data['grade'] = ($data['grade'] ?? '') === '' ? null : $data['grade'];
        db_connect()->table('student_grades')->upsert($data);

        return redirect()->to("/students/{$id}")->with('message', 'Grade recorded');
    }

    private function form(?array $student): string
    {
        return view('students/form', [
            'student'  => $student,
            'programs' => db_connect()->table('programs')->orderBy('code')->get()->getResultArray(),
        ]);
    }

    private function input(): array
    {
        $fields = ['first_name', 'middle_name', 'last_name', 'birth_date', 'sex', 'email', 'contact_no', 'address', 'program_id', 'year_level', 'status'];
        // Only an administrator may grant a discount.
        if (has_role('admin')) {
            $fields[] = 'scholarship_percent';
        }

        $input = [];

        foreach ($fields as $field) {
            $value = $this->request->getPost($field);
            if (is_string($value)) {
                $input[$field] = trim($value);
            }
        }

        if (($input['scholarship_percent'] ?? null) === '') {
            $input['scholarship_percent'] = '0';
        }

        return $input;
    }
}
