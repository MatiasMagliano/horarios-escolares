<?php

namespace App\Livewire;

use App\Support\Dashboard\DocenteSuperposicionDetector;
use Livewire\Component;
use App\Support\Dashboard\DashboardCache;

class DashboardSuperposicionesDocentes extends Component
{
    public function render()
    {
        $conflictos = DashboardCache::remember(DashboardCache::SUPERPOSICIONES, function () {
            return app(DocenteSuperposicionDetector::class)->detect();
        });

        return view('livewire.dashboard-superposiciones-docentes', [
            'conflictos' => $conflictos,
        ]);
    }
}
