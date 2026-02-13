@props([
    'value' => '',
    'files' => [],
    'isRemovable' => false,
    'canDownload' => false,
    'removableAttributes' => null,
    'hiddenAttributes' => null,
    'dropzoneAttributes' => null,
    'mediaAttributes' => [],
    'showPreview' => true,
])
<div class="form-group form-group-dropzone msf-audio-field" {{ $attributes->only('data-field-selector') }}
    x-data="msfAudioForm()" x-init="init()">
    <x-moonshine::form.input
        type="file"
        {{ $attributes->merge(['class' => 'form-file-upload msf-audio-input'])->except(['id', 'data-field-selector'])}}
    />

    @if($files !== [])
        <div class="dropzone mt-2" data-remove-on-form-reset="1">
            <div {{ $dropzoneAttributes?->merge(['class' => 'dropzone-items space-y-3']) ?? "class=dropzone-items space-y-3" }}>
                @foreach($files as $index => $file)
                    @include('moonshine-media-fields::partials.audio-file-item', [
                        'file' => $file,
                        'index' => $index,
                        'removable' => $isRemovable,
                        'removableAttributes' => $removableAttributes,
                        'hiddenAttributes' => $hiddenAttributes,
                        'mediaAttributes' => $mediaAttributes ?? [],
                        'showPreview' => $showPreview,
                    ])
                @endforeach
            </div>
        </div>
    @endif

    @if($showPreview)
    <template x-if="previewItem">
        <div class="mt-2 msf-audio-item flex items-center gap-3 w-full min-w-0 flex-1 p-3 rounded-lg border border-base-300 dark:border-base-600 bg-base-200/50 dark:bg-base-700/30"
            x-effect="previewItem && $nextTick(() => bindPreviewPlayer())">
            <div class="flex-1 min-w-0">
                <div class="text-sm font-medium truncate text-base-content mb-2" x-text="previewItem.name"></div>
                <div class="msf-audio-player w-full min-w-0">
                    <audio x-ref="previewAudio" :src="previewItem?.url" preload="{{ $mediaAttributes['preload'] ?? 'metadata' }}"
                        @if(!empty($mediaAttributes['loop'])) loop @endif
                        @if(!empty($mediaAttributes['muted'])) muted @endif
                    ></audio>
                    <button type="button" class="msf-audio-play-btn" @click="togglePreviewPlay()" aria-label="Play/Pause">
                        <svg x-show="!playing" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                        <svg x-show="playing" x-cloak xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
                    </button>
                    <div class="msf-audio-track-wrap">
                        <input type="range" class="msf-audio-track" min="0" max="100" step="0.1"
                            :value="progress" @input="seekPreview($event.target.value)" @click.stop>
                    </div>
                    <span class="msf-audio-time" x-text="timeText"></span>
                </div>
                <p class="mt-1 text-xs text-base-content/60">Прослушать медиафайл</p>
            </div>
            <button type="button" class="btn btn-sm btn-ghost text-error shrink-0 msf-audio-remove-btn"
                title="Удалить" aria-label="Удалить"
                x-on:click.prevent="clearPreview()">
                <x-moonshine::icon icon="x-mark" class="size-5" />
            </button>
        </div>
    </template>
    @endif
</div>
