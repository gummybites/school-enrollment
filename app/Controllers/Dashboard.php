<?php

namespace App\Controllers;

use App\Models\SectionModel;

class Dashboard extends BaseController
{
    public function index()
    {
        $user = current_user();
        if ($user['role'] === 'student') {
            return redirect()->to('/students/' . $user['student_id']);
        }

        $term = $this->activeTerm();
        $db   = db_connect();

        return view('dashboard', [
            'term'     => $term,
            'students' => $db->table('students')->where('status', 'active')->countAllResults(),
            'drafts'   => $db->table('enrollments')->where(['term_id' => $term['id'], 'status' => 'draft'])->countAllResults(),
            'assessed' => $db->table('enrollments')->where(['term_id' => $term['id'], 'status' => 'assessed'])->countAllResults(),
            'sections' => (new SectionModel())->forTerm((int) $term['id']),
        ]);
    }
}
