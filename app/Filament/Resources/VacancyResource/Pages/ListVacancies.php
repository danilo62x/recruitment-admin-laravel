<?php

namespace App\Filament\Resources\VacancyResource\Pages;

use App\Filament\Resources\VacancyResource;
use App\Models\Vacancy;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListVacancies extends ListRecords
{
    protected static string $resource = VacancyResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        $count = fn (?string $status): int => $status
            ? Vacancy::where('status', $status)->count()
            : Vacancy::count();

        return [
            'all'     => Tab::make('Todas')->badge($count(null)),
            'aberta'  => Tab::make('Abertas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'aberta'))
                ->badge($count('aberta'))->badgeColor('success'),
            'pausada' => Tab::make('Pausadas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'pausada'))
                ->badge($count('pausada'))->badgeColor('warning'),
            'fechada' => Tab::make('Fechadas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'fechada'))
                ->badge($count('fechada'))->badgeColor('danger'),
        ];
    }
}
