<?php

namespace Tests\Feature;

use App\Models\Center;
use App\Models\Contact;
use App\Models\Course;
use App\Models\Group;
use App\Models\Membership;
use App\Models\User;
use App\Services\Mailer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_adds_skips_and_reports_rows(): void
    {
        $this->mock(Mailer::class)->shouldReceive('send')->once()->andReturn(true);
        $c = Center::create(['name' => 'A']);
        $owner = User::create(['name' => 'O', 'email' => 'o@x.uz', 'password' => bcrypt('password1')]);
        Membership::create(['center_id' => $c->id, 'user_id' => $owner->id, 'role' => 'owner']);
        $course = Course::create(['center_id' => $c->id, 'name' => 'K', 'price' => 1]);
        $group = Group::create(['center_id' => $c->id, 'course_id' => $course->id, 'name' => 'IELTS 1']);

        $this->actingAs($owner)->postJson('/api/admin/import', ['role' => 'student', 'send_invites' => true, 'rows' => [
            ['name' => 'Ali', 'email' => 'ALI@x.uz', 'phone' => '901234567', 'parent_phone' => '907654321', 'group' => 'ielts 1'],
            ['name' => 'Ali', 'email' => 'ali@x.uz'],
            ['name' => '', 'email' => 'bad'],
        ]])->assertOk()
            ->assertJsonPath('results.0.status', 'added')
            ->assertJsonPath('results.1.status', 'skipped')
            ->assertJsonPath('results.2.status', 'error');

        $this->assertSame(2, Contact::count());
        $ids = Membership::where('role', 'student')->pluck('id')->all();
        $this->mock(Mailer::class)->shouldReceive('send')->once()->andReturn(true);
        $this->actingAs($owner)->postJson('/api/admin/invite-bulk', ['role' => 'student', 'ids' => $ids])->assertOk()->assertJson(['sent' => 1, 'failed' => 0]);
        $this->assertSame(1, $group->enrollments()->count());

        $teacher = User::create(['name' => 'T', 'email' => 't@x.uz', 'password' => bcrypt('password1')]);
        Membership::create(['center_id' => $c->id, 'user_id' => $teacher->id, 'role' => 'teacher']);
        $this->actingAs($teacher)->postJson('/api/admin/import', ['role' => 'student', 'send_invites' => false, 'rows' => [['name' => 'B', 'email' => 'b@x.uz']]])->assertStatus(403);
    }

    public function test_groups_can_be_assigned_when_adding_and_editing_people(): void
    {
        $this->mock(Mailer::class)->shouldReceive('send')->andReturn(true);
        $c = Center::create(['name' => 'A']);
        $owner = User::create(['name' => 'O', 'email' => 'o@x.uz', 'password' => bcrypt('password1')]);
        Membership::create(['center_id' => $c->id, 'user_id' => $owner->id, 'role' => 'owner']);
        $course = Course::create(['center_id' => $c->id, 'name' => 'K', 'price' => 1]);
        [$a, $b] = array_map(function ($n) use ($c, $course) {
            $g = Group::create(['center_id' => $c->id, 'course_id' => $course->id, 'name' => $n]);
            $g->slots()->create(['weekday' => 1, 'starts_at' => '10:00', 'ends_at' => '11:30']);

            return $g;
        }, ['A', 'B']);
        $this->actingAs($owner);

        $id = $this->postJson('/api/admin/create-user', ['role' => 'student', 'name' => 'S', 'email' => 's@x.uz', 'group_ids' => [$a->id]])->assertCreated()->json('id');
        $this->assertSame(1, $a->enrollments()->whereNull('ends_on')->count());
        $this->putJson("/api/admin/users/student/$id", ['name' => 'S', 'email' => 's@x.uz', 'group_ids' => [$b->id]])->assertOk();
        $this->assertSame([0, 1], [$a->enrollments()->whereNull('ends_on')->count(), $b->enrollments()->whereNull('ends_on')->count()]);

        // bir vaqtdagi ikki guruh bitta o'qituvchiga berilmaydi va odam qo'shilmaydi
        $this->postJson('/api/admin/create-user', ['role' => 'teacher', 'name' => 'T', 'email' => 't@x.uz', 'group_ids' => [$a->id, $b->id]])->assertStatus(422);
        $this->assertNull(User::where('email', 't@x.uz')->first());
        $this->postJson('/api/admin/import', ['role' => 'teacher', 'send_invites' => false, 'rows' => [['name' => 'Ustoz', 'email' => 't@x.uz', 'group' => 'a']]])->assertOk();
        $this->assertNotNull($a->fresh()->teacher_id);
    }
}
