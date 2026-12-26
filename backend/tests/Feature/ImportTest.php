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
}
