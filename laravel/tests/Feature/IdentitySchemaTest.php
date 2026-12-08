<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Delegation;
use App\Models\Member;
use App\Models\MemberStatusHistory;
use App\Models\Organ;
use App\Models\OrganMembership;
use App\Models\OrganTerm;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

class IdentitySchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_public_id_is_generated_unique_and_not_mass_assignable(): void
    {
        $a = User::factory()->create(['public_id' => 'SHOULD_NOT_APPLY']);
        $b = User::factory()->create();

        $this->assertNotSame('SHOULD_NOT_APPLY', $a->public_id);
        $this->assertNotNull($a->public_id);
        $this->assertSame(26, strlen($a->public_id));
        $this->assertNotSame($a->public_id, $b->public_id);
        $this->assertDatabaseMissing('users', ['public_id' => null]);

        // forceCreate also triggers creating event which overwrites public_id
        $c = User::query()->forceCreate([
            'name' => 'Dup',
            'email' => 'dup@example.com',
            'password' => 'password',
            'public_id' => $a->public_id,
        ]);
        $this->assertNotSame($a->public_id, $c->public_id);
        $this->assertSame(26, strlen($c->public_id));
    }

    public function test_user_status_values_are_restricted(): void
    {
        $user = User::factory()->create();
        $this->assertSame('invited', $user->fresh()->status);

        $user->forceFill(['status' => 'active'])->save();
        $user->forceFill(['status' => 'disabled'])->save();
        $this->assertSame('disabled', $user->fresh()->status);

        $this->expectException(QueryException::class);
        $user->forceFill(['status' => 'blocked'])->save();
    }

    public function test_invalid_user_status_inactive_rejected(): void
    {
        $this->expectException(QueryException::class);
        User::query()->forceCreate([
            'name' => 'Bad',
            'email' => 'bad@example.com',
            'password' => 'password',
            'public_id' => (string) Str::ulid(),
            'status' => 'inactive',
        ]);
    }

    public function test_member_is_not_user_account_and_relation_is_unique(): void
    {
        $member = Member::factory()->create();
        $user = User::factory()->create();

        $this->assertNull($member->user);
        $this->assertNull($user->member_id);
        $this->assertDatabaseCount('members', 1);
        $this->assertDatabaseCount('users', 1);

        $user->forceFill(['member_id' => $member->id])->save();
        $this->assertTrue($user->fresh()->member->is($member));
        $this->assertTrue($member->fresh()->user->is($user));

        $this->expectException(QueryException::class);
        User::factory()->create()->forceFill(['member_id' => $member->id])->save();
    }

    public function test_roles_and_permissions_relations_work(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = Role::query()->where('name', 'administrador')->firstOrFail();
        $user = User::factory()->create();
        $user->roles()->attach($admin);

        $this->assertTrue($user->hasRole('administrador'));
        $this->assertTrue($admin->permissions()->where('name', 'quotas.confirmar')->exists());
        $this->assertFalse(Role::query()->where('name', 'membro')->firstOrFail()->permissions()->where('name', 'quotas.confirmar')->exists());
        $this->assertSame(9, Permission::query()->count());
        $this->assertSame(4, Role::query()->count());
    }

    public function test_invalid_member_status_is_rejected(): void
    {
        $this->expectException(QueryException::class);
        Member::query()->forceCreate([
            'public_id' => (string) Str::ulid(),
            'member_number' => 'X1',
            'full_name' => 'X',
            'status' => 'banana',
        ]);
    }

    public function test_audit_log_is_append_only(): void
    {
        $log = AuditLog::query()->create([
            'action' => 'members.created',
            'subject_type' => Member::class,
            'subject_id' => 1,
            'before' => null,
            'after' => ['name' => 'A'],
            'created_at' => now(),
        ]);

        try {
            $log->update(['action' => 'changed']);
            $this->fail('Update should have thrown.');
        } catch (LogicException $e) {
            $this->assertSame('Audit log entries are append-only.', $e->getMessage());
        }

        try {
            $log->delete();
            $this->fail('Delete should have thrown.');
        } catch (LogicException $e) {
            $this->assertSame('Audit log entries are append-only.', $e->getMessage());
        }

        $this->assertDatabaseCount('audit_log', 1);
    }

    public function test_organs_terms_memberships_and_history_and_delegations(): void
    {
        $member = Member::factory()->create();
        $organ = Organ::query()->create(['name' => 'Conselho Directivo', 'slug' => 'conselho-directivo', 'type' => 'direction']);
        $term = OrganTerm::query()->create([
            'organ_id' => $organ->id,
            'term_start' => '2024-01-01',
            'term_end' => '2027-12-31',
            'status' => 'active',
        ]);
        $membership = OrganMembership::query()->create([
            'organ_term_id' => $term->id,
            'member_id' => $member->id,
            'role' => 'presidente',
            'started_on' => '2024-01-01',
        ]);
        $history = MemberStatusHistory::query()->create([
            'member_id' => $member->id,
            'from_status' => 'pending',
            'to_status' => 'active',
            'changed_at' => now(),
        ]);
        $delegation = Delegation::query()->create([
            'member_id' => $member->id,
            'scope' => 'representacao',
            'valid_from' => '2024-01-01',
            'valid_until' => '2024-12-31',
        ]);

        $this->assertNotNull($organ->public_id);
        $this->assertNotNull($term->public_id);
        $this->assertTrue($organ->terms->first()->is($term));
        $this->assertTrue($term->memberships->first()->is($membership));
        $this->assertTrue($member->organMemberships->first()->is($membership));
        $this->assertTrue($member->statusHistory->first()->is($history));
        $this->assertTrue($member->delegations->first()->is($delegation));

        $this->expectException(QueryException::class);
        OrganMembership::query()->create([
            'organ_term_id' => $term->id,
            'member_id' => $member->id,
            'role' => 'presidente',
        ]);
    }
}
