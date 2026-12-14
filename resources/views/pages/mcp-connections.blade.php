<x-filament::page>
    @if (count($this->servers()) > 0)
        <x-filament::section :heading="__('filament-mcp::oauth.connect_heading')">
            <div class="grid gap-4">
                <ol class="grid gap-2 text-sm" style="list-style: decimal; padding-inline-start: 1.25rem;">
                    <li>{{ __('filament-mcp::oauth.connect_step_1') }}</li>
                    <li>{{ __('filament-mcp::oauth.connect_step_2') }}</li>
                    <li>{{ __('filament-mcp::oauth.connect_step_3') }}</li>
                </ol>

                @foreach ($this->servers() as $server)
                    <div
                        class="grid gap-2"
                        wire:key="mcp-server-{{ $server->key }}"
                        x-data="{
                            copied: false,
                            failed: false,
                            async copy(text) {
                                try {
                                    await navigator.clipboard.writeText(text)
                                    this.copied = true
                                    this.failed = false
                                    setTimeout(() => this.copied = false, 2000)
                                } catch (error) {
                                    this.failed = true
                                }
                            },
                        }"
                    >
                        <p class="text-sm font-medium">{{ __('filament-mcp::oauth.server_url', ['name' => $server->name]) }}</p>
                        <div class="flex flex-wrap items-center gap-2">
                            <code class="text-sm" style="overflow-wrap: anywhere;">{{ $server->url() }}</code>
                            <x-filament::button type="button" size="sm" color="gray" x-on:click="copy({{ \Illuminate\Support\Js::from($server->url()) }})">
                                <span x-show="! copied">{{ __('filament-mcp::oauth.copy_url') }}</span>
                                <span x-show="copied" x-cloak>{{ __('filament-mcp::oauth.url_copied') }}</span>
                            </x-filament::button>
                        </div>
                        <p class="text-sm" x-show="failed" x-cloak>{{ __('filament-mcp::oauth.url_copy_failed') }}</p>
                    </div>
                @endforeach

                <ul class="grid gap-1 text-sm">
                    @foreach (__('filament-mcp::oauth.clients') as $client => $where)
                        <li><span class="font-medium">{{ $client }}:</span> {{ $where }}</li>
                    @endforeach
                </ul>
            </div>
        </x-filament::section>
    @endif

    <x-filament::section>
        <p>{{ __($this::canViewAllConnections() ? 'filament-mcp::oauth.all_description' : 'filament-mcp::oauth.description') }}</p>
    </x-filament::section>
    {{ $this->table }}
</x-filament::page>
