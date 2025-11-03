<x-filament-panels::page>
    {{-- فرم اصلی سفارش (وصل به متد submit در OrderForm.php) --}}
    <x-filament-panels::form wire:submit="submit" class="max-w-xl mx-auto w-full space-y-8">

        {{-- ====================== مرحله ۱: اطلاعات کاربر + محصول + یادداشت ====================== --}}
        @if($step === 1)
            <div class="space-y-6">
                {{ $this->form }}
            </div>

            <div class="pt-4">
                <x-filament::button type="button" wire:click="nextStep" class="w-full py-3 text-base font-semibold">
                    Next
                </x-filament::button>
            </div>
        @endif

        {{-- ====================== مرحله ۲: انتخاب روش پرداخت ====================== --}}
        @if($step === 2)
            <div 
                x-data 
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                class="space-y-8"
            >
                <h2 class="text-xl font-semibold text-center text-gray-100">
                    Select Your Payment Method
                </h2><br>

                <div class="space-y-4">
                    {{-- گزینه PayPal --}}
                    <label
                        for="paypalOption"
                        class="flex items-center justify-between border rounded-2xl px-6 py-4 cursor-pointer transition-all duration-200
                               {{ $data['payment_method'] === 'paypal'
                                    ? 'border-primary-500 bg-gray-800/60 shadow-lg scale-[1.02]'
                                    : 'border-gray-700 hover:border-primary-400 hover:bg-gray-800/40' }}">
                        <div class="flex items-center gap-4">
                            <input type="radio"
                                   id="paypalOption"
                                   wire:model="data.payment_method"
                                   value="paypal"
                                   class="text-primary-500 focus:ring-primary-500">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/b/b5/PayPal.svg" alt="PayPal" class="h-8">
                            
                        </div>
                        <p class="text-xs text-gray-400">Recommended for global users</p>
                    </label>

                    {{-- گزینه Paygate --}}
                    <label
                        for="paygateOption"
                        class="flex items-center justify-between border rounded-2xl px-6 py-4 cursor-pointer transition-all duration-200
                               {{ $data['payment_method'] === 'paygate'
                                    ? 'border-primary-500 bg-gray-800/60 shadow-lg scale-[1.02]'
                                    : 'border-gray-700 hover:border-primary-400 hover:bg-gray-800/40' }}">
                        <div class="flex items-center gap-4">
                            <input type="radio"
                                   id="paygateOption"
                                   wire:model="data.payment_method"
                                   value="paygate"
                                   class="text-primary-500 focus:ring-primary-500">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/0/04/Visa.svg" alt="Paygate" class="h-8">
                            
                        </div>
                        <p class="text-xs text-gray-400">Supports Visa, MasterCard & Crypto</p>
                    </label>
                </div>

                {{-- دکمه‌های پایین --}}
                <div class="flex justify-between items-center pt-6">
                    <x-filament::button type="button" wire:click="previousStep" color="gray" class="px-6">
                        Back
                    </x-filament::button>

                    <x-filament::button type="submit" class="px-8 py-3 text-base font-semibold">
                        Continue to payment
                    </x-filament::button>
                </div>
            </div>
        @endif

    </x-filament-panels::form>
</x-filament-panels::page>
