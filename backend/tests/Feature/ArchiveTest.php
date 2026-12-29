<?php

namespace Tests\Feature;

use App\Models\Center;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Membership;
use App\Models\User;
use App\Services\Mailer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArchiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_delete_archives_and_keeps_history(): void
    {
        $this->mock(Mailer::class)->shouldReceive('send')->andReturn(true);
        $c = Center::create(['name' => 'A']);
        $u = User::create(['name' => 'O', 'email' => 'o@x.uz', 'password' => bcrypt('password1')]);
        Membership::create(['center_id' => $c->id, 'user_id' => $u->id, 'role' => 'owner']);
        $this->actingAs($u, 'sanctum');

        $body = ['name' => 'S', 'email' => 's@x.uz', 'role' => 'student'];
        $course = Course::create(['center_id' => $c->id, 'name' => 'K', 'price' => 100]);
        $group = Group::create(['center_id' => $c->id, 'course_id' => $course->id, 'name' => 'G']);
        $id = $this->postJson('/api/admin/create-user', $body + ['group_ids' => [$group->id]])->assertCreated()['id'];

        $this->deleteJson("/api/admin/users/student/$id")->assertOk();
        $this->assertSoftDeleted('memberships', ['id' => $id]);
        $this->assertNotNull(Enrollment::where('student_id', $id)->first()->ends_on);
        $this->getJson('/api/admin/users')->assertJsonCount(0, 'students');
        $this->putJson("/api/admin/groups/{$group->id}/students", ['student_ids' => [$id]])->assertStatus(422);

        // Qayta qo'shilsa eski yozuv tiklanadi
        $this->postJson('/api/admin/create-user', $body)->assertCreated()->assertJsonPath('id', $id);

        $this->deleteJson("/api/admin/groups/{$group->id}")->assertOk();
        $this->deleteJson("/api/admin/courses/{$course->id}")->assertOk();
        $this->assertSame(1, Enrollment::count());
        $this->getJson('/api/admin/archive')->assertOk()->assertJsonCount(2);
        $this->postJson("/api/admin/archive/group/{$group->id}/restore")->assertStatus(422);
        $this->postJson("/api/admin/archive/course/{$course->id}/restore")->assertOk();
        $this->postJson("/api/admin/archive/group/{$group->id}/restore")->assertOk();
        $this->getJson('/api/admin/audit')->assertOk()->assertJsonPath('0.action', 'restored')->assertJsonPath('0.subject_name', 'G');

        $admin = User::create(['name' => 'A', 'email' => 'a@x.uz', 'password' => bcrypt('password1')]);
        Membership::create(['center_id' => $c->id, 'user_id' => $admin->id, 'role' => 'admin', 'permissions' => \App\Models\Role::STUDY]);
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/archive')->assertForbidden();
        $this->getJson("/api/centers/{$c->id}/groups")->assertOk();
    }
}
