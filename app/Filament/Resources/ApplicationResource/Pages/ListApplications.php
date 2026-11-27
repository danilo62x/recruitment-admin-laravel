<?php

namespace App\Filament\Resources\ApplicationResource\Pages;

use App\Filament\Resources\ApplicationResource;
use App\Models\Application;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListApplications extends ListRecords
{
    protected static string $resource = ApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        $count = fn (?string $stage): int => $stage
            ? Application::where('stage', $stage)->count()
            : Application::count();

        return [
            'all'        => Tab::make('Todas')->badge($count(null)),
            'triagem'    => Tab::make('Triagem')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('stage', 'triagem'))
                ->badge($count('triagem'))->badgeColor('gray'),
            'entrevista' => Tab::make('Entrevista')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('stage', 'entrevista'))
                ->badge($count('entrevista'))->badgeColor('info'),
            'proposta'   => Tab::make('Proposta')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('stage', 'proposta'))
                ->badge($count('proposta'))->badgeColor('warning'),
            'contratado' => Tab::make('Contratados')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('stage', 'contratado'))
                ->badge($count('contratado'))->badgeColor('success'),
            'reprovado'  => Tab::make('Reprovados')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('stage', 'reprovado'))
                ->badge($count('reprovado'))->badgeColor('danger'),
        ];
    }
}
