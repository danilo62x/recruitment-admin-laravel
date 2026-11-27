<?php

namespace App\Filament\Widgets;

use App\Models\Application;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentApplicationsWidget extends BaseWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Candidaturas recentes';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Application::query()
                    ->with(['candidate', 'vacancy.client'])
                    ->latest('applied_at')
                    ->limit(8)
            )
            ->columns([
                Tables\Columns\ImageColumn::make('candidate.avatar')
                    ->label('')
                    ->circular()
                    ->defaultImageUrl(fn (Application $record): string => 'https://ui-avatars.com/api/?background=465fff&color=fff&name=' . urlencode($record->candidate?->name ?? '?')),
                Tables\Columns\TextColumn::make('candidate.name')
                    ->label('Candidato')
                    ->description(fn (Application $record): string => $record->candidate?->current_role ?? '—'),
                Tables\Columns\TextColumn::make('vacancy.title')
                    ->label('Vaga')
                    ->description(fn (Application $record): string => $record->vacancy?->client?->name ?? '—'),
                Tables\Columns\TextColumn::make('stage')
                    ->label('Etapa')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'triagem'    => 'gray',
                        'entrevista' => 'info',
                        'proposta'   => 'warning',
                        'contratado' => 'success',
                        'reprovado'  => 'danger',
                        default      => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'triagem'    => 'Triagem',
                        'entrevista' => 'Entrevista',
                        'proposta'   => 'Proposta',
                        'contratado' => 'Contratado',
                        'reprovado'  => 'Reprovado',
                        default      => $state,
                    }),
                Tables\Columns\TextColumn::make('applied_at')
                    ->label('Candidatura')
                    ->dateTime('d/m/Y H:i'),
            ])
            ->paginated(false);
    }
}
