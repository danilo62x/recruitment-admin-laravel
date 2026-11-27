<?php

namespace App\Filament\Resources\CandidateResource\Pages;

use App\Filament\Resources\CandidateResource;
use App\Models\Candidate;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListCandidates extends ListRecords
{
    protected static string $resource = CandidateResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Todos')
                ->badge(Candidate::count()),
            'ativo' => Tab::make('Ativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'ativo'))
                ->badge(Candidate::where('status', 'ativo')->count())
                ->badgeColor('success'),
            'inativo' => Tab::make('Inativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'inativo'))
                ->badge(Candidate::where('status', 'inativo')->count())
                ->badgeColor('danger'),
            'contratado' => Tab::make('Contratados')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'contratado'))
                ->badge(Candidate::where('status', 'contratado')->count())
                ->badgeColor('info'),
        ];
    }
}
