<x-filament-panels::page>
    <div class="space-y-6 print:space-y-3">

        {{-- هدر و دکمه پرینت --}}
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-semibold">Order Summary</h2>
                <p class="text-sm text-gray-500">Tracking: {{ $this->order->tracking_code }}</p>
            </div>
            <div class="flex items-center gap-2">
                <x-filament::button
                    color="gray"
                    icon="heroicon-o-printer"
                    onclick="window.print()"
                >Print</x-filament::button>

                <x-filament::button
                    tag="a"
                    href="{{ route('filament.site.pages.orders.index') }}"
                    icon="heroicon-o-queue-list"
                >My Orders</x-filament::button>
            </div>
        </div>

        {{-- کارت اطلاعات سفارش --}}
        <x-filament::section>
            <x-slot name="heading">Order</x-slot>
            <x-slot name="description">Basic details</x-slot>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <dt class="text-xs text-gray-500">Service</dt>
                    <dd class="font-medium">{{ $this->order->product->name ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-500">Amount</dt>
                    <dd class="font-medium">{{ number_format((float)$this->order->amount, 2) }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-500">Status</dt>
                    <dd>
                        @php
                            $status = $this->order->status ?? 'pending';
                            $map = [
                                'pending' => 'warning',
                                'paid' => 'success',
                                'canceled' => 'danger',
                            ];
                        @endphp
                        <x-filament::badge color="{{ $map[$status] ?? 'gray' }}">{{ ucfirst($status) }}</x-filament::badge>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-500">Created at</dt>
                    <dd class="font-medium">{{ $this->order->created_at?->format('Y-m-d H:i') }}</dd>
                </div>
            </dl>
        </x-filament::section>

        {{-- کارت دستور پرداخت (سانیتایز شده) --}}
        <x-filament::section>
            <x-slot name="heading">Payment Instructions</x-slot>
            <x-slot name="description">How to complete payment</x-slot>

            <div class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <div class="text-xs text-gray-500">Provider</div>
                        <div class="font-medium">{{ $this->publicInstructions['provider'] ?? '—' }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">Method</div>
                        <div class="font-medium">
                            {{ Str::title($this->publicInstructions['delivery_mode'] ?? '—') }}
                        </div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">Display</div>
                        <div class="font-medium">{{ $this->publicInstructions['display'] ?? '—' }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">Amount</div>
                        <div class="font-medium">{{ number_format((float)($this->publicInstructions['amount'] ?? $this->order->amount), 2) }}</div>
                    </div>
                </div>

                @if(!empty($this->publicInstructions['email']))
                    <x-filament::alert color="info" icon="heroicon-o-envelope">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <div class="text-xs text-gray-500">Pay to this email</div>
                                <div class="font-mono text-sm">{{ $this->publicInstructions['email'] }}</div>
                            </div>
                            <x-filament::button
                                size="sm"
                                icon="heroicon-o-clipboard"
                                x-on:click="navigator.clipboard.writeText('{{ $this->publicInstructions['email'] }}')"
                            >Copy</x-filament::button>
                        </div>
                    </x-filament::alert>
                @endif

                @if(!empty($this->publicInstructions['url']))
                    <x-filament::alert color="info" icon="heroicon-o-link">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <div class="text-xs text-gray-500">Payment URL</div>
                                <a class="font-mono text-sm underline" href="{{ $this->publicInstructions['url'] }}" target="_blank" rel="noopener">
                                    {{ $this->publicInstructions['url'] }}
                                </a>
                            </div>
                            <x-filament::button
                                size="sm"
                                icon="heroicon-o-clipboard"
                                x-on:click="navigator.clipboard.writeText('{{ $this->publicInstructions['url'] }}')"
                            >Copy</x-filament::button>
                        </div>
                    </x-filament::alert>
                @endif

                {{-- عنوان و متن ایمیل کامل --}}
                @if(!empty($this->publicInstructions['email_subject']) || !empty($this->publicInstructions['email_body']))
                    <div class="space-y-2">
                        @if(!empty($this->publicInstructions['email_subject']))
                            <div>
                                <div class="text-xs text-gray-500">Email subject</div>
                                <div class="font-medium">{{ $this->publicInstructions['email_subject'] }}</div>
                            </div>
                        @endif

                        @if(!empty($this->publicInstructions['email_body']))
                            <div>
                                <div class="text-xs text-gray-500 mb-1">Email body</div>
                                <pre class="whitespace-pre-wrap rounded-lg bg-gray-50 p-3 text-sm border border-gray-200">{{ $this->publicInstructions['email_body'] }}</pre>
                            </div>
                        @endif
                    </div>
                @endif

                @if(!empty($this->publicInstructions['note']))
                    <x-filament::alert color="warning" icon="heroicon-o-information-circle">
                        {{ $this->publicInstructions['note'] }}
                    </x-filament::alert>
                @endif
            </div>
        </x-filament::section>

        {{-- راهنمای چاپ --}}
        <p class="text-xs text-gray-400 print:hidden">Tip: برای ذخیره، روی Print بزن و «Save as PDF» انتخاب کن.</p>
    </div>
</x-filament-panels::page>
