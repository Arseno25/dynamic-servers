<x-filament-panels::page>
    <style>
        .ds-scaling-grid {
            display: grid;
            gap: 1rem;
            grid-template-columns: repeat(12, minmax(0, 1fr));
        }

        .ds-scaling-card {
            grid-column: span 12;
            border: 1px solid rgba(148, 163, 184, 0.22);
            border-radius: 1rem;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.96) 0%, rgba(248, 250, 252, 0.98) 100%);
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.05);
            padding: 1rem;
        }

        .ds-scaling-card__head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: .75rem;
            margin-bottom: .85rem;
        }

        .ds-scaling-card__title {
            margin: 0;
            font-size: .95rem;
            font-weight: 700;
            line-height: 1.3;
        }

        .ds-scaling-card__description {
            margin: .2rem 0 0;
            color: #64748b;
            font-size: .78rem;
            line-height: 1.45;
        }

        .ds-scaling-card--policy .ds-scaling-card__title {
            color: #2563eb;
        }

        .ds-scaling-card--pressure .ds-scaling-card__title {
            color: #059669;
        }

        .ds-scaling-card--warnings .ds-scaling-card__title {
            color: #d97706;
        }

        .ds-scaling-card--actions .ds-scaling-card__title {
            color: #7c3aed;
        }

        .ds-scaling-kv {
            display: grid;
            gap: .55rem;
        }

        .ds-scaling-kv__item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            padding: .625rem .75rem;
            border-radius: .8rem;
            background: rgba(248, 250, 252, 0.95);
        }

        .ds-scaling-kv__label {
            color: #64748b;
            font-size: .8rem;
            line-height: 1.35;
        }

        .ds-scaling-kv__value {
            color: #0f172a;
            font-size: .85rem;
            font-weight: 700;
            text-align: right;
            line-height: 1.35;
        }

        .ds-scaling-note {
            margin-top: .75rem;
            color: #64748b;
            font-size: .76rem;
            line-height: 1.45;
        }

        .ds-scaling-actions {
            display: grid;
            gap: .75rem;
        }

        .ds-scaling-action {
            border-radius: .9rem;
            background: rgba(248, 250, 252, 0.95);
            padding: .75rem .85rem;
        }

        .ds-scaling-action__top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            margin-bottom: .4rem;
        }

        .ds-scaling-action__name {
            color: #0f172a;
            font-size: .85rem;
            font-weight: 700;
            line-height: 1.35;
        }

        .ds-scaling-action__message {
            color: #475569;
            font-size: .78rem;
            line-height: 1.45;
        }

        .ds-scaling-action__time {
            margin-top: .3rem;
            color: #94a3b8;
            font-size: .72rem;
            line-height: 1.3;
        }

        html.dark .ds-scaling-card {
            border-color: rgba(71, 85, 105, 0.55);
            background: linear-gradient(180deg, rgba(15, 23, 42, 0.96) 0%, rgba(17, 24, 39, 0.98) 100%);
            box-shadow: none;
        }

        html.dark .ds-scaling-card__description,
        html.dark .ds-scaling-kv__label,
        html.dark .ds-scaling-note {
            color: #94a3b8;
        }

        html.dark .ds-scaling-kv__item,
        html.dark .ds-scaling-action {
            background: rgba(30, 41, 59, 0.8);
        }

        html.dark .ds-scaling-kv__value,
        html.dark .ds-scaling-action__name {
            color: #e2e8f0;
        }

        html.dark .ds-scaling-action__message {
            color: #cbd5e1;
        }

        html.dark .ds-scaling-action__time {
            color: #94a3b8;
        }

        @media (min-width: 1024px) {
            .ds-scaling-card--policy,
            .ds-scaling-card--pressure,
            .ds-scaling-card--warnings {
                grid-column: span 4;
            }

            .ds-scaling-card--actions {
                grid-column: span 12;
            }

            .ds-scaling-actions {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
    </style>

    <div class="ds-scaling-grid">
        <section class="ds-scaling-card ds-scaling-card--policy">
            <div class="ds-scaling-card__head">
                <div>
                    <h3 class="ds-scaling-card__title">Active policy</h3>
                    <p class="ds-scaling-card__description">Current scaling policy used by operators and automation.</p>
                </div>
                <x-filament::badge color="info">
                    {{ str($policy->mode)->headline() }}
                </x-filament::badge>
            </div>

            <div class="ds-scaling-kv">
                <div class="ds-scaling-kv__item">
                    <span class="ds-scaling-kv__label">Name</span>
                    <span class="ds-scaling-kv__value">{{ $policy->name }}</span>
                </div>
                <div class="ds-scaling-kv__item">
                    <span class="ds-scaling-kv__label">Desired</span>
                    <span class="ds-scaling-kv__value">{{ $policy->desired_servers }} server(s)</span>
                </div>
                <div class="ds-scaling-kv__item">
                    <span class="ds-scaling-kv__label">Min / max</span>
                    <span class="ds-scaling-kv__value">{{ $policy->min_servers }} / {{ $policy->max_servers }}</span>
                </div>
                <div class="ds-scaling-kv__item">
                    <span class="ds-scaling-kv__label">Cooldown</span>
                    <span class="ds-scaling-kv__value">{{ $policy->cooldown_seconds }}s</span>
                </div>
                <div class="ds-scaling-kv__item">
                    <span class="ds-scaling-kv__label">Queue mode</span>
                    <span class="ds-scaling-kv__value">{{ str($policy->queue_metric_mode)->headline() }}</span>
                </div>
            </div>
        </section>

        <section class="ds-scaling-card ds-scaling-card--pressure">
            <div class="ds-scaling-card__head">
                <div>
                    <h3 class="ds-scaling-card__title">Pressure snapshot</h3>
                    <p class="ds-scaling-card__description">Live queue signal converted into desired capacity guidance.</p>
                </div>
                <x-filament::badge color="success">
                    {{ $pressure['queue_name'] }}
                </x-filament::badge>
            </div>

            <div class="ds-scaling-kv">
                <div class="ds-scaling-kv__item">
                    <span class="ds-scaling-kv__label">Metric</span>
                    <span class="ds-scaling-kv__value">{{ $pressure['label'] }}</span>
                </div>
                <div class="ds-scaling-kv__item">
                    <span class="ds-scaling-kv__label">Current pressure</span>
                    <span class="ds-scaling-kv__value">{{ $pressure['value'] }}</span>
                </div>
                <div class="ds-scaling-kv__item">
                    <span class="ds-scaling-kv__label">Suggested desired</span>
                    <span class="ds-scaling-kv__value">{{ $pressure['suggested_desired_count'] }}</span>
                </div>
                <div class="ds-scaling-kv__item">
                    <span class="ds-scaling-kv__label">Wait time / server</span>
                    <span class="ds-scaling-kv__value">{{ $policy->wait_time_per_server }}s</span>
                </div>
            </div>
        </section>

        <section class="ds-scaling-card ds-scaling-card--warnings">
            <div class="ds-scaling-card__head">
                <div>
                    <h3 class="ds-scaling-card__title">Warnings</h3>
                    <p class="ds-scaling-card__description">Quick health summary before manual intervention.</p>
                </div>
                <x-filament::badge color="{{ ($summary['errored'] ?? 0) > 0 || ($summary['hanging_detected'] ?? 0) > 0 ? 'warning' : 'gray' }}">
                    {{ (($summary['errored'] ?? 0) > 0 || ($summary['hanging_detected'] ?? 0) > 0) ? 'Attention' : 'Stable' }}
                </x-filament::badge>
            </div>

            <div class="ds-scaling-kv">
                <div class="ds-scaling-kv__item">
                    <span class="ds-scaling-kv__label">Hanging</span>
                    <span class="ds-scaling-kv__value">{{ $summary['hanging_detected'] ?? 0 }}</span>
                </div>
                <div class="ds-scaling-kv__item">
                    <span class="ds-scaling-kv__label">Errored</span>
                    <span class="ds-scaling-kv__value">{{ $summary['errored'] ?? 0 }}</span>
                </div>
                <div class="ds-scaling-kv__item">
                    <span class="ds-scaling-kv__label">Provisioned</span>
                    <span class="ds-scaling-kv__value">{{ $summary['running'] ?? 0 }}</span>
                </div>
            </div>

            <p class="ds-scaling-note">
                Manual scaling updates desired capacity first, then hands reconciliation back to the Spatie engine.
            </p>
        </section>

        <section class="ds-scaling-card ds-scaling-card--actions">
            <div class="ds-scaling-card__head">
                <div>
                    <h3 class="ds-scaling-card__title">Recent scale actions</h3>
                    <p class="ds-scaling-card__description">Compact audit trail of the latest scaling and reconciliation activity.</p>
                </div>
                <x-filament::badge color="gray">
                    {{ $recentScaleActions->count() }} item(s)
                </x-filament::badge>
            </div>

            <div class="ds-scaling-actions">
                @forelse ($recentScaleActions as $log)
                    <article class="ds-scaling-action">
                        <div class="ds-scaling-action__top">
                            <div class="ds-scaling-action__name">{{ str($log->action)->headline() }}</div>
                            <x-filament::badge
                                :color="$log->status === 'failed' ? 'danger' : ($log->status === 'completed' || $log->status === 'success' ? 'success' : 'gray')"
                            >
                                {{ str($log->status)->headline() }}
                            </x-filament::badge>
                        </div>
                        <div class="ds-scaling-action__message">{{ $log->message ?: 'No message recorded.' }}</div>
                        <div class="ds-scaling-action__time">{{ $log->created_at?->diffForHumans() }}</div>
                    </article>
                @empty
                    <div class="ds-scaling-action">
                        <div class="ds-scaling-action__message">No scale actions have been logged yet.</div>
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</x-filament-panels::page>
