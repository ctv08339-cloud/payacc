<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use Illuminate\Support\Facades\Log;

class PaygateWebhookController extends Controller
{
    public function handle(Request $request)
    {
        // ما در callback، tracking_code را QueryString می‌فرستیم
        $tracking = $request->query('tracking');

        if (!$tracking) {
            Log::warning('Paygate webhook without tracking', ['ip' => $request->ip(), 'all' => $request->all()]);
            return response('missing tracking', 400);
        }

        $order = Order::where('tracking_code', $tracking)->first();
        if (!$order) {
            Log::warning('Paygate webhook order not found', ['tracking' => $tracking]);
            return response('order not found', 404);
        }

        // گزینه: اینجا می‌تونی payload را ذخیره کنی
        $pi = (array) ($order->payment_instructions ?? []);
        $pi['paygate_webhook_payload'] = $request->all();
        $order->payment_instructions = $pi;

        // ساده‌ترین منطق: وقتی وبهوک خورد → موفق
        if ($order->status !== 'success') {
            $order->status = 'success';
        }
        $order->save();

        Log::info('Paygate webhook processed', ['tracking' => $tracking]);

        return response('ok', 200);
    }
}
