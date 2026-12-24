<?php

namespace App\Controllers;

class Users extends BaseController
{
    public function index()
    {
        $db = db_connect();

        return view('users/index', [
            'users' => $db->table('users u')->select('u.id, u.username, u.full_name, u.role, u.is_active, s.student_no')
                ->join('students s', 's.id = u.student_id', 'left')->orderBy('u.role')->orderBy('u.username')->get()->getResultArray(),
            'students' => $db->table('students s')->select('s.*')->join('users u', 'u.student_id = s.id', 'left')
                ->where('u.id', null)->orderBy('s.last_name')->get()->getResultArray(),
        ]);
    }

    public function create()
    {
        $rules = [
            'username'  => 'required|alpha_numeric_punct|min_length[3]|max_length[40]|is_unique[users.username]',
            'full_name' => 'required|max_length[120]',
            'role'      => 'required|in_list[admin,registrar,student]',
            'password'  => 'required|min_length[10]|max_length[72]',
        ];
        if ($this->request->getPost('role') === 'student') {
            $rules['student_id'] = 'required|is_not_unique[students.id]|is_unique[users.student_id]';
        }
        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', array_values($this->validator->getErrors()));
        }

        $data = $this->validator->getValidated();
        db_connect()->table('users')->insert([
            'username'      => $data['username'],
            'full_name'     => $data['full_name'],
            'role'          => $data['role'],
            'student_id'    => $data['student_id'] ?? null,
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
        ]);

        return redirect()->to('/users')->with('message', 'Account created');
    }

    /** Turn an account on or off, or set a new password. */
    public function update(int $id)
    {
        $db = db_connect();
        $this->notFoundUnless($db->table('users')->where('id', $id)->get()->getRowArray());

        if ($this->request->getPost('action') === 'password') {
            if (! $this->validate(['password' => 'required|min_length[10]|max_length[72]'])) {
                return redirect()->back()->with('errors', array_values($this->validator->getErrors()));
            }
            $change = ['password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT)];
        } else {
            if ($id === (int) current_user()['id']) {
                return redirect()->back()->with('errors', ['You cannot deactivate your own account']);
            }
            $change = ['is_active' => $this->request->getPost('action') === 'activate' ? 1 : 0];
        }

        $db->table('users')->where('id', $id)->update($change);

        return redirect()->to('/users')->with('message', 'Account updated');
    }
}
