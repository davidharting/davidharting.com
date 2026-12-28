<x-layout.app cross-document-transitions transition-direction="forward">
    <article class="mx-auto mb-12 max-w-2xl">
        <a href="{{ $backUrl }}" class="tap-target link text-sm text-base-content/70 link-hover">← Words</a>

        <div class="mt-6">
            <x-words.entry :word="$word" :status="$status" :reviews="$reviews" />
        </div>
    </article>
</x-layout.app>
