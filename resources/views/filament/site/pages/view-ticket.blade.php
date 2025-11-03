<x-filament::page>
    <div class="space-y-6">

        {{-- جزئیات تیکت --}}
        <div class="p-4 border border-gray-700 rounded-xl bg-gray-900/60">
            <h2 class="text-lg font-semibold text-amber-400">{{ $ticket->subject }}</h2>
            <p class="text-sm text-gray-400">
                Department: {{ ucfirst($ticket->department) }} |
                Status: {{ ucfirst($ticket->status) }} |
                Priority: {{ ucfirst($ticket->priority) }}
            </p>
        </div>

        {{-- پیام‌ها --}}
        @foreach ($this->messages as $msg)
            <div class="p-4 rounded-xl border border-gray-700 bg-gray-800">
                <div class="flex justify-between text-sm text-gray-400 mb-1">
                    <span class="font-semibold text-gray-100">{{ $msg->sender->name ?? 'User' }}</span>
                    <span>{{ $msg->created_at->format('Y-m-d H:i') }}</span>
                </div>
                <div class="text-gray-200">{!! nl2br(e($msg->message)) !!}</div>
            </div>
        @endforeach

        {{-- فرم پاسخ --}}
        <form wire:submit.prevent="sendReply" class="space-y-3">
            <div>
                <label class="text-sm text-gray-300">Your Reply</label>
                <textarea
                    wire:model.defer="reply"
                    rows="4"
                    class="w-full rounded-lg border border-gray-700 bg-gray-900 text-black p-3 text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500 outline-none"
                    placeholder="Type your reply..."
                ></textarea>
            </div>

            <button
                type="submit"
                class="px-4 py-2 bg-[rgb(245,158,11)] hover:bg-amber-600 text-white font-semibold rounded-lg"
            >
                Send Reply
            </button>
        </form>
    </div>
</x-filament::page>
