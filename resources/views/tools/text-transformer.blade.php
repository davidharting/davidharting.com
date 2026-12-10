<x-layout.app>
    <x-type.page-title>Text transformer</x-type.page-title>

    <div x-data="textTransformer" class="mx-auto mt-6 max-w-2xl space-y-4">
        <fieldset class="fieldset">
            <legend class="fieldset-legend">Your text</legend>
            <textarea
                x-ref="input"
                x-model="input"
                class="textarea h-20 w-full text-base"
                aria-label="Your text"
                placeholder="Type or paste here"
                autocapitalize="off"
                autocorrect="off"
                autocomplete="off"
                spellcheck="false"
                autofocus
            ></textarea>
            <button
                type="button"
                class="btn btn-ghost btn-sm justify-self-end"
                :disabled="input === ''"
                x-on:click="clear()"
            >
                Clear
            </button>
        </fieldset>

        <p class="sr-only" aria-live="polite" x-text="status"></p>

        <template x-for="result in results" :key="result.key">
            <section class="card card-sm shadow-sm">
                <div class="card-body">
                    <div class="flex items-center justify-between gap-4">
                        <h2 class="card-title" x-text="result.label"></h2>
                        <button
                            type="button"
                            class="btn btn-primary min-w-28"
                            :disabled="! hasText"
                            x-on:click="copy(result, $el.closest('.card').querySelector('[data-result-text]'))"
                            x-text="buttonLabel(result)"
                        ></button>
                    </div>
                    <p
                        data-result-text
                        class="min-h-8 font-sans text-2xl break-words whitespace-pre-wrap select-all"
                        x-text="result.text"
                    ></p>
                    <p
                        x-show="result.unchanged.length > 0"
                        x-text="
                            `No ${result.label.toLowerCase()} form for ${result.unchanged.join(' ')}, so left as typed.`
                        "
                        class="text-base-content/70 text-sm"
                    ></p>
                </div>
            </section>
        </template>
    </div>

    {{-- Its own Vite entry, so only this page downloads it. --}}
    @vite('resources/js/text-transformer.js')
    {{-- Alpine ships inside Livewire's script, which only injects itself on pages with a Livewire component. --}}
    @livewireScripts
</x-layout.app>
