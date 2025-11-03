<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Models\EmailTemplate;

class PaygateReturnController extends Controller
{
    public function __invoke(Request $request)
    {
        $status = $request->get('status');
        $amount = $request->get('amount');
        $email  = auth()->user()?->email ?? 'example@gmail.com';

        // ✅ اگر پرداخت موفق بود
        if ($status === 'success') {

            // پیدا کردن تمپلت ایمیل payget از دیتابیس
            $template = \App\Models\EmailTemplate::where('slug', 'payget')->first();

            if ($template) {

                // ساخت نمونه سفارش موقت برای درج در قالب
                $order = (object)[
                    'name' => auth()->user()?->name ?? 'User',
                    'service' => 'Premium Plan',
                    'amount' => $amount,
                    'tracking_code' => 'PGT-' . strtoupper(uniqid()),
                ];

                // جایگزینی مقادیر در قالب ایمیل
                $body = str_replace(
                    ['{name}', '{service}', '{amount}', '{tracking_code}'],
                    [$order->name, $order->service, $order->amount, $order->tracking_code],
                    $template->body ?? ''
                );

                // ارسال ایمیل تأیید پرداخت
                Mail::raw($body, function ($message) use ($email, $template) {
                    $message->to($email)
                            ->subject($template->subject ?? 'Your Paygate Payment Confirmation')
                            ->from(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
                });
            }

            // نمایش صفحه موفقیت
            return response()->view('paygate.success', [
                'amount' => $amount,
            ]);
        }

        // در صورت شکست پرداخت
        return response()->view('paygate.failed');
    }
}
