<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ApplicationResource\Pages;
use App\Models\Application;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ApplicationResource extends Resource
{
    protected static ?string $model = Application::class;
    protected static ?string $recordTitleAttribute = 'id';
    protected static ?string $navigationIcon = 'heroicon-o-document-check';
    protected static ?string $navigationGroup = 'RH';
    protected static ?string $navigationLabel = 'Candidaturas';
    protected static ?string $modelLabel = 'Candidatura';
    protected static ?string $pluralModelLabel = 'Candidaturas';
    protected static ?int $navigationSort = 3;

    protected const STAGE_LABELS = [
        'triagem'     => 'Triagem',
        'entrevista'  => 'Entrevista',
        'proposta'    => 'Proposta',
        'contratado'  => 'Contratado',
        'reprovado'   => 'Reprovado',
    ];

    protected const STAGE_COLORS = [
        'triagem'     => 'gray',
        'entrevista'  => 'info',
        'proposta'    => 'warning',
        'contratado'  => 'success',
        'reprovado'   => 'danger',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['candidate.name', 'vacancy.title'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Candidato' => $record->candidate?->name ?? '—',
            'Vaga'      => $record->vacancy?->title ?? '—',
            'Etapa'     => self::STAGE_LABELS[$record->stage] ?? $record->stage,
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::whereIn('stage', ['triagem', 'entrevista'])->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Candidatura')
                    ->description('Vinculo entre candidato e vaga.')
                    ->icon('heroicon-o-document-check')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('candidate_id')
                            ->label('Candidato')
                            ->relationship('candidate', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')->label('Nome')->required(),
                                Forms\Components\TextInput::make('email')->label('E-mail')->email()->required()->unique('candidates', 'email'),
                            ]),
                        Forms\Components\Select::make('vacancy_id')
                            ->label('Vaga')
                            ->relationship('vacancy', 'title')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('stage')
                            ->label('Etapa do processo')
                            ->options(self::STAGE_LABELS)
                            ->default('triagem')
                            ->native(false)
                            ->required(),
                        Forms\Components\TextInput::make('salary_proposed')
                            ->label('Salário proposto')
                            ->numeric()
                            ->prefix('R$')
                            ->minValue(0)
                            ->helperText('Proposta salarial negociada.'),
                        Forms\Components\DateTimePicker::make('applied_at')
                            ->label('Data da candidatura')
                            ->default(now())
                            ->displayFormat('d/m/Y H:i')
                            ->required(),
                    ]),
                Forms\Components\Section::make('Observações')
                    ->icon('heroicon-o-pencil-square')
                    ->collapsed()
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('Notas do processo')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('candidate.avatar')
                    ->label('')
                    ->circular()
                    ->defaultImageUrl(fn (Application $record): string => 'https://ui-avatars.com/api/?background=465fff&color=fff&name=' . urlencode($record->candidate?->name ?? '?')),
                Tables\Columns\TextColumn::make('candidate.name')
                    ->label('Candidato')
                    ->description(fn (Application $record): string => $record->candidate?->email ?? '—')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('vacancy.title')
                    ->label('Vaga')
                    ->description(fn (Application $record): string => $record->vacancy?->client?->name ?? '—')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('stage')
                    ->label('Etapa')
                    ->badge()
                    ->color(fn (string $state): string => self::STAGE_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => self::STAGE_LABELS[$state] ?? $state),
                Tables\Columns\TextColumn::make('salary_proposed')
                    ->label('Salário proposto')
                    ->money('BRL')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable()
                    ->summarize(Average::make()->label('Média')->money('BRL')),
                Tables\Columns\TextColumn::make('applied_at')
                    ->label('Candidatou-se em')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('stage')
                    ->label('Etapa')
                    ->options(self::STAGE_LABELS)
                    ->multiple(),
                Tables\Filters\SelectFilter::make('vacancy')
                    ->label('Vaga')
                    ->relationship('vacancy', 'title')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('candidate')
                    ->label('Candidato')
                    ->relationship('candidate', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\Filter::make('applied_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Candidatura de'),
                        Forms\Components\DatePicker::make('until')->label('Candidatura até'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $q, $v): Builder => $q->whereDate('applied_at', '>=', $v))
                            ->when($data['until'], fn (Builder $q, $v): Builder => $q->whereDate('applied_at', '<=', $v));
                    }),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('avancar')
                    ->label('Avançar etapa')
                    ->icon('heroicon-o-arrow-right-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Application $record): bool => ! in_array($record->stage, ['contratado', 'reprovado']))
                    ->action(function (Application $record): void {
                        $flow = ['triagem' => 'entrevista', 'entrevista' => 'proposta', 'proposta' => 'contratado'];
                        $next = $flow[$record->stage] ?? null;
                        if ($next) {
                            $record->update(['stage' => $next]);
                            Notification::make()->title('Candidatura avançada para: ' . self::STAGE_LABELS[$next])->success()->send();
                        }
                    }),
                Tables\Actions\Action::make('reprovar')
                    ->label('Reprovar')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Application $record): bool => ! in_array($record->stage, ['contratado', 'reprovado']))
                    ->action(function (Application $record): void {
                        $record->update(['stage' => 'reprovado']);
                        Notification::make()->title('Candidatura reprovada')->warning()->send();
                    }),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                    Tables\Actions\RestoreAction::make(),
                    Tables\Actions\ForceDeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('reprovar')
                        ->label('Reprovar selecionados')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['stage' => 'reprovado']))
                        ->deselectRecordsAfterCompletion()
                        ->after(fn () => Notification::make()->title('Candidaturas reprovadas')->success()->send()),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('applied_at', 'desc')
            ->striped();
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Split::make([
                    Infolists\Components\Section::make('Candidatura')
                        ->schema([
                            Infolists\Components\TextEntry::make('candidate.name')->label('Candidato')->size('lg')->weight('bold'),
                            Infolists\Components\TextEntry::make('candidate.email')->label('E-mail')->icon('heroicon-o-envelope')->copyable(),
                            Infolists\Components\TextEntry::make('vacancy.title')->label('Vaga'),
                            Infolists\Components\TextEntry::make('vacancy.client.name')->label('Empresa'),
                            Infolists\Components\TextEntry::make('applied_at')->label('Data da candidatura')->dateTime('d/m/Y H:i'),
                        ])
                        ->columns(2),
                    Infolists\Components\Section::make('Processo')
                        ->schema([
                            Infolists\Components\TextEntry::make('stage')
                                ->label('Etapa atual')
                                ->badge()
                                ->color(fn (string $state): string => self::STAGE_COLORS[$state] ?? 'gray')
                                ->formatStateUsing(fn (string $state): string => self::STAGE_LABELS[$state] ?? $state),
                            Infolists\Components\TextEntry::make('salary_proposed')
                                ->label('Salário proposto')
                                ->money('BRL')
                                ->placeholder('Não informado'),
                        ])
                        ->grow(false),
                ])->from('md'),
                Infolists\Components\Section::make('Observações')
                    ->collapsed()
                    ->schema([
                        Infolists\Components\TextEntry::make('notes')->label('')->placeholder('Sem observações.'),
                    ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListApplications::route('/'),
            'create' => Pages\CreateApplication::route('/create'),
            'view'   => Pages\ViewApplication::route('/{record}'),
            'edit'   => Pages\EditApplication::route('/{record}/edit'),
        ];
    }
}
