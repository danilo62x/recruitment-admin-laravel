<?php

namespace App\Filament\Resources\VacancyResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ApplicationsRelationManager extends RelationManager
{
    protected static string $relationship = 'applications';
    protected static ?string $title = 'Candidaturas';
    protected static ?string $recordTitleAttribute = 'id';
    protected static ?string $icon = 'heroicon-o-document-check';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('candidate_id')
                ->label('Candidato')
                ->relationship('candidate', 'name')
                ->searchable()
                ->preload()
                ->required()
                ->columnSpanFull(),
            Forms\Components\Select::make('stage')
                ->label('Etapa')
                ->options([
                    'triagem'    => 'Triagem',
                    'entrevista' => 'Entrevista',
                    'proposta'   => 'Proposta',
                    'contratado' => 'Contratado',
                    'reprovado'  => 'Reprovado',
                ])
                ->default('triagem')
                ->native(false)
                ->required(),
            Forms\Components\TextInput::make('salary_proposed')
                ->label('Salário proposto')
                ->numeric()
                ->prefix('R$'),
            Forms\Components\DateTimePicker::make('applied_at')
                ->label('Data da candidatura')
                ->default(now())
                ->displayFormat('d/m/Y H:i'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\ImageColumn::make('candidate.avatar')
                    ->label('')
                    ->circular()
                    ->defaultImageUrl(fn ($record): string => 'https://ui-avatars.com/api/?background=465fff&color=fff&name=' . urlencode($record->candidate?->name ?? '?')),
                Tables\Columns\TextColumn::make('candidate.name')
                    ->label('Candidato')
                    ->description(fn ($record): string => $record->candidate?->current_role ?? '—')
                    ->searchable(),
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
                Tables\Columns\TextColumn::make('salary_proposed')->label('Proposta')->money('BRL')->placeholder('—'),
                Tables\Columns\TextColumn::make('applied_at')->label('Data')->dateTime('d/m/Y'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
