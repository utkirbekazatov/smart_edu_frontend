<?php

namespace Tests\Feature;

use App\Models\Center;
use App\Models\Membership;
use App\Models\User;
use App\Services\Mailer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private array $mails = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->mock(Mailer::class)->shouldReceive('send')->andReturnUsing(function ($e, $n, $s, $html) {
            $this->mails[] = $html;

            return true;
        });
    }

    private function member(string $role, Center $c, string $email): User
    {
        $u = User::create(['name' => $role, 'email' => $email, 'password' => bcrypt('password1')]);
        Membership::create(['center_id' => $c->id, 'user_id' => $u->id, 'role' => $role]);

        return $u;
    }

    private function code(): string
    {
        preg_match('/>(\d{6})</', end($this->mails), $m);

        return $m[1];
    }

    private function signIn(string $email, bool $remember = true)
    {
        $r = $this->postJson('/api/login', ['email' => $email, 'password' => 'password1', 'force' => true])->assertJson(['two_factor' => true]);

        return $this->postJson('/api/login/verify', ['challenge' => $r['challenge'], 'code' => $this->code(), 'remember' => $remember])->assertOk();
    }

    public function test_student_device_is_remembered_but_owner_is_not(): void
    {
        $c = Center::create(['name' => 'A']);
        $this->member('student', $c, 's@x.uz');
        $this->member('owner', $c, 'o@x.uz');

        $device = $this->signIn('s@x.uz')['device_token'];
        $this->postJson('/api/login', ['email' => 's@x.uz', 'password' => 'password1', 'device_token' => $device])->assertJsonStructure(['token']);

        $this->assertNull($this->signIn('o@x.uz')['device_token']);
    }

    public function test_staff_has_one_session_but_student_can_have_many(): void
    {
        $c = Center::create(['name' => 'A']);
        $teacher = $this->member('teacher', $c, 't@x.uz');
        $student = $this->member('student', $c, 's@x.uz');

        foreach (['t@x.uz', 's@x.uz'] as $email) {
            $this->signIn($email);
            $this->signIn($email);
        }

        $this->postJson('/api/login', ['email' => 't@x.uz', 'password' => 'password1'])->assertExactJson(['confirm_other_device' => true]);
        $this->postJson('/api/login', ['email' => 's@x.uz', 'password' => 'password1'])->assertJson(['two_factor' => true]);
        $this->assertSame(1, $teacher->tokens()->count());
        $this->assertSame(2, $student->tokens()->count());
    }

    public function test_login_limit_is_per_email(): void
    {
        $this->withMiddleware(ThrottleRequests::class);
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/login', ['email' => 'a@x.uz', 'password' => 'bad'])->assertStatus(401);
        }
        $this->postJson('/api/login', ['email' => 'a@x.uz', 'password' => 'bad'])->assertStatus(429);
        $this->postJson('/api/login', ['email' => 'b@x.uz', 'password' => 'bad'])->assertStatus(401);
    }

    public function test_code_is_locked_after_five_wrong_attempts(): void
    {
        $this->member('student', Center::create(['name' => 'A']), 's@x.uz');
        $id = $this->postJson('/api/login', ['email' => 's@x.uz', 'password' => 'password1'])['challenge'];
        $good = $this->code();
        $bad = $good === '111111' ? '222222' : '111111';
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login/verify', ['challenge' => $id, 'code' => $bad])->assertStatus(422);
        }
        $this->postJson('/api/login/verify', ['challenge' => $id, 'code' => $good])->assertStatus(422);
    }

    public function test_invite_sets_password_once_and_centers_are_isolated(): void
    {
        $a = Center::create(['name' => 'A']);
        $b = Center::create(['name' => 'B']);
        $owner = $this->member('owner', $a, 'o@x.uz');

        $this->actingAs($owner, 'sanctum')->getJson("/api/centers/{$b->id}/members")->assertForbidden();
        $this->actingAs($owner, 'sanctum')->postJson("/api/centers/{$a->id}/members", ['name' => 'T', 'email' => 't@x.uz', 'role' => 'teacher'])->assertCreated();

        preg_match('#set-password/([A-Za-z0-9]{48})#', end($this->mails), $m);
        $body = ['token' => $m[1], 'password' => 'newpass12', 'password_confirmation' => 'newpass12'];
        $this->postJson('/api/password/set', $body)->assertOk()->assertJsonStructure(['token', 'kind', 'user']);
        $this->postJson('/api/password/set', $body)->assertStatus(422);
        $this->assertDatabaseCount('auth_links', 0);
    }
}
