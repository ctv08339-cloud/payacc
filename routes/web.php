<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicOrderReceiptController;
use App\Http\Controllers\PaygateReturnController;
use App\Http\Controllers\PaygateWebhookController;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| این فایل شامل روت‌های عمومی پروژه است.
| پنل‌های Filament (admin و site) خودشون روت جداگانه تولید می‌کنند.
|
*/

// 🏠 صفحه‌ی خوش‌آمد یا لندینگ (اختیاری)
Route::get('/', fn () => view('welcome'));

// 🧭 داشبورد Breeze (اختیاری)
Route::get('/dashboard', fn () => view('dashboard'))
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// 👤 پروفایل کاربر (Breeze)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| 🔁 Short Redirects
|--------------------------------------------------------------------------
|
| چون پنل Site روی مسیر 'app' تنظیم شده،
| فرم سفارش واقعاً در /app/order قرار دارد.
| برای راحتی کاربران، /order را به آن ریدایرکت می‌کنیم.
|
*/
Route::redirect('/order', '/app/order')->name('order.short');

/*
|--------------------------------------------------------------------------
| 📄 Public Order Receipt (for Guests)
|--------------------------------------------------------------------------
|
| این مسیر برای نمایش رسید سفارش به مهمان‌هاست.
| فقط با لینک امضاشده (signed URL) قابل مشاهده است.
|
| مثال:
|   /orders/ABCD1234/receipt?signature=...
|
*/
Route::get('/orders/{tracking_code}/receipt', [PublicOrderReceiptController::class, 'show'])
    ->name('orders.receipt')
    ->middleware('signed');

/*
|--------------------------------------------------------------------------
| 💳 Paygate.to Payment Routes
|--------------------------------------------------------------------------
|
| مسیرهای برگشت و وبهوک درگاه Paygate.to
| برای تأیید پرداخت و انتقال کاربر به صفحه نهایی.
|
*/
Route::any('/paygate/webhook', [PaygateWebhookController::class, 'handle'])
    ->name('paygate.webhook');

Route::get('/paygate/return', [PaygateReturnController::class, 'return'])
    ->name('paygate.return');

/*
|--------------------------------------------------------------------------
| 🧩 هماهنگی بین ثبت‌نام Breeze و Filament Site
|--------------------------------------------------------------------------
|
| در این بخش، وقتی کاربر جدید ثبت‌نام می‌کند، علاوه بر ورود به گارد web،
| داخل گارد filament_site هم لاگین می‌شود و مستقیماً به داشبورد خودش می‌رود.
|
*/
Route::post('/register', function (\Illuminate\Http\Request $request) {
    $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
        'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
    ]);

    $user = User::create([
        'name' => $request->name,
        'email' => $request->email,
        'password' => bcrypt($request->password),
    ]);

    // ورود به گارد web
    Auth::login($user);

    // هماهنگی با پنل Filament Site
    if (Auth::guard('filament_site')->check() === false) {
        Auth::guard('filament_site')->login($user);
    }

    return redirect()->to('/app'); // مسیر اصلی داشبورد site
})->name('register.custom');

/*
|--------------------------------------------------------------------------
| ⚠️ نکته مهم
|--------------------------------------------------------------------------
|
| هیچ روت مستقیمی برای /order اینجا نسازید؛
| چون صفحه‌ی OrderForm توسط Filament Site Panel مدیریت می‌شود.
|
*/
Route::get('/paygate/return', PaygateReturnController::class)->name('paygate.return');
// 📦 مسیرهای Breeze Auth (login/register و ...)
require __DIR__ . '/auth.php';
