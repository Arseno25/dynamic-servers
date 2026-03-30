<x-filament-panels::page>
    <style>
        .ds-settings-page {
            display: grid;
            gap: 1.25rem;
        }

        .ds-settings-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: .75rem;
            padding-top: 1rem;
            border-top: 1px solid rgba(148, 163, 184, 0.18);
        }

        .ds-settings-actions__hint {
            margin-right: auto;
            color: #64748b;
            font-size: .78rem;
            line-height: 1.45;
        }

        html.dark .ds-settings-actions {
            border-top-color: rgba(71, 85, 105, 0.45);
        }

        html.dark .ds-settings-actions__hint {
            color: #94a3b8;
        }
    </style>

    <form wire:submit="save" class="ds-settings-page">
        {{ $this->form }}

        <div class="ds-settings-actions">
            <div class="ds-settings-actions__hint">
                Changes here affect navigation, polling, widget visibility, and safety controls for the plugin UI.
            </div>

            <x-filament::button type="submit" icon="heroicon-m-check">
                Save settings
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
