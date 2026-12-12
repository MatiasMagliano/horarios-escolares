<?php

namespace App\Providers;

use App\Http\Middleware\SetInstitucionActiva;
use App\Models\BloqueHorario;
use App\Models\CmDocente;
use App\Models\Curso;
use App\Models\CursoMateria;
use App\Models\Docente;
use App\Models\HorarioBase;
use App\Models\Institucion;
use App\Support\Dashboard\DashboardCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $invalidate = static function (Model $model): void {
            $id = $model->institucion_id;
            if ($id) {
                DB::afterCommit(fn () => DashboardCache::forget($id));
            }
        };

        foreach ([Curso::class, CursoMateria::class, CmDocente::class, HorarioBase::class, Docente::class, BloqueHorario::class] as $model) {
            $model::saved($invalidate);
            $model::deleted($invalidate);
        }

        Gate::before(function ($user, string $ability) {
            return $user->isSuperAdmin() ? true : null;
        });

        Livewire::addPersistentMiddleware([
            SetInstitucionActiva::class,
        ]);

        view()->composer('*', function ($view) {
            $institucionActiva = null;

            if (auth()->check()) {
                $user = auth()->user();
                $institucionId = session('institucion_id') ?? $user->institucion_activa_id;

                if ($institucionId) {
                    $institucionActiva = $user->relationLoaded('institucionActiva')
                        ? $user->institucionActiva
                        : Institucion::query()->find($institucionId);
                }
            }

            $view->with(
                'institucion_global',
                $institucionActiva
            );
        });
    }
}
