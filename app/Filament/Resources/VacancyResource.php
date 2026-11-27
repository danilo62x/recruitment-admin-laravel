<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VacancyResource\Pages;
use App\Filament\Resources\VacancyResource\RelationManagers;
use App\Models\Vacancy;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class VacancyResource extends Resource
{
    protected static ?string $model = Vacancy::class;
    protected static ?string $recordTitleAttribute = 'title';
    protected static ?string $navigationIcon = 'heroicon-o-briefcase';
    protected static ?string $navigationGroup = 'RH';
    protected static ?string $navigationLabel = 'Vagas';
    protected static ?string $modelLabel = 'Vaga';
    protected static ?string $pluralModelLabel = 'Vagas';
    protected static ?int $navigationSort = 1;

    protected const SENIORITY_LABELS = [
        'jr'  => 'Júnior',
        'pl'  => 'Pleno',
        'sr'  => 'Sênior',
        'esp' => 'Especialista',
    ];

    protected const SENIORITY_COLORS = [
        'jr'  => 'gray',
        'pl'  => 'info',
        'sr'  => 'warning',
        'esp' => 'danger',
    ];

    protected const STATUS_LABELS = [
        'aberta'  => 'Aberta',
        'pausada' => 'Pausada',
        'fechada' => 'Fechada',
    ];

    protected const STATUS_COLORS = [
        'aberta'  => 'success',
        'pausada' => 'warning',
        'fechada' => 'danger',
    ];

    protected const SKILL_LEVELS = [
        'basico'        => 'Básico',
        'intermediario' => 'Intermediário',
        'avancado'      => 'Avançado',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'location', 'client.name'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Empresa'    => $record->client?->name ?? '—',
            'Senioridade' => self::SENIORITY_LABELS[$record->seniority] ?? $record->seniority,
            'Status'     => self::STATUS_LABELS[$record->status] ?? $record->status,
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::where('status', 'aberta')->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Dados da vaga')
                            ->description('Título, empresa e informações principais.')
                            ->icon('heroicon-o-briefcase')
                            ->schema([
                                Forms\Components\TextInput::make('title')
                                    ->label('Título da vaga')
                                    ->required()
                                    ->maxLength(150)
                                    ->columnSpanFull(),
                                Forms\Components\Grid::make(2)->schema([
                                    Forms\Components\Select::make('client_id')
                                        ->label('Empresa')
                                        ->relationship('client', 'name')
                                        ->searchable()
                                        ->preload()
                                        ->required()
                                        ->createOptionForm([
                                            Forms\Components\TextInput::make('name')->label('Nome')->required(),
                                            Forms\Components\TextInput::make('email')->label('E-mail')->email(),
                                        ]),
                                    Forms\Components\Select::make('seniority')
                                        ->label('Senioridade')
                                        ->options(self::SENIORITY_LABELS)
                                        ->default('pl')
                                        ->native(false)
                                        ->required(),
                                    Forms\Components\Select::make('status')
                                        ->label('Status')
                                        ->options(self::STATUS_LABELS)
                                        ->default('aberta')
                                        ->native(false)
                                        ->required(),
                                    Forms\Components\TextInput::make('openings')
                                        ->label('Vagas disponíveis')
                                        ->numeric()
                                        ->default(1)
                                        ->minValue(1)
                                        ->suffix('vaga(s)'),
                                    Forms\Components\TextInput::make('location')
                                        ->label('Localização')
                                        ->maxLength(150)
                                        ->placeholder('Ex.: São Paulo, SP'),
                                    Forms\Components\Toggle::make('remote')
                                        ->label('Aceita home office / remoto')
                                        ->inline(false),
                                ]),
                                Forms\Components\RichEditor::make('description')
                                    ->label('Descrição da vaga')
                                    ->toolbarButtons(['bold', 'italic', 'bulletList', 'orderedList', 'link', 'h2', 'h3', 'blockquote'])
                                    ->columnSpanFull(),
                            ]),

                        Forms\Components\Section::make('Competências exigidas')
                            ->description('Habilidades técnicas e comportamentais necessárias para a vaga.')
                            ->icon('heroicon-o-academic-cap')
                            ->schema([
                                Forms\Components\Repeater::make('skills')
                                    ->relationship()
                                    ->label('')
                                    ->schema([
                                        Forms\Components\TextInput::make('skill_name')
                                            ->label('Competência')
                                            ->required()
                                            ->maxLength(100)
                                            ->placeholder('Ex.: Laravel, React, SQL…')
                                            ->columnSpan(3),
                                        Forms\Components\Select::make('level')
                                            ->label('Nível')
                                            ->options(self::SKILL_LEVELS)
                                            ->default('intermediario')
                                            ->native(false)
                                            ->required()
                                            ->columnSpan(2),
                                        Forms\Components\Hidden::make('sort')
                                            ->default(0),
                                    ])
                                    ->columns(5)
                                    ->defaultItems(0)
                                    ->reorderableWithButtons()
                                    ->collapsible()
                                    ->cloneable()
                                    ->itemLabel(fn (array $state): ?string => ($state['skill_name'] ?? 'Nova competência') . ' — ' . (self::SKILL_LEVELS[$state['level'] ?? 'intermediario'] ?? ''))
                                    ->addActionLabel('Adicionar competência'),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Remuneração')
                            ->icon('heroicon-o-banknotes')
                            ->schema([
                                Forms\Components\TextInput::make('salary_min')
                                    ->label('Salário mínimo')
                                    ->numeric()
                                    ->prefix('R$')
                                    ->minValue(0),
                                Forms\Components\TextInput::make('salary_max')
                                    ->label('Salário máximo')
                                    ->numeric()
                                    ->prefix('R$')
                                    ->minValue(0)
                                    ->helperText('Deixe em branco se a faixa não for divulgada.'),
                            ]),
                        Forms\Components\Section::make('Encerramento')
                            ->icon('heroicon-o-calendar-days')
                            ->collapsed()
                            ->schema([
                                Forms\Components\DateTimePicker::make('closed_at')
                                    ->label('Fechada em')
                                    ->displayFormat('d/m/Y H:i')
                                    ->helperText('Preenchido automaticamente ao fechar a vaga.'),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Vaga')
                    ->description(fn (Vacancy $record): string => $record->client?->name ?? '—')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('seniority')
                    ->label('Nível')
                    ->badge()
                    ->color(fn (string $state): string => self::SENIORITY_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => self::SENIORITY_LABELS[$state] ?? $state)
                    ->sortable(),
                Tables\Columns\TextColumn::make('location')
                    ->label('Local')
                    ->toggleable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('openings')
                    ->label('Vagas')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('applications_count')
                    ->label('Candidaturas')
                    ->counts('applications')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\TextColumn::make('salary_min')
                    ->label('Salário mín.')
                    ->money('BRL')
                    ->sortable()
                    ->toggleable()
                    ->summarize(Average::make()->label('Média')->money('BRL')),
                Tables\Columns\ToggleColumn::make('remote')
                    ->label('Remoto'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => self::STATUS_LABELS[$state] ?? $state),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Publicada')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUS_LABELS)
                    ->multiple(),
                Tables\Filters\SelectFilter::make('seniority')
                    ->label('Senioridade')
                    ->options(self::SENIORITY_LABELS)
                    ->multiple(),
                Tables\Filters\SelectFilter::make('client')
                    ->label('Empresa')
                    ->relationship('client', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\TernaryFilter::make('remote')
                    ->label('Aceita remoto'),
                Tables\Filters\Filter::make('salary')
                    ->form([
                        Forms\Components\TextInput::make('salary_from')->label('Salário de')->numeric()->prefix('R$'),
                        Forms\Components\TextInput::make('salary_to')->label('Salário até')->numeric()->prefix('R$'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['salary_from'], fn (Builder $q, $v): Builder => $q->where('salary_min', '>=', $v))
                            ->when($data['salary_to'], fn (Builder $q, $v): Builder => $q->where('salary_max', '<=', $v));
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['salary_from'] ?? null) {
                            $indicators[] = 'Salário a partir de R$ ' . $data['salary_from'];
                        }
                        if ($data['salary_to'] ?? null) {
                            $indicators[] = 'Salário até R$ ' . $data['salary_to'];
                        }
                        return $indicators;
                    }),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('pausar')
                    ->label('Pausar')
                    ->icon('heroicon-o-pause-circle')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (Vacancy $record): bool => $record->status === 'aberta')
                    ->action(function (Vacancy $record): void {
                        $record->update(['status' => 'pausada']);
                        Notification::make()->title('Vaga pausada')->warning()->send();
                    }),
                Tables\Actions\Action::make('reabrir')
                    ->label('Reabrir')
                    ->icon('heroicon-o-play-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Vacancy $record): bool => $record->status === 'pausada')
                    ->action(function (Vacancy $record): void {
                        $record->update(['status' => 'aberta']);
                        Notification::make()->title('Vaga reaberta')->success()->send();
                    }),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\ReplicateAction::make()
                        ->excludeAttributes(['closed_at'])
                        ->beforeReplicaSaved(function (Vacancy $replica): void {
                            $replica->title = $replica->title . ' (cópia)';
                            $replica->status = 'aberta';
                        }),
                    Tables\Actions\DeleteAction::make(),
                    Tables\Actions\RestoreAction::make(),
                    Tables\Actions\ForceDeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('fechar')
                        ->label('Fechar vagas')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => 'fechada', 'closed_at' => now()]))
                        ->deselectRecordsAfterCompletion()
                        ->after(fn () => Notification::make()->title('Vagas encerradas')->success()->send()),
                    Tables\Actions\BulkAction::make('reabrir')
                        ->label('Reabrir vagas')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['status' => 'aberta', 'closed_at' => null]))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped();
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Split::make([
                    Infolists\Components\Section::make('Vaga')
                        ->schema([
                            Infolists\Components\TextEntry::make('title')->label('Título')->size('lg')->weight('bold'),
                            Infolists\Components\TextEntry::make('client.name')->label('Empresa')->placeholder('—'),
                            Infolists\Components\TextEntry::make('description')->label('Descrição')->html()->placeholder('—'),
                        ]),
                    Infolists\Components\Section::make('Detalhes')
                        ->schema([
                            Infolists\Components\TextEntry::make('seniority')
                                ->label('Senioridade')
                                ->badge()
                                ->color(fn (string $state): string => self::SENIORITY_COLORS[$state] ?? 'gray')
                                ->formatStateUsing(fn (string $state): string => self::SENIORITY_LABELS[$state] ?? $state),
                            Infolists\Components\TextEntry::make('status')
                                ->label('Status')
                                ->badge()
                                ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                                ->formatStateUsing(fn (string $state): string => self::STATUS_LABELS[$state] ?? $state),
                            Infolists\Components\TextEntry::make('openings')->label('Vagas abertas')->suffix(' vaga(s)'),
                            Infolists\Components\TextEntry::make('location')->label('Localização')->placeholder('—'),
                            Infolists\Components\IconEntry::make('remote')->label('Aceita remoto')->boolean(),
                            Infolists\Components\TextEntry::make('salary_min')->label('Salário mín.')->money('BRL')->placeholder('—'),
                            Infolists\Components\TextEntry::make('salary_max')->label('Salário máx.')->money('BRL')->placeholder('—'),
                            Infolists\Components\TextEntry::make('closed_at')->label('Encerrada em')->dateTime('d/m/Y')->placeholder('Em andamento'),
                        ])
                        ->grow(false),
                ])->from('md'),
                Infolists\Components\Section::make('Competências exigidas')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('skills')
                            ->label('')
                            ->schema([
                                Infolists\Components\TextEntry::make('skill_name')->label('Competência'),
                                Infolists\Components\TextEntry::make('level')
                                    ->label('Nível')
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'basico'        => 'gray',
                                        'intermediario' => 'info',
                                        'avancado'      => 'warning',
                                        default         => 'gray',
                                    })
                                    ->formatStateUsing(fn (string $state): string => self::SKILL_LEVELS[$state] ?? $state),
                            ])
                            ->columns(2),
                    ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ApplicationsRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListVacancies::route('/'),
            'create' => Pages\CreateVacancy::route('/create'),
            'view'   => Pages\ViewVacancy::route('/{record}'),
            'edit'   => Pages\EditVacancy::route('/{record}/edit'),
        ];
    }
}
