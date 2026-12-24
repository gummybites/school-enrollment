<?php

namespace App\Database\Seeds;

use App\Services\EnrollmentService;
use CodeIgniter\Database\Seeder;
use RuntimeException;

/**
 * Made-up demo data. Passwords come from .env (demo.password.*), never from code.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if ($this->db->table('terms')->countAllResults() > 0) {
            echo "Demo data already present; skipping.\n";

            return;
        }

        $passwords = [];
        foreach (['admin', 'registrar', 'student'] as $role) {
            $passwords[$role] = env("demo.password.{$role}")
                ?? throw new RuntimeException("demo.password.{$role} is missing from .env (run bin/setup.sh)");
        }

        $this->db->table('terms')->insertBatch([
            ['id' => 1, 'code' => '2026-1', 'name' => '1st Semester, AY 2026-2027', 'starts_on' => '2026-08-03', 'is_active' => 0],
            ['id' => 2, 'code' => '2026-2', 'name' => '2nd Semester, AY 2026-2027', 'starts_on' => '2027-01-11', 'is_active' => 1],
        ]);
        $this->db->table('programs')->insertBatch([
            ['id' => 1, 'code' => 'BSIT', 'name' => 'BS Information Technology'],
            ['id' => 2, 'code' => 'BSBA', 'name' => 'BS Business Administration'],
        ]);
        $this->db->table('payment_plans')->insertBatch([
            ['id' => 1, 'name' => 'Full payment', 'down_percent' => 100, 'installment_count' => 0, 'discount_percent' => 5],
            ['id' => 2, 'name' => 'Three installments', 'down_percent' => 30, 'installment_count' => 3, 'discount_percent' => 0],
            ['id' => 3, 'name' => 'Five installments', 'down_percent' => 20, 'installment_count' => 5, 'discount_percent' => 0],
        ]);
        foreach ([1, 2] as $term) {
            $this->db->table('fee_items')->insertBatch([
                ['term_id' => $term, 'name' => 'Tuition', 'basis' => 'per_unit', 'amount' => '550.00'],
                ['term_id' => $term, 'name' => 'Laboratory fee', 'basis' => 'per_lab_unit', 'amount' => '900.00'],
                ['term_id' => $term, 'name' => 'Registration fee', 'basis' => 'fixed', 'amount' => '500.00'],
                ['term_id' => $term, 'name' => 'Library fee', 'basis' => 'fixed', 'amount' => '350.00'],
                ['term_id' => $term, 'name' => 'ID and insurance', 'basis' => 'fixed', 'amount' => '275.50'],
            ]);
        }

        // id, code, title, units, lab units
        $subjects = [
            [1, 'CC101', 'Introduction to Computing', 3, 1],
            [2, 'CC102', 'Computer Programming 1', 3, 1],
            [3, 'CC103', 'Computer Programming 2', 3, 1],
            [4, 'CC104', 'Data Structures and Algorithms', 3, 1],
            [5, 'IT201', 'Database Management Systems', 3, 1],
            [6, 'IT202', 'Web Systems and Technologies', 3, 1],
            [7, 'MATH101', 'College Algebra', 3, 0],
            [8, 'MATH201', 'Discrete Mathematics', 3, 0],
            [9, 'ENG101', 'Purposive Communication', 3, 0],
            [10, 'PE2', 'Physical Fitness 2', 2, 0],
        ];
        foreach ($subjects as [$id, $code, $title, $units, $lab]) {
            $this->db->table('subjects')->insert(['id' => $id, 'code' => $code, 'title' => $title, 'units' => $units, 'lab_units' => $lab]);
        }
        // subject => prerequisites
        foreach ([2 => [1], 3 => [2], 4 => [3], 5 => [3], 6 => [3, 5], 8 => [7]] as $subject => $prerequisites) {
            foreach ($prerequisites as $prerequisite) {
                $this->db->table('subject_prerequisites')->insert(['subject_id' => $subject, 'prerequisite_id' => $prerequisite]);
            }
        }

        // subject, section, instructor, days, start, end, room, capacity
        $sections = [
            [1, 'A', 'R. Villanueva', 'Mon,Wed', '07:30', '09:00', 'LAB-1', 30],
            [2, 'A', 'J. Mercado', 'Tue,Thu', '07:30', '09:00', 'LAB-2', 30],
            [3, 'A', 'J. Mercado', 'Tue,Thu', '09:00', '10:30', 'LAB-2', 30],
            [4, 'A', 'L. Aquino', 'Mon,Wed', '09:00', '10:30', 'LAB-1', 30],
            [4, 'B', 'L. Aquino', 'Tue,Thu', '13:00', '14:30', 'LAB-1', 1],
            [5, 'A', 'P. Dizon', 'Mon,Wed', '10:30', '12:00', 'LAB-3', 25],
            [5, 'B', 'P. Dizon', 'Sat', '08:00', '11:00', 'LAB-3', 2],
            [6, 'A', 'M. Salonga', 'Fri', '13:00', '16:00', 'LAB-2', 25],
            [7, 'A', 'C. Ramos', 'Mon,Wed', '13:00', '14:30', 'RM-201', 40],
            [8, 'A', 'C. Ramos', 'Tue,Thu', '10:30', '12:00', 'RM-201', 40],
            [9, 'A', 'D. Ocampo', 'Mon,Wed', '14:30', '16:00', 'RM-105', 40],
            [9, 'B', 'D. Ocampo', 'Mon,Wed', '09:00', '10:30', 'RM-105', 40],
            [10, 'A', 'B. Tolentino', 'Fri', '08:00', '10:00', 'GYM', 35],
        ];
        foreach ($sections as [$subject, $code, $instructor, $days, $start, $end, $room, $capacity]) {
            $this->db->table('sections')->insert([
                'term_id' => 2, 'subject_id' => $subject, 'code' => $code, 'instructor' => $instructor,
                'days' => $days, 'start_time' => $start, 'end_time' => $end, 'room' => $room, 'capacity' => $capacity,
            ]);
        }

        // first, middle, last, birth date, sex, program, year, scholarship
        $students = [
            ['Andrea', 'Lim', 'Bautista', '2007-03-14', 'F', 1, 2, 0],
            ['Marco', 'Sison', 'Delgado', '2006-11-02', 'M', 1, 2, 50],
            ['Trisha', 'Uy', 'Fernandez', '2007-07-21', 'F', 1, 2, 0],
            ['Joshua', '', 'Ilagan', '2008-01-09', 'M', 1, 1, 0],
            ['Kyla', 'Reyes', 'Navarro', '2006-05-30', 'F', 1, 3, 100],
            ['Paolo', 'Cruz', 'Ventura', '2007-09-18', 'M', 2, 2, 0],
        ];
        foreach ($students as $i => [$first, $middle, $last, $birth, $sex, $program, $year, $scholarship]) {
            $this->db->table('students')->insert([
                'id' => $i + 1, 'student_no' => sprintf('2026-%05d', $i + 1),
                'first_name' => $first, 'middle_name' => $middle, 'last_name' => $last,
                'birth_date' => $birth, 'sex' => $sex, 'program_id' => $program, 'year_level' => $year,
                'scholarship_percent' => $scholarship,
                'email' => strtolower("{$first}.{$last}@example.com"),
                'contact_no' => sprintf('0900-000-%04d', $i + 1),
                'address' => ($i + 12) . ' Sampaguita Street, Sample City',
            ]);
        }

        // Grades from last term decide what each student may take now.
        $passed = [1 => [1, 2, 7, 9], 2 => [1, 2, 3, 7], 3 => [1, 2, 7], 5 => [1, 2, 3, 5, 7, 8, 9], 6 => [7, 9]];
        foreach ($passed as $student => $ids) {
            foreach ($ids as $subject) {
                $this->db->table('student_grades')->insert(['student_id' => $student, 'subject_id' => $subject, 'term_id' => 1, 'grade' => 1.75, 'remarks' => 'passed']);
            }
        }
        $this->db->table('student_grades')->insert(['student_id' => 3, 'subject_id' => 3, 'term_id' => 1, 'grade' => 5.00, 'remarks' => 'failed']);

        $users = [
            ['admin', 'System Administrator', 'admin', null, 'admin'],
            ['registrar', 'Grace Magsino', 'registrar', null, 'registrar'],
            ['andrea', 'Andrea Bautista', 'student', 1, 'student'],
            ['marco', 'Marco Delgado', 'student', 2, 'student'],
        ];
        foreach ($users as [$username, $name, $role, $studentId, $passwordKey]) {
            $this->db->table('users')->insert([
                'username' => $username, 'full_name' => $name, 'role' => $role, 'student_id' => $studentId,
                'password_hash' => password_hash($passwords[$passwordKey], PASSWORD_DEFAULT),
            ]);
        }

        // Two ready-made enrollments, created through the same rules the app uses.
        // CC104-B (one seat) is left open so the last-slot rule can be demonstrated.
        $service = new EnrollmentService($this->db);

        $kyla = $service->open(5, 2);
        foreach ([8, 4, 13] as $section) {
            $service->addSection($kyla, $section);
        }
        $service->finalize($kyla, 2);

        $joshua = $service->open(4, 2);
        foreach ([1, 9, 11] as $section) {
            $service->addSection($joshua, $section);
        }
    }
}
