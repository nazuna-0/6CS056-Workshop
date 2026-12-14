<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Workshop5Test extends TestCase
{
    use RefreshDatabase;

    public function test_course_page_and_search_are_scoped_for_normal_users(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);

        $ownCourse = Course::create([
            'name' => 'Laravel Fundamentals',
            'description' => 'Intro course',
            'duration' => 6,
            'fee' => 15000,
            'difficulty' => 'Easy',
            'is_active' => true,
            'user_id' => $owner->id,
        ]);

        $otherCourse = Course::create([
            'name' => 'Laravel Advanced',
            'description' => 'Other user course',
            'duration' => 8,
            'fee' => 25000,
            'difficulty' => 'Hard',
            'is_active' => true,
            'user_id' => $other->id,
        ]);

        $this->actingAs($owner)
            ->get(route('courses.index'))
            ->assertOk()
            ->assertSee('Laravel Fundamentals')
            ->assertDontSee('Laravel Advanced');

        $this->actingAs($owner)
            ->getJson(route('courses.search', ['search' => 'Laravel']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['id' => $ownCourse->id, 'name' => 'Laravel Fundamentals'])
            ->assertJsonMissing(['id' => $otherCourse->id]);

        $this->actingAs($owner)
            ->get(route('courses.show', $otherCourse))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('courses.edit', $otherCourse))
            ->assertForbidden();

        $this->actingAs($owner)
            ->delete(route('courses.destroy', $otherCourse))
            ->assertForbidden();
    }

    public function test_admin_can_search_and_view_all_courses(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);

        $courseA = Course::create([
            'name' => 'Laravel Basics',
            'duration' => 4,
            'fee' => 10000,
            'difficulty' => 'Easy',
            'is_active' => true,
            'user_id' => $userA->id,
        ]);

        $courseB = Course::create([
            'name' => 'React Basics',
            'duration' => 4,
            'fee' => 12000,
            'difficulty' => 'Medium',
            'is_active' => true,
            'user_id' => $userB->id,
        ]);

        $this->actingAs($admin)
            ->getJson(route('courses.search', ['search' => 'Basics']))
            ->assertOk()
            ->assertJsonCount(2);

        $this->actingAs($admin)
            ->getJson(route('courses.search', ['search' => 'NonExistent']))
            ->assertOk()
            ->assertExactJson([]);

        $this->actingAs($admin)
            ->get(route('courses.show', $courseA))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('courses.show', $courseB))
            ->assertOk();
    }

    public function test_student_index_loads_without_querying_students(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        Student::create([
            'name' => 'Alice Tester',
            'email' => 'alice@example.com',
            'phone' => '9800000001',
        ]);

        DB::enableQueryLog();
        DB::flushQueryLog();

        $response = $this->actingAs($user)->get(route('students.index'));

        $queries = collect(DB::getQueryLog())
            ->pluck('query')
            ->filter(fn (string $sql) => str_contains(strtolower($sql), 'students'));

        $this->assertCount(0, $queries);

        $response->assertOk()
            ->assertDontSee('Alice Tester')
            ->assertSee('id="student-table-body"', false)
            ->assertSee('id="student-search"', false)
            ->assertSee('id="student-pagination"', false)
            ->assertSee('id="student-previous"', false)
            ->assertSee('id="student-page"', false)
            ->assertSee('id="student-next"', false);
    }

    public function test_student_data_endpoint_paginates_and_searches(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        for ($i = 1; $i <= 12; $i++) {
            Student::create([
                'name' => $i <= 2 ? "John Student {$i}" : "Student {$i}",
                'email' => "student{$i}@example.com",
                'phone' => sprintf('98000000%02d', $i),
            ]);
        }

        $this->actingAs($user)
            ->getJson(route('students.data', ['page' => 1]))
            ->assertOk()
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 3)
            ->assertJsonCount(5, 'students');

        $this->actingAs($user)
            ->getJson(route('students.data', ['page' => 3]))
            ->assertOk()
            ->assertJsonPath('current_page', 3)
            ->assertJsonPath('last_page', 3)
            ->assertJsonCount(2, 'students');

        $this->actingAs($user)
            ->getJson(route('students.data', ['page' => 99]))
            ->assertOk()
            ->assertJsonPath('current_page', 3)
            ->assertJsonPath('last_page', 3)
            ->assertJsonCount(2, 'students');

        $this->actingAs($user)
            ->getJson(route('students.data', ['search' => 'John', 'page' => 1]))
            ->assertOk()
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 1)
            ->assertJsonCount(2, 'students');

        $this->actingAs($user)
            ->getJson(route('students.data', ['search' => 'NoSuchPerson', 'page' => 1]))
            ->assertOk()
            ->assertExactJson([
                'students' => [],
                'current_page' => 1,
                'last_page' => 1,
            ]);
    }
}
