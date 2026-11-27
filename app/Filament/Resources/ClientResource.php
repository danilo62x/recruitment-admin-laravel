<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ClientResource\Pages;
use App\Filament\Resources\ClientResource\RelationManagers;
use App\Models\Client;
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

class ClientResource extends Resource
{
    protected static ?string $model = Client::class;
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?string $navigationGroup = 'Cadastros';
    protected static ?string $navigationLabel = 'Empresas';
    protected static ?string $modelLabel = 'Empresa';
    protected static ?string $pluralModelLabel = 'Empresas';
    protected static ?int $navigationSort = 1;

    protected const STATUSES = [
        'active'   => 'Ativa',
        'inactive' => 'Inativa',
    ];

    protected const INDUSTRIES = [
        'Tecnologia'       => 'Tecnologia',
        'Finanças'         => 'Finanças',
        'Saúde'            => 'Saúde',
        'Educação'         => 'Educação',
        'Varejo'           => 'Varejo',
        'Logística'        => 'Logística',
        'Indústria'        => 'Indústria',
        'Consultoria'      => 'Consultoria',
        'Telecomunicações' => 'Telecomunicações',
        'Energia'          => 'Energia',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email', 'industry', 'city'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Setor'  => $record->industry ?: '—',
            'Cidade' => $record->city ?: '—',
            'Status' => self::STATUSES[$record->status] ?? $record->status,
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::where('status', 'active')->count();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Dados da empresa')
                            ->description('Informações de identificação e contato.')
                            ->icon('heroicon-o-building-office-2')
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label('Razão social / Nome')
                                    ->required()
                                    ->maxLength(150)
                                    ->columnSpanFull(),
                                Forms\Components\Grid::make(2)->schema([
                                    Forms\Components\TextInput::make('email')
                                        ->label('E-mail')
                                        ->email()
                                        ->maxLength(150)
                                        ->prefixIcon('heroicon-o-envelope'),
                                    Forms\Components\TextInput::make('phone')
                                        ->label('Telefone')
                                        ->tel()
                                        ->maxLength(40)
                                        ->prefixIcon('heroicon-o-phone'),
                                    Forms\Components\TextInput::make('website')
                                        ->label('Site')
                                        ->url()
                                        ->maxLength(200)
                                        ->prefixIcon('heroicon-o-globe-alt'),
                                    Forms\Components\Select::make('industry')
                                        ->label('Setor')
                                        ->options(self::INDUSTRIES)
                                        ->searchable()
                                        ->native(false),
                                    Forms\Components\TextInput::make('city')
                                        ->label('Cidade'),
                                    Forms\Components\TextInput::make('country')
                                        ->label('País')
                                        ->default('Brasil'),
                                ]),
                            ]),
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
                        Forms\Components\Section::make('Logo')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                Forms\Components\FileUpload::make('logo')
                                    ->label('Logo da empresa')
                                    ->image()
                                    ->imageEditor()
                                    ->directory('clients/logos')
                                    ->maxSize(2048)
                                    ->helperText('PNG ou JPG até 2 MB.'),
                            ]),
                        Forms\Components\Section::make('Status')
                            ->icon('heroicon-o-signal')
                            ->schema([
                                Forms\Components\Select::make('status')
                                    ->label('Status')
                                    ->options(self::STATUSES)
                                    ->default('active')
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
                Tables\Columns\ImageColumn::make('logo')
                    ->label('')
                    ->square()
                    ->size(48)
                    ->defaultImageUrl(fn (Client $record): string => 'https://ui-avatars.com/api/?background=eef2ff&color=465fff&bold=true&name=' . urlencode($record->name)),
                Tables\Columns\TextColumn::make('name')
                    ->label('Empresa')
                    ->description(fn (Client $record): string => $record->industry ?: '—')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('city')
                    ->label('Cidade')
                    ->toggleable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('vacancies_count')
                    ->label('Vagas')
                    ->counts('vacancies')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'active' ? 'success' : 'danger')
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
                Tables\Filters\SelectFilter::make('industry')
                    ->label('Setor')
                    ->options(self::INDUSTRIES)
                    ->multiple(),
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
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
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
                    Tables\Actions\BulkAction::make('activate')
                        ->label('Ativar')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['status' => 'active']))
                        ->deselectRecordsAfterCompletion()
                        ->after(fn () => Notification::make()->title('Empresas ativadas')->success()->send()),
                    Tables\Actions\BulkAction::make('deactivate')
                        ->label('Desativar')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => 'inactive']))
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
                            Infolists\Components\ImageEntry::make('logo')
                                ->label('')
                                ->height(100)
                                ->defaultImageUrl(fn (Client $record): string => 'https://ui-avatars.com/api/?background=eef2ff&color=465fff&bold=true&size=128&name=' . urlencode($record->name))
                                ->grow(false),
                            Infolists\Components\Grid::make(2)->schema([
                                Infolists\Components\TextEntry::make('name')->label('Empresa')->size('lg')->weight('bold'),
                                Infolists\Components\TextEntry::make('status')
                                    ->label('Status')
                                    ->badge()
                                    ->color(fn (string $state): string => $state === 'active' ? 'success' : 'danger')
                                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                                Infolists\Components\TextEntry::make('email')->label('E-mail')->icon('heroicon-o-envelope')->copyable()->placeholder('—'),
                                Infolists\Components\TextEntry::make('phone')->label('Telefone')->icon('heroicon-o-phone')->placeholder('—'),
                                Infolists\Components\TextEntry::make('website')->label('Site')->icon('heroicon-o-globe-alt')->placeholder('—'),
                                Infolists\Components\TextEntry::make('industry')->label('Setor')->placeholder('—'),
                                Infolists\Components\TextEntry::make('city')->label('Cidade')->placeholder('—'),
                                Infolists\Components\TextEntry::make('country')->label('País')->placeholder('—'),
                            ]),
                        ])->from('md'),
                    ]),
                Infolists\Components\Section::make('Resumo')
                    ->schema([
                        Infolists\Components\TextEntry::make('vacancies_count')
                            ->label('Total de vagas')
                            ->state(fn (Client $record): int => $record->vacancies()->count())
                            ->badge()
                            ->color('info'),
                        Infolists\Components\TextEntry::make('open_vacancies')
                            ->label('Vagas abertas')
                            ->state(fn (Client $record): int => $record->vacancies()->where('status', 'aberta')->count())
                            ->badge()
                            ->color('success'),
                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Cliente desde')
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
            RelationManagers\VacanciesRelationManager::class,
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
            'index'  => Pages\ListClients::route('/'),
            'create' => Pages\CreateClient::route('/create'),
            'view'   => Pages\ViewClient::route('/{record}'),
            'edit'   => Pages\EditClient::route('/{record}/edit'),
        ];
    }
}
