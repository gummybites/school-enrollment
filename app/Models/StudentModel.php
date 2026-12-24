<?php

namespace App\Models;

use CodeIgniter\Model;

class StudentModel extends Model
{
    protected $table         = 'students';
    protected $allowedFields = [
        'student_no', 'first_name', 'middle_name', 'last_name', 'birth_date', 'sex', 'email',
        'contact_no', 'address', 'program_id', 'year_level', 'scholarship_percent', 'status',
    ];
    protected $validationRules = [
        'first_name'          => 'required|max_length[60]',
        'middle_name'         => 'permit_empty|max_length[60]',
        'last_name'           => 'required|max_length[60]',
        'birth_date'          => 'required|valid_date[Y-m-d]',
        'sex'                 => 'required|in_list[F,M]',
        'email'               => 'permit_empty|valid_email|max_length[120]',
        'contact_no'          => 'permit_empty|max_length[30]',
        'address'             => 'permit_empty|max_length[200]',
        'program_id'          => 'required|is_natural_no_zero|is_not_unique[programs.id]',
        'year_level'          => 'required|in_list[1,2,3,4,5]',
        'scholarship_percent' => 'permit_empty|is_natural|less_than_equal_to[100]',
        'status'              => 'permit_empty|in_list[active,inactive]',
    ];

    public function search(string $term = ''): array
    {
        $this->select('students.*, programs.code AS program')->join('programs', 'programs.id = students.program_id');

        if ($term !== '') {
            $this->groupStart()
                ->like('student_no', $term)->orLike('first_name', $term)->orLike('last_name', $term)
                ->groupEnd();
        }

        return $this->orderBy('last_name')->orderBy('first_name')->findAll(50);
    }
}
