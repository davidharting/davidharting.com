<x-layout.app>
    <x-type.page-title>Text transformer</x-type.page-title>

    <div x-data="textTransformer" class="mx-auto mt-8 max-w-2xl space-y-6">
        <fieldset class="fieldset">
            <legend class="fieldset-legend">Your text</legend>
            <textarea
                x-model="input"
                class="textarea h-24 w-full text-base"
                placeholder="Type or paste here"
                autocapitalize="off"
                autocomplete="off"
                spellcheck="false"
                autofocus
            ></textarea>
        </fieldset>

        <template x-for="result in results" :key="result.key">
            <x-card>
                <div class="flex items-center justify-between gap-4">
                    <h2 class="card-title" x-text="result.label"></h2>
                    <button
                        type="button"
                        class="btn btn-primary btn-sm"
                        :disabled="input === ''"
                        x-on:click="copy(result)"
                        x-text="
                            copiedKey === result.key ? 'Copied!' : copyFailedKey === result.key ? 'Copy failed' : 'Copy'
                        "
                    ></button>
                </div>
                <p class="min-h-8 text-2xl break-words whitespace-pre-wrap" x-text="result.text"></p>
                <p
                    x-show="result.unchanged.length > 0"
                    x-text="
                        `No ${result.label.toLowerCase()} form for ${result.unchanged.join(' ')}, so left as typed.`
                    "
                    class="text-base-content/70 text-sm"
                ></p>
            </x-card>
        </template>
    </div>

    @vite('resources/js/text-transformer.js')
    {{-- Alpine ships inside Livewire's script, which only injects itself on pages with a Livewire component. --}}
    @livewireScripts
</x-layout.app>
