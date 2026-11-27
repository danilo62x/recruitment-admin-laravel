<?php

namespace App\Filament\Resources\ClientResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class VacanciesRelationManager extends RelationManager
{
    protected static string $relationship = 'vacancies';
    protected static ?string $title = 'Vagas';
    protected static ?string $recordTitleAttribute = 'title';
    protected static ?string $icon = 'heroicon-o-briefcase';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')
                ->label('Título da vaga')
                ->required()
                ->maxLength(150)
                ->columnSpanFull(),
            Forms\Components\Select::make('seniority')
                ->label('Senioridade')
                ->options(['jr' => 'Júnior', 'pl' => 'Pleno', 'sr' => 'Sênior', 'esp' => 'Especialista'])
                ->default('pl')
                ->native(false)
                ->required(),
            Forms\Components\Select::make('status')
                ->label('Status')
                ->options(['aberta' => 'Aberta', 'pausada' => 'Pausada', 'fechada' => 'Fechada'])
                ->default('aberta')
                ->native(false)
                ->required(),
            Forms\Components\TextInput::make('openings')
                ->label('Vagas')
                ->numeric()
                ->default(1)
                ->minValue(1),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                Tables\Columns\TextColumn::make('title')->label('Vaga')->searchable(),
                Tables\Columns\TextColumn::make('seniority')
                    ->label('Nível')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'jr'  => 'gray',
                        'pl'  => 'info',
                        'sr'  => 'warning',
                        'esp' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'jr'  => 'Júnior',
                        'pl'  => 'Pleno',
                        'sr'  => 'Sênior',
                        'esp' => 'Especialista',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'aberta'  => 'success',
                        'pausada' => 'warning',
                        'fechada' => 'danger',
                        default   => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'aberta'  => 'Aberta',
                        'pausada' => 'Pausada',
                        'fechada' => 'Fechada',
                        default   => $state,
                    }),
                Tables\Columns\TextColumn::make('openings')->label('Vagas')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('applications_count')
                    ->label('Candidaturas')
                    ->counts('applications')
                    ->badge()
                    ->color('info'),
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
