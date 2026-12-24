<?php

use CodeIgniter\Config\Factories;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\SchoolTestCase;

/**
 * Who may see and do what. Seeded users: 1 admin, 2 registrar, 3 andrea (student 1).
 * Enrollment 1 belongs to student 5 (assessed), enrollment 2 to student 4 (draft).
 *
 * @internal
 */
final class AccessTest extends SchoolTestCase
{
    use FeatureTestTrait;

    private function as(int $userId): self
    {
        return $this->withSession(['user_id' => $userId]);
    }

    /** CSRF has its own test; the others post without a token. */
    private function withoutCsrf(): void
    {
        $filters = config('Filters');
        unset($filters->globals['before'][array_search('csrf', $filters->globals['before'], true)]);
        Factories::injectMock('config', 'Filters', $filters);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        Factories::reset('config');
    }

    public function testSignedOutVisitorsAreSentToTheLoginPage(): void
    {
        foreach (['/', 'students', 'students/1', 'enrollments/1/print', 'users'] as $path) {
            $this->get($path)->assertRedirectTo('/login');
        }
    }

    public function testLoginAcceptsTheRightPasswordOnly(): void
    {
        $this->withoutCsrf();

        $this->post('login', ['username' => 'registrar', 'password' => 'wrong'])->assertRedirectTo('/login');
        $this->assertNull(session('user_id'));

        $this->post('login', ['username' => 'registrar', 'password' => env('demo.password.registrar')])->assertRedirectTo('/');
        $this->assertSame('2', (string) session('user_id'));
    }

    public function testDeactivatedAccountLosesAccessAtOnce(): void
    {
        $this->db->table('users')->where('id', 2)->update(['is_active' => 0]);

        $this->as(2)->get('students')->assertRedirectTo('/login');
    }

    public function testRolesLimitTheStaffPages(): void
    {
        $this->as(1)->get('users')->assertStatus(200);
        $this->as(2)->get('students')->assertStatus(200);
        $this->as(2)->get('users')->assertStatus(403);
        $this->as(2)->get('fees')->assertStatus(403);
        $this->as(2)->get('sections/new')->assertStatus(403);
        $this->as(3)->get('students')->assertStatus(403);
        $this->as(3)->get('enrollments')->assertStatus(403);
    }

    public function testStudentSeesOwnRecord(): void
    {
        $this->as(3)->get('students/1')->assertSee('Bautista');
    }

    public function testStudentCannotOpenAnotherStudentsRecords(): void
    {
        foreach (['students/2', 'enrollments/1', 'enrollments/1/print', 'enrollments/2/preview/1'] as $path) {
            try {
                $this->as(3)->get($path);
                $this->fail("{$path} was served");
            } catch (PageNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testStudentCannotChangeAnotherStudentsLoad(): void
    {
        $this->withoutCsrf();
        $this->expectException(PageNotFoundException::class);

        $this->as(3)->post('enrollments/2/add', ['section_id' => 13]);
    }

    public function testRegistrarCannotGrantAScholarship(): void
    {
        $this->withoutCsrf();
        $data = ['first_name' => 'Andrea', 'last_name' => 'Bautista', 'birth_date' => '2007-03-14', 'sex' => 'F', 'program_id' => '1', 'year_level' => '2', 'scholarship_percent' => '100'];

        $this->as(2)->post('students/1', $data)->assertRedirectTo('/students/1');

        $this->seeInDatabase('students', ['id' => 1, 'scholarship_percent' => 0]);
    }

    public function testRefusedAddAnswersWithTheReason(): void
    {
        $this->withoutCsrf();

        $result = $this->as(2)->post('enrollments/2/add', ['section_id' => 2]);

        $result->assertStatus(409);
        $this->assertSame('Missing prerequisite: CC101', json_decode($result->getJSON(), true)['message']);
    }

    public function testPostWithoutCsrfTokenIsRejected(): void
    {
        $this->expectException(SecurityException::class);

        $this->as(1)->post('users/2', ['action' => 'deactivate']);
    }

    public function testEveryStaffScreenRenders(): void
    {
        $paths = ['/', 'students', 'students/new', 'students/5', 'students/5/edit', 'enrollments', 'enrollments/1',
            'enrollments/1/print', 'enrollments/2', 'enrollments/2/preview/1', 'subjects', 'subjects/new',
            'subjects/6/edit', 'sections', 'sections/new', 'sections/1/edit', 'fees', 'users'];

        foreach ($paths as $path) {
            $this->as(1)->get($path)->assertStatus(200);
        }
    }

    public function testStaffCanCreateStudentsAndAccounts(): void
    {
        $this->withoutCsrf();

        $this->as(2)->post('students', ['first_name' => 'New', 'last_name' => 'Person', 'birth_date' => '2008-02-02', 'sex' => 'M', 'program_id' => '2', 'year_level' => '1', 'status' => 'active']);
        $this->seeInDatabase('students', ['last_name' => 'Person', 'student_no' => date('Y') . '-00007']);

        $this->as(2)->post('students/7/grades', ['subject_id' => '1', 'term_id' => '1', 'remarks' => 'passed', 'grade' => '2.00']);
        $this->seeInDatabase('student_grades', ['student_id' => 7, 'remarks' => 'passed']);

        $this->as(1)->post('users', ['username' => 'newperson', 'full_name' => 'New Person', 'role' => 'student', 'student_id' => '7', 'password' => bin2hex(random_bytes(8))]);
        $this->seeInDatabase('users', ['username' => 'newperson', 'student_id' => 7]);

        $this->as(1)->post('fees', ['amount' => [6 => '600.00'], 'new_name' => 'Energy fee', 'new_basis' => 'fixed', 'new_amount' => '100']);
        $this->seeInDatabase('fee_items', ['id' => 6, 'amount' => '600.00']);
        $this->seeInDatabase('fee_items', ['name' => 'Energy fee', 'term_id' => 2]);
    }

    public function testRegistrationFormShowsTheAssessment(): void
    {
        $result = $this->as(1)->get('enrollments/1/print');

        $result->assertSee('Certificate of Registration');
        $result->assertSee('CC104');
        $result->assertSee('Down payment');
    }
}
