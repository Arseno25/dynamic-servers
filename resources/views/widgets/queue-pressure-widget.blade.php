<x-filament-widgets::widget>
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-gray-900">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <p class="text-sm font-semibold text-gray-900 dark:text-white">Queue pressure</p>
                <p class="mt-2 text-3xl font-semibold text-gray-900 dark:text-white">{{ $pressure['value'] }}</p>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $pressure['label'] }} on queue {{ $pressure['queue_name'] }}</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-lg bg-gray-50 p-4 dark:bg-white/5">
                    <p class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">Suggested desired</p>
                    <p class="mt-2 text-2xl font-semibold text-gray-900 dark:text-white">{{ $pressure['suggested_desired_count'] }}</p>
                </div>
                <div class="rounded-lg bg-gray-50 p-4 dark:bg-white/5">
                    <p class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">Provisioned</p>
                    <p class="mt-2 text-2xl font-semibold text-gray-900 dark:text-white">{{ $provisionedCount }}</p>
                </div>
            </div>
        </div>

        <p class="mt-4 text-xs text-gray-500 dark:text-gray-400">
            The widget does not provision servers directly. It surfaces operator guidance and the current target derived from the active policy.
        </p>
    </div>
</x-filament-widgets::widget>
