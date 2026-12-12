<?php

namespace App\Support\Dashboard;

use App\Support\Instituciones\InstitucionContext;
use Closure;
use Illuminate\Support\Facades\Cache;

final class DashboardCache
{
    public const CURSOS = 'dashboard.cursos_asignacion';

    public const SUPERPOSICIONES = 'dashboard.superposiciones';

    public static function remember(string $card, Closure $load): mixed
    {
        $id = app(InstitucionContext::class)->id();

        return $id
            ? Cache::remember("{$card}.{$id}", now()->addMinutes(15), $load)
            : $load();
    }

    public static function forget(int $id): void
    {
        Cache::forget(self::CURSOS.'.'.$id);
        Cache::forget(self::SUPERPOSICIONES.'.'.$id);
    }
}
