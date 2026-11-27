<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CandidateResource\Pages;
use App\Filament\Resources\CandidateResource\RelationManagers;
use App\Models\Candidate;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CandidateResource extends Resource
{
    protected static ?string $model = Candidate::class;
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationGroup = 'Cadastros';
    protected static ?string $navigationLabel = 'Candidatos';
    protected static ?string $modelLabel = 'Candidato';
    protected static ?string $pluralModelLabel = 'Candidatos';
    protected static ?int $navigationSort = 2;

    protected const STATUSES = [
        'ativo'      => 'Ativo',
        'inativo'    => 'Inativo',
        'contratado' => 'Contratado',
    ];

    protected const STATUS_COLORS = [
        'ativo'      => 'success',
        'inativo'    => 'danger',
        'contratado' => 'info',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email', 'current_role', 'city'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Cargo'  => $record->current_role ?: '—',
            'E-mail' => $record->email,
            'Status' => self::STATUSES[$record->status] ?? $record->status,
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::where('status', 'ativo')->count();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Dados pessoais')
                            ->description('Informações de contato e perfil profissional.')
                            ->icon('heroicon-o-user-circle')
                            ->schema([
                                Forms\Components\FileUpload::make('avatar')
                                    ->label('Foto')
                                    ->avatar()
                                    ->image()
                                    ->imageEditor()
                                    ->directory('candidates/avatars')
                                    ->columnSpanFull(),
                                Forms\Components\TextInput::make('name')
                                    ->label('Nome completo')
                                    ->required()
                                    ->maxLength(150),
                                Forms\Components\TextInput::make('email')
                                    ->label('E-mail')
                                    ->email()
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->prefixIcon('heroicon-o-envelope'),
                                Forms\Components\TextInput::make('phone')
                                    ->label('Telefone')
                                    ->tel()
                                    ->maxLength(40)
                                    ->prefixIcon('heroicon-o-phone'),
                                Forms\Components\TextInput::make('current_role')
                                    ->label('Cargo atual')
                                    ->maxLength(150)
                                    ->prefixIcon('heroicon-o-briefcase'),
                                Forms\Components\TextInput::make('linkedin')
                                    ->label('LinkedIn')
                                    ->url()
                                    ->maxLength(250)
                                    ->prefixIcon('heroicon-o-link'),
                                Forms\Components\TextInput::make('city')
                                    ->label('Cidade'),
                                Forms\Components\TextInput::make('country')
                                    ->label('País')
                                    ->default('Brasil'),
                            ])
                            ->columns(2),
                        Forms\Components\Section::make('Observações')
                            ->icon('heroicon-o-pencil-square')
                            ->collapsed()
                            ->schema([
                                Forms\Components\Textarea::make('notes')
                                    ->label('Notas internas')
                                    ->rows(4)
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Currículo')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Forms\Components\FileUpload::make('resume')
                                    ->label('Arquivo do currículo')
                                    ->acceptedFileTypes(['application/pdf'])
                                    ->directory('candidates/resumes')
                                    ->maxSize(5120)
                                    ->helperText('PDF até 5 MB.'),
                            ]),
                        Forms\Components\Section::make('Status')
                            ->icon('heroicon-o-signal')
                            ->schema([
                                Forms\Components\Select::make('status')
                                    ->label('Status')
                                    ->options(self::STATUSES)
                                    ->default('ativo')
                                    ->native(false)
                                    ->required(),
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
                Tables\Columns\ImageColumn::make('avatar')
                    ->label('')
                    ->circular()
                    ->defaultImageUrl(fn (Candidate $record): string => 'https://ui-avatars.com/api/?background=465fff&color=fff&name=' . urlencode($record->name)),
                Tables\Columns\TextColumn::make('name')
                    ->label('Candidato')
                    ->description(fn (Candidate $record): string => $record->email)
                    ->searchable(['name', 'email'])
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('current_role')
                    ->label('Cargo atual')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('city')
                    ->label('Cidade')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('applications_count')
                    ->label('Candidaturas')
                    ->counts('applications')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Cadastro')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUSES),
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Cadastrado de'),
                        Forms\Components\DatePicker::make('until')->label('Cadastrado até'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $q, $v): Builder => $q->whereDate('created_at', '>=', $v))
                            ->when($data['until'], fn (Builder $q, $v): Builder => $q->whereDate('created_at', '<=', $v));
                    }),
                Tables\Filters\Filter::make('has_linkedin')
                    ->label('Com LinkedIn')
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('linkedin'))
                    ->toggle(),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\Action::make('contratar')
                        ->label('Marcar como contratado')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->requiresConfirmation()
                        ->visible(fn (Candidate $record): bool => $record->status === 'ativo')
                        ->action(function (Candidate $record): void {
                            $record->update(['status' => 'contratado']);
                            Notification::make()->title('Candidato marcado como contratado')->success()->send();
                        }),
                    Tables\Actions\DeleteAction::make(),
                    Tables\Actions\RestoreAction::make(),
                    Tables\Actions\ForceDeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('ativar')
                        ->label('Ativar')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['status' => 'ativo']))
                        ->deselectRecordsAfterCompletion()
                        ->after(fn () => Notification::make()->title('Candidatos ativados')->success()->send()),
                    Tables\Actions\BulkAction::make('desativar')
                        ->label('Desativar')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => 'inativo']))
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
                Infolists\Components\Section::make()
                    ->schema([
                        Infolists\Components\Split::make([
                            Infolists\Components\ImageEntry::make('avatar')
                                ->label('')
                                ->circular()
                                ->defaultImageUrl(fn (Candidate $record): string => 'https://ui-avatars.com/api/?background=465fff&color=fff&size=128&name=' . urlencode($record->name))
                                ->grow(false),
                            Infolists\Components\Grid::make(2)->schema([
                                Infolists\Components\TextEntry::make('name')->label('Nome')->size('lg')->weight('bold'),
                                Infolists\Components\TextEntry::make('status')
                                    ->label('Status')
                                    ->badge()
                                    ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                                Infolists\Components\TextEntry::make('email')->label('E-mail')->icon('heroicon-o-envelope')->copyable(),
                                Infolists\Components\TextEntry::make('phone')->label('Telefone')->icon('heroicon-o-phone')->placeholder('—'),
                                Infolists\Components\TextEntry::make('current_role')->label('Cargo atual')->placeholder('—'),
                                Infolists\Components\TextEntry::make('linkedin')->label('LinkedIn')->icon('heroicon-o-link')->placeholder('—'),
                                Infolists\Components\TextEntry::make('city')->label('Cidade')->placeholder('—'),
                                Infolists\Components\TextEntry::make('country')->label('País')->placeholder('—'),
                            ]),
                        ])->from('md'),
                    ]),
                Infolists\Components\Section::make('Resumo')
                    ->schema([
                        Infolists\Components\TextEntry::make('applications_count')
                            ->label('Total de candidaturas')
                            ->state(fn (Candidate $record): int => $record->applications()->count())
                            ->badge()
                            ->color('info'),
                        Infolists\Components\TextEntry::make('hired_count')
                            ->label('Contratações')
                            ->state(fn (Candidate $record): int => $record->applications()->where('stage', 'contratado')->count())
                            ->badge()
                            ->color('success'),
                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Cadastrado em')
                            ->date('d/m/Y'),
                    ])
                    ->columns(3),
                Infolists\Components\Section::make('Observações')
                    ->collapsed()
                    ->schema([
                        Infolists\Components\TextEntry::make('notes')->label('')->placeholder('Sem observações.'),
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
            'index'  => Pages\ListCandidates::route('/'),
            'create' => Pages\CreateCandidate::route('/create'),
            'view'   => Pages\ViewCandidate::route('/{record}'),
            'edit'   => Pages\EditCandidate::route('/{record}/edit'),
        ];
    }
}
