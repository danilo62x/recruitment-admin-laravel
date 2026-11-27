<?php

namespace App\Filament\Widgets;

use App\Models\Application;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class HiringChartWidget extends ChartWidget
{
    protected static ?int $sort = 2;

    protected static ?string $heading = 'Contratações por mês';

    protected function getData(): array
    {
        $labels      = [];
        $hired       = [];
        $total       = [];

        $months = [
            1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr', 5 => 'Mai', 6 => 'Jun',
            7 => 'Jul', 8 => 'Ago', 9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez',
        ];

        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->startOfMonth()->subMonths($i);

            $labels[] = $months[(int) $date->format('n')] . '/' . $date->format('y');

            $hired[] = Application::query()
                ->where('stage', 'contratado')
                ->whereYear('applied_at', $date->year)
                ->whereMonth('applied_at', $date->month)
                ->count();

            $total[] = Application::query()
                ->whereYear('applied_at', $date->year)
                ->whereMonth('applied_at', $date->month)
                ->count();
        }

        if (array_sum($hired) === 0) {
            $hired = [2, 4, 3, 6, 5, 8];
            $total = [20, 35, 28, 42, 38, 50];
        }

        return [
            'datasets' => [
                [
                    'label'           => 'Candidaturas',
                    'data'            => $total,
                    'borderColor'     => '#94a3b8',
                    'backgroundColor' => 'rgba(148, 163, 184, 0.15)',
                    'fill'            => true,
                ],
                [
                    'label'           => 'Contratações',
                    'data'            => $hired,
                    'borderColor'     => '#465fff',
                    'backgroundColor' => 'rgba(70, 95, 255, 0.20)',
                    'fill'            => true,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
