<?php

namespace Tests\Feature;

use App\Models\Center;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudyTest extends TestCase
{
    use RefreshDatabase;

    private function member(Center $c, string $role, string $email): Membership
    {
        $u = User::create(['name' => $email, 'email' => $email]);

        return Membership::create(['center_id' => $c->id, 'user_id' => $u->id, 'role' => $role]);
    }

    private function as(Membership $m)
    {
        return $this->actingAs($m->user, 'sanctum');
    }

    public function test_full_flow_conflicts_and_isolation(): void
    {
        $c = Center::create(['name' => 'A']);
        $owner = $this->member($c, 'owner', 'o@x.uz');
        $teacher = $this->member($c, 'teacher', 't@x.uz');
        $student = $this->member($c, 'student', 's@x.uz');
        $other = $this->member($c, 'student', 's2@x.uz');
        $foreign = Center::create(['name' => 'B']);
        $stranger = $this->member($foreign, 'owner', 'z@x.uz');
        $base = "/api/centers/{$c->id}";

        $this->as($owner);
        $branch = $this->postJson("$base/branches", ['name' => 'Markaz'])->assertCreated()['id'];
        $room = $this->postJson("$base/rooms", ['name' => '1', 'branch_id' => $branch])->assertCreated()['id'];
        $course = $this->postJson("$base/courses", ['name' => 'Ingliz', 'price' => 300000])->assertCreated()['id'];
        $g1 = $this->postJson("$base/groups", ['name' => 'G1', 'course_id' => $course, 'teacher_id' => $teacher->id])->assertCreated()['id'];
        $g2 = $this->postJson("$base/groups", ['name' => 'G2', 'course_id' => $course])->assertCreated()['id'];

        $this->postJson("$base/groups/$g1/slots", ['weekday' => 1, 'starts_at' => '10:00', 'ends_at' => '11:00', 'room_id' => $room])->assertCreated();
        $this->postJson("$base/groups/$g2/slots", ['weekday' => 1, 'starts_at' => '10:30', 'ends_at' => '11:30', 'room_id' => $room])->assertStatus(422);
        $this->postJson("$base/groups/$g2/slots", ['weekday' => 1, 'starts_at' => '11:00', 'ends_at' => '12:00', 'room_id' => $room])->assertCreated();
        $this->postJson("$base/groups/$g2/slots", ['weekday' => 1, 'starts_at' => '10:00', 'ends_at' => '11:00'])->assertCreated();
        $this->putJson("$base/groups/$g2", ['name' => 'G2', 'course_id' => $course, 'teacher_id' => $teacher->id])->assertStatus(422);

        $e = $this->postJson("$base/groups/$g1/students", ['student_id' => $student->id])->assertCreated()['id'];
        $this->postJson("$base/groups/$g1/students", ['student_id' => $student->id])->assertCreated();
        $this->assertDatabaseCount('enrollments', 1);
        $this->deleteJson("$base/courses/$course")->assertStatus(422);
        $this->postJson("$base/students/{$student->id}/contacts", ['name' => 'Ona', 'phone' => '+998901234567'])->assertCreated();
        $this->getJson("$base/groups/$g1")->assertOk()->assertJsonCount(1, 'enrollments')->assertJsonCount(1, 'slots');
        $this->getJson("$base/options")->assertOk()->assertJsonCount(2, 'students');

        $this->as($student)->getJson('/api/my/groups')->assertOk()->assertJsonCount(1)->assertJsonPath('0.students', null);
        $this->as($teacher)->getJson('/api/my/groups')->assertJsonPath('0.students.0', 's@x.uz');
        $this->as($other)->getJson('/api/my/groups')->assertJsonCount(0);
        $this->as($student)->getJson("$base/groups")->assertForbidden();

        $this->as($stranger)->getJson("$base/groups/$g1")->assertForbidden();
        $this->getJson("/api/centers/{$foreign->id}/groups/$g1")->assertNotFound();
        $this->postJson("/api/centers/{$foreign->id}/groups", ['name' => 'X', 'course_id' => $course])->assertStatus(422);

        $this->as($owner)->deleteJson("$base/groups/$g1/students/$e")->assertOk();
        $this->as($student)->getJson('/api/my/groups')->assertJsonCount(0);
        $this->getJson('/api/public/overview')->assertOk()->assertJsonPath('stats.groups', 2);
    }
}
