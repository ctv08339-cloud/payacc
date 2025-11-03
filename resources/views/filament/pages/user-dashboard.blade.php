<x-filament::page>
    <div class="space-y-6">
        <div class="bg-white dark:bg-gray-800 shadow-sm rounded-2xl p-6">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
                Welcome back, {{ auth()->user()->name }} 👋
            </h2>
            <p class="text-gray-600 dark:text-gray-300 mt-2">
                Here you can view your <strong>orders</strong>, manage your <strong>tickets</strong>, and update your profile.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div class="bg-blue-50 dark:bg-gray-700 rounded-xl p-4 text-center">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100">My Orders</h3>
                <p class="text-gray-600 dark:text-gray-300 text-sm">View your active and past orders.</p>
            </div>

            <div class="bg-green-50 dark:bg-gray-700 rounded-xl p-4 text-center">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100">Support Tickets</h3>
                <p class="text-gray-600 dark:text-gray-300 text-sm">Get help and track your requests.</p>
            </div>

            <div class="bg-amber-50 dark:bg-gray-700 rounded-xl p-4 text-center">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100">Account Settings</h3>
                <p class="text-gray-600 dark:text-gray-300 text-sm">Manage your profile and security options.</p>
            </div>
        </div>
    </div>
</x-filament::page>
