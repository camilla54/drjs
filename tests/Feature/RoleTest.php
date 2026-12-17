<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_role_has_only_its_assigned_permissions(): void
    {
        $expected = [
            'administrateur' => ['users.manage', 'users.change-status', 'roles.manage'],
            'directeur_regional' => ['statistics.view', 'reports.view', 'reports.export'],
            'agent_administratif' => ['staff.manage', 'mail.manage', 'documents.manage', 'documents.archive'],
            'responsable_sports' => ['clubs.manage', 'activities.manage', 'activities.history'],
            'responsable_jeunesse' => ['programs.manage', 'beneficiaries.manage', 'programs.enroll'],
        ];

        foreach (Role::cases() as $role) {
            $user = User::factory()->create(['role' => $role])->refresh();
            foreach (array_merge(...array_values($expected)) as $permission) {
                $this->assertSame(in_array($permission, $expected[$role->value], true), $user->can($permission));
            }

            $response = $this->actingAs($user)->get(route('roles.index'));
            if ($role === Role::Administrator) {
                $response->assertOk()->assertSee('Directeur régional');
            } else {
                $response->assertForbidden();
            }
        }
    }

    public function test_role_cannot_be_assigned_via_profile_fields(): void
    {
        $user = User::factory()->create();
        $this->assertFalse($user->isFillable('role'));
        $this->assertFalse($user->can('roles.manage'));
        $this->actingAs($user)->get(route('roles.index'))->assertForbidden();
    }
}
