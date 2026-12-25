<?php

namespace Tests\Feature;

use App\Models\Center;
use App\Models\Membership;
use App\Models\User;
use App\Services\Mailer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_panel_flow(): void
    {
        $this->mock(Mailer::class)->shouldReceive('send')->andReturn(true);
        $c = Center::create(['name' => 'A']);
        $u = User::create(['name' => 'O', 'email' => 'o@x.uz', 'password' => bcrypt('password1')]);
        Membership::create(['center_id' => $c->id, 'user_id' => $u->id, 'role' => 'owner']);
        $this->actingAs($u, 'sanctum');

        $this->getJson('/api/me')->assertJson(['is_owner' => true]);
        $this->postJson('/api/admin/create-user', ['name' => 'T', 'email' => 't@x.uz', 'role' => 'teacher'])->assertCreated();
        $this->postJson('/api/admin/create-user', ['name' => 'S', 'email' => 's@x.uz', 'role' => 'student'])->assertCreated();
        $users = $this->getJson('/api/admin/users')->assertOk()->json();
        $teacher = $users['teachers'][0]['id'];
        $course = $this->postJson('/api/admin/courses', ['name' => 'K', 'price' => 1])->assertCreated()['id'];
        $body = ['name' => 'G', 'course_id' => $course, 'teacher_id' => $teacher, 'days' => 'Toq', 'start_time' => '14:00'];
        $g = $this->postJson('/api/admin/groups', $body)->assertCreated()['id'];
        $this->postJson('/api/admin/groups', $body)->assertStatus(422);
        $this->putJson("/api/admin/groups/$g", $body)->assertOk();
        $this->putJson("/api/admin/groups/$g/students", ['student_ids' => [$users['students'][0]['id']]])->assertOk();
        $this->getJson('/api/groups')->assertJsonPath('0.days', 'Toq')->assertJsonPath('0.start_time', '14:00')->assertJsonPath('0.students_count', 1);
        $this->putJson("/api/admin/groups/$g/students", ['student_ids' => []])->assertOk();
        $this->getJson('/api/groups')->assertJsonPath('0.students_count', 0);
        $this->putJson('/api/admin/company', ['name' => 'Yangi', 'phone' => '1'])->assertOk()->assertJson(['name' => 'Yangi', 'phone' => '1']);
        $this->postJson('/api/user/change-password', ['old_password' => 'x', 'new_password' => 'password22'])->assertStatus(422);

        $role = $this->postJson('/api/admin/roles', ['name' => 'Kassir', 'permissions' => ['students.edit']])->assertCreated()['id'];
        $this->postJson('/api/admin/staff', ['name' => 'K', 'email' => 'k@x.uz', 'role_id' => $role])->assertCreated();
        $this->getJson('/api/admin/staff')->assertJsonCount(2);

        $staff = User::where('email', 'k@x.uz')->first();
        $this->actingAs($staff, 'sanctum')->getJson('/api/me')->assertJsonPath('permissions', ['students.view', 'students.edit']);
        $this->getJson('/api/admin/users')->assertOk()->assertJsonCount(0, 'teachers')->assertJsonCount(1, 'students');
        $this->postJson('/api/admin/courses', ['name' => 'X', 'price' => 1])->assertForbidden();
        $this->postJson('/api/admin/create-user', ['name' => 'T2', 'email' => 't2@x.uz', 'role' => 'teacher'])->assertForbidden();
        $this->postJson('/api/admin/create-user', ['name' => 'S2', 'email' => 's2@x.uz', 'role' => 'student'])->assertCreated();
        $this->getJson("/api/centers/{$c->id}/groups")->assertForbidden();
        $this->getJson('/api/admin/staff')->assertForbidden();

        $teacherUser = User::where('email', 't@x.uz')->first();
        $this->actingAs($teacherUser, 'sanctum')->getJson('/api/groups')->assertOk();
        $this->postJson('/api/admin/groups', $body)->assertForbidden();

        $student = User::where('email', 's@x.uz')->first();
        $this->actingAs($student, 'sanctum')->getJson('/api/courses')->assertOk();
        $this->getJson('/api/groups')->assertOk()->assertJsonCount(0);
        $this->actingAs($student, 'sanctum')->getJson('/api/admin/users')->assertForbidden();
    }
}
