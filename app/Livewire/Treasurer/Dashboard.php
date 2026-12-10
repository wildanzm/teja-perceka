<?php

namespace App\Livewire\Treasurer;

use App\Traits\DashboardChartData;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Dashboard extends Component
{
    use DashboardChartData;

    public string $period = 'bulanan';

    public function render(): View
    {
        return view('livewire.treasurer.dashboard', $this->dashboardViewData($this->period))
            ->layout('layouts.app', ['title' => 'Dashboard Bendahara']);
    }
}
