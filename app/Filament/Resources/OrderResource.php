<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use App\Models\Gateway;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Filters\SelectFilter;
use App\Filament\Site\Pages\OrderSummary;
use Illuminate\Database\Eloquent\Builder;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon  = 'heroicon-o-shopping-cart';
    protected static ?string $navigationGroup = 'Payments';
    protected static ?string $navigationLabel = 'Orders';
    protected static ?string $pluralLabel     = 'Orders';
    protected static ?string $slug            = 'orders';

    /** فرم ایجاد / ویرایش سفارش */
    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('Customer Name')
                ->required(),

            Forms\Components\TextInput::make('email')
                ->email()
                ->label('Email')
                ->required(),

            Forms\Components\TextInput::make('service')
                ->label('Service Name')
                ->required(),

            Forms\Components\TextInput::make('amount')
                ->numeric()
                ->label('Amount ($)')
                ->required()
                ->disabled(fn ($record) => filled($record)),

            Forms\Components\Select::make('gateway_id')
                ->label('Gateway')
                ->options(fn () => Gateway::pluck('email', 'id'))
                ->searchable()
                ->helperText('If left empty, a suitable gateway will be auto-assigned.')
                ->nullable()
                ->disabled(fn ($record) => filled($record)),

            Forms\Components\Textarea::make('description')
                ->label('Description')
                ->rows(2)
                ->nullable(),

            Forms\Components\Select::make('status')
                ->label('Status')
                ->options([
                    'pending' => 'Pending',
                    'success' => 'Paid',
                    'failed'  => 'Failed',
                ])
                ->default('pending')
                ->required(),

            Forms\Components\TextInput::make('tracking_code')
                ->label('Tracking Code')
                ->disabled()
                ->dehydrated(false),
        ])->columns(2);
    }

    /** جدول نمایش سفارش‌ها */
    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(null)
            ->columns([
                TextColumn::make('id')->label('ID')->sortable(),
                TextColumn::make('name')->label('Customer')->searchable(),
                TextColumn::make('email')->label('Email')->searchable(),
                TextColumn::make('service')->label('Service')->sortable(),
                TextColumn::make('amount')->label('Amount ($)')->money('usd', true)->sortable(),
                TextColumn::make('gateway.email')->label('Gateway')->sortable(),
                TextColumn::make('payment_instructions.email_body')
                    ->label('Email Body (preview)')
                    ->limit(40)
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),
                BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'success',
                        'danger'  => 'failed',
                    ])
                    ->formatStateUsing(fn ($state) => ucfirst($state))
                    ->sortable(),
                TextColumn::make('tracking_code')
                    ->label('Tracking Code')
                    ->copyable()
                    ->copyMessage('Copied!')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable(),
            ])
            ->modifyQueryUsing(function ($query) {
                // اگر در پنل site هستیم
                $panelId = filament()->getCurrentPanel()?->getId();
                if ($panelId === 'site') {
                    // مهمان → جدول خالی
                    if (auth()->guest()) {
                        $query->whereRaw('0 = 1');
                    } else {
                        // کاربر لاگین → فقط سفارش‌های خودش
                        $query->where('user_id', auth()->id());
                    }
                }
            })
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'success' => 'Paid',
                        'failed'  => 'Failed',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('summary')
                    ->label('View Summary')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->url(fn ($record) => OrderSummary::getUrl(
                        ['tracking_code' => $record->tracking_code],
                        panel: 'site'
                    ))
                    ->openUrlInNewTab()
                    ->visible(fn ($record) =>
                        auth()->user()?->is_admin ||
                        auth()->id() === $record->user_id
                    ),
                Tables\Actions\Action::make('view_email_body')
                    ->label('View Email')
                    ->icon('heroicon-o-eye')
                    ->modalHeading('Email Body')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->visible(fn ($record) => filled(data_get($record, 'payment_instructions.email_body')))
                    ->modalContent(function ($record) {
                        $body = (string) data_get($record, 'payment_instructions.email_body');
                        return blank($body)
                            ? 'No email body found for this order.'
                            : view('components.view-email-body', ['body' => $body]);
                    }),
                Tables\Actions\EditAction::make()
                    ->visible(fn () => auth()->user()?->is_admin),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()
                    ->visible(fn () => auth()->user()?->is_admin),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'edit'   => Pages\EditOrder::route('/{record}/edit'),
        ];
    }

    /** فیلتر نمایش سفارش‌ها برای مهمان و کاربران لاگین */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $panelId = filament()->getCurrentPanel()?->getId();

        if ($panelId === 'site') {
            if (auth()->guest()) {
                return $query->whereRaw('0 = 1'); // مهمان → لیست خالی
            }
            return $query->where('user_id', auth()->id()); // فقط سفارش‌های خودش
        }

        return $query; // پنل ادمین → همه سفارش‌ها
    }

    /** قبل از ایجاد سفارش، در صورت نبودن درگاه، یکی خودکار انتخاب شود */
    public static function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tracking_code'] = $data['tracking_code'] ?? strtoupper(str()->random(10));
        $data['status'] = $data['status'] ?? 'pending';
        $data['user_id'] = auth()->id();

        if (empty($data['gateway_id'])) {
            if (method_exists(Gateway::class, 'pickForAmount')) {
                $gateway = Gateway::pickForAmount((float) $data['amount']);
                if (! $gateway) {
                    throw new \Exception('No active gateway with enough limit.');
                }
                $data['gateway_id'] = $gateway->id;
            }
        }

        return $data;
    }

    /** بعد از ایجاد سفارش، مصرف گیت‌وی را افزایش دهد (اگر متد addUsage داری) */
    public static function afterCreate(Order $record): void
    {
        if ($record->gateway && method_exists($record->gateway, 'addUsage')) {
            $record->gateway->addUsage((float) $record->amount);
        }
    }

    public static function canViewAny(): bool
    {
        return true;
    }
}
