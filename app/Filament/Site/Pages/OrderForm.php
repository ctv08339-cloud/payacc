<?php

namespace App\Filament\Site\Pages;

use App\Models\Gateway;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\GatewaySelector;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Radio;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class OrderForm extends Page implements Forms\Contracts\HasForms
{
    use Forms\Concerns\InteractsWithForms;

    protected static ?string $title = 'Choose your service';
    protected static ?string $slug = 'order';
    protected static bool $shouldRegisterNavigation = false;
    protected static string $view = 'filament.site.pages.order-form';

    public ?array $data = [];

    /** کنترل مراحل فرم (Step 1: اطلاعات | Step 2: انتخاب پرداخت) */
    public int $step = 1;

    /** ✅ بررسی پر بودن فیلدها قبل از رفتن به مرحله بعد */
    public function nextStep()
{
    // پاک کردن ارورهای قبلی
    $this->resetErrorBag();

    // قوانین مرحله ۱ (برای کاربران واردشده، فقط محصول لازم است)
    $rules = [
        'data.product_id' => ['required', 'exists:products,id'],
    ];

    // اگر مهمان است، نام/ایمیل/پسورد هم اجباری‌اند
    if (!Auth::check()) {
        $rules = array_merge($rules, [
            'data.name'      => ['required', 'string', 'max:255'],
            'data.email'     => ['required', 'email', 'max:190'],
            'data.password'  => ['required', 'min:6'],
        ]);
    }

    // این validate باعث می‌شود پیام خطا دقیقا زیر همان فیلد نمایش داده شود
    $this->validate($rules);

    // اگر همه‌چیز اوکی بود، برو مرحله ۲
    $this->step = 2;
}


    public function previousStep()
    {
        $this->step = 1;
    }

    public function mount(): void
    {
        $this->form->fill([
            'name'  => Auth::user()->name ?? null,
            'email' => Auth::user()->email ?? null,
            'payment_method' => 'paypal',
        ]);
    }

    public function form(Form $form): Form
    {
        $isGuest = !Auth::check();

        return $form
            ->schema([
                TextInput::make('name')
                    ->label('Your Name')
                    ->maxLength(255)
                    ->visible($isGuest),

                TextInput::make('email')
                    ->label('Your Email Address')
                    ->email()
                    ->maxLength(190)
                    ->visible($isGuest),

                TextInput::make('password')
                    ->label('Password')
                    ->password()
                    ->dehydrated(fn($state) => filled($state))
                    ->minLength(6)
                    ->visible($isGuest),

                Select::make('product_id')
                    ->label('Product')
                    ->options(fn() => Product::where('is_active', true)
                        ->orderBy('name')->pluck('name', 'id')->toArray())
                    ->searchable()
                    ->preload()
                    ->live()
                    ->afterStateUpdated(fn($state, Set $set) =>
                        $set('amount', $state ? (float)(Product::find($state)?->price ?? 0) : null))
                    ->hint(fn(Get $get) => optional(Product::find($get('product_id')))->description),

                TextInput::make('amount')
                    ->label('Amount (USD)')
                    ->numeric()
                    ->readOnly(),

                /** 👇 Payment method فقط در مرحله دوم نمایش داده می‌شود */
                Radio::make('payment_method')
                    ->label('Payment Method')
                    ->options([
                        'paypal' => 'PayPal',
                        'paygate' => 'Paygate (Crypto / Card Gateway)',
                    ])
                    ->inline()
                    ->visible(fn() => $this->step === 2),

                /** 👇 متن توضیحی جایگزین Notes */
                Forms\Components\View::make('filament.site.components.payment-info')
                    ->visible(fn() => $this->step === 1),
            ])
            ->statePath('data');
    }

    public function submit(): mixed
    {
        $data = $this->form->getState();

        // ✅ بررسی پر بودن فیلدها فقط در مرحله پرداخت
        $requiredFields = ['name', 'email', 'product_id', 'amount', 'payment_method'];
        foreach ($requiredFields as $field) {
            if (empty($data[$field])) {
                throw ValidationException::withMessages([
                    $field => ucfirst(str_replace('_', ' ', $field)) . ' is required.',
                ]);
            }
        }

        if (empty($data['product_id']) ||
            !Product::where('is_active', true)->whereKey($data['product_id'])->exists()) {
            throw ValidationException::withMessages(['product_id' => 'Please select a valid product.']);
        }

        $product = Product::find($data['product_id']);
        $amount = (float)$product->price;

        // ساخت یا لاگین کاربر
        $user = Auth::user();
        if (!$user) {
            $existing = User::where('email', $data['email'])->first();
            if ($existing) {
                if (!Auth::attempt(['email' => $data['email'], 'password' => $data['password']], true)) {
                    throw ValidationException::withMessages(['password' => 'The password does not match this email.']);
                }
                $user = Auth::user();
            } else {
                $user = User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => Hash::make($data['password']),
                    'is_admin' => false,
                ]);
                Auth::login($user, true);
            }
        }

        /**
         * ====================================================
         * 🪙 مسیر Paygate.to — هدایت مستقیم به درگاه
         * ====================================================
         */
        if ($data['payment_method'] === 'paygate') {
            $wallet = env('PAYGATE_RECEIVE_ADDRESS');
            $callback = route('paygate.return');
            $email = urlencode($user->email);
            $amountFormatted = number_format($amount, 2, '.', '');

            $walletResponse = Http::get('https://api.paygate.to/control/wallet.php', [
                'address' => $wallet,
                'callback' => $callback,
            ]);

            $walletData = $walletResponse->json();
            if (!isset($walletData['address_in'])) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Paygate API connection failed. Please try again later.',
                ]);
            }

            $addressIn = $walletData['address_in'];
            $paymentUrl = "https://checkout.paygate.to/process-payment.php?address={$addressIn}&amount={$amountFormatted}&provider=moonpay&email={$email}&currency=USD";

            Order::create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'name' => $user->name,
                'email' => $user->email,
                'amount' => $amount,
                'status' => 'pending',
                'tracking_code' => Str::ulid()->toBase32(),
                'service' => $product->name,
                'payment_instructions' => [
                    'provider' => 'paygate',
                    'wallet' => $wallet,
                    'address_in' => $addressIn,
                    'payment_url' => $paymentUrl,
                ],
            ]);

            return redirect()->away($paymentUrl);
        }

        /**
         * ====================================================
         * 💵 مسیر PayPal — ایمیل و خلاصه سفارش
         * ====================================================
         */
        $order = DB::transaction(function () use ($data, $user, $product, $amount) {
            $gateway = Gateway::where('is_active', true)
                ->whereRaw('(limit_amount - used_amount) >= ?', [$amount])
                ->orderByRaw('(limit_amount - used_amount) DESC')
                ->first();

            if (!$gateway) {
                throw ValidationException::withMessages([
                    'gateway_id' => 'No active PayPal gateway with enough capacity.',
                ]);
            }

            $gateway->increment('used_amount', $amount);
            if ($gateway->used_amount >= $gateway->limit_amount) {
                $gateway->update(['is_active' => false]);
            }

            $tracking = Str::ulid()->toBase32();

            $emailTemplate = GatewaySelector::generateEmailTemplate($gateway, (object)[
                'name' => $user->name,
                'amount' => $amount,
                'product' => $product,
                'tracking_code' => $tracking,
                'tracking_url' => url("/app/orders/{$tracking}/summary"),
            ]);

            $instructions = [
                'provider' => 'paypal',
                'method' => 'email',
                'display' => $gateway->display_name ?? ('PayPal #' . $gateway->id),
                'amount' => $amount,
                'email' => $gateway->email,
                'url' => $gateway->link,
                'email_subject' => 'Your PayPal Payment Instructions',
                'email_body' => $emailTemplate,
            ];

            $order = Order::create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'name' => $user->name,
                'email' => $user->email,
                'amount' => $amount,
                'gateway_id' => $gateway->id,
                'status' => 'pending',
                'tracking_code' => $tracking,
                'service' => $product->name,
                'payment_instructions' => $instructions,
            ]);

            Mail::raw($emailTemplate, function ($message) use ($user) {
                $message->to($user->email)
                    ->subject('Your PayPal Payment Instructions')
                    ->from(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
            });

            return $order;
        });

        Notification::make()
            ->title('Order created')
            ->body("Tracking: {$order->tracking_code}")
            ->success()
            ->send();

        $url = url("/app/orders/{$order->tracking_code}/summary");
        return redirect()->to($url);
    }
}
