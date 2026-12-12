<?php

namespace Tests\Feature;

use App\Livewire\PermisosAdmin;
use App\Livewire\PermisosPresetsAdmin;
use App\Models\Institucion;
use App\Models\User;
use App\Support\Permissions\PermissionCatalog;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePresetsTest extends TestCase
{
    use RefreshDatabase;

    private function school(string $name): int
    {
        return Institucion::create(['nombre_institucion' => $name, 'slug' => $name])->id;
    }

    private function role(int $id): Role
    {
        return Role::where('team_id', $id)->where('name', 'preceptor')->firstOrFail();
    }

    public function test_presets_only_initialize_new_roles(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $a = $this->school('A');
        $b = $this->school('B');
        $this->seed(PermissionSeeder::class);
        Livewire::test(PermisosAdmin::class)->set('roleName', 'preceptor')
            ->set('checked', ['courses' => ['view' => true]])
            ->call('guardar')->assertHasNoErrors();
        $this->role($b)->syncPermissions([]);

        $editor = Livewire::test(PermisosPresetsAdmin::class)
            ->set('roleName', 'preceptor')
            ->set('checked', ['dashboard' => ['view' => true]])
            ->call('guardar')->assertHasNoErrors();
        $this->assertSame(['courses.view'], $this->role($a)->getPermissionNames()->all());
        $this->assertEmpty($this->role($b)->getPermissionNames());

        $c = $this->school('C');
        Livewire::test(PermisosAdmin::class)->set('roleName', 'preceptor')
            ->assertSet('checked', ['courses' => ['view' => true]])
            ->set('institucionId', $c)
            ->assertSet('checked', ['dashboard' => ['view' => true]])
            ->call('guardar')->assertHasNoErrors();

        $d = $this->school('D');
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->assertSame(['dashboard.view'], $this->role($d)->getPermissionNames()->all());
        $editor->call('eliminar')->assertHasNoErrors();

        $e = $this->school('E');
        $this->seed(PermissionSeeder::class);
        $this->assertSame(['courses.view'], $this->role($a)->getPermissionNames()->all());
        $this->assertEmpty($this->role($b)->getPermissionNames());
        foreach ([$c, $d] as $id) {
            $this->assertSame(['dashboard.view'], $this->role($id)->getPermissionNames()->all());
        }
        $this->assertEqualsCanonicalizing(PermissionCatalog::rolePermissions()['preceptor'], $this->role($e)->getPermissionNames()->all());
    }
}
