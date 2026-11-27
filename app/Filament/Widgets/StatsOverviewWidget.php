<?php

namespace App\Filament\Widgets;

use App\Models\Application;
use App\Models\Candidate;
use App\Models\Vacancy;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $openVacancies   = Vacancy::where('status', 'aberta')->count();
        $totalCandidates = Candidate::where('status', 'ativo')->count();
        $inProgress      = Application::whereIn('stage', ['triagem', 'entrevista', 'proposta'])->count();
        $hired           = Application::where('stage', 'contratado')->count();

        return [
            Stat::make('Vagas abertas', (string) $openVacancies)
                ->description('Aguardando candidatos')
                ->descriptionIcon('heroicon-m-briefcase')
                ->color('success'),
            Stat::make('Candidatos ativos', (string) $totalCandidates)
                ->description('No banco de talentos')
                ->descriptionIcon('heroicon-m-users')
                ->color('primary'),
            Stat::make('Em processo', (string) $inProgress)
                ->description('Triagem, entrevista ou proposta')
                ->descriptionIcon('heroicon-m-arrow-path')
                ->color('info'),
            Stat::make('Contratados', (string) $hired)
                ->description('Total de contratações')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('warning'),
        ];
    }
}
