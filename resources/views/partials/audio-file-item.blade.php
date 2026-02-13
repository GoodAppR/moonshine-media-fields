@props([
    'file' => [],
    'index' => 0,
    'removable' => true,
    'removableAttributes' => null,
    'hiddenAttributes' => null,
    'mediaAttributes' => [],
    'showPreview' => true,
])
@php
    $fullPath = $file['full_path'] ?? $file;
    $rawValue = $file['raw_value'] ?? $fullPath;
    $filename = $file['name'] ?? basename($rawValue);
    $itemAttrs = isset($file['attributes']) ? $file['attributes']->merge(['data-id' => $index]) : null;
@endphp
<div
    {{ $itemAttrs?->merge(['class' => 'x-removeable dropzone-item dropzone-item-file msf-audio-item relative flex items-center gap-3 w-full min-w-0 flex-1 p-3 rounded-lg border border-base-300 dark:border-base-600 bg-base-200/50 dark:bg-base-700/30']) }}
    @if(is_null($itemAttrs))
    class="x-removeable dropzone-item dropzone-item-file msf-audio-item relative flex items-center gap-3 w-full min-w-0 flex-1 p-3 rounded-lg border border-base-300 dark:border-base-600 bg-base-200/50 dark:bg-base-700/30"
    @endif
>
    <x-moonshine::form.input
        type="hidden"
        :attributes="$hiddenAttributes"
        :value="$rawValue"
    />

    <div class="flex-1 min-w-0">
        <div class="text-sm font-medium truncate text-base-content mb-2">
            {{ $filename }}
        </div>
        @if($showPreview)
        <div class="msf-audio-player w-full min-w-0" x-data="msfAudioListItem()" x-init="init()">
                <audio x-ref="audioEl" src="{{ $fullPath }}" preload="{{ $mediaAttributes['preload'] ?? 'metadata' }}"
                    @if(!empty($mediaAttributes['loop'])) loop @endif
                    @if(!empty($mediaAttributes['muted'])) muted @endif
                ></audio>
                <button type="button" class="msf-audio-play-btn" @click="togglePlay()" aria-label="Play/Pause">
                    <svg x-show="!playing" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M8 5v14l11-7z"/>
                    </svg>
                    <svg x-show="playing" x-cloak xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/>
                    </svg>
                </button>
                <div class="msf-audio-track-wrap">
                    <input type="range" class="msf-audio-track" min="0" max="100" step="0.1"
                        :value="progress" @input="seek($event.target.value)" @click.stop
                    >
                </div>
                <span class="msf-audio-time" x-text="timeText"></span>
        </div>
        @else
        <div class="flex items-center gap-2 text-base-content/70">
            <x-moonshine::icon icon="play" class="size-4" />
            <span class="text-xs">Аудиофайл</span>
        </div>
        @endif
    </div>

    @if($removable)
        <button
            type="button"
            class="btn btn-sm btn-ghost text-error shrink-0 msf-audio-remove-btn"
            title="Удалить"
            aria-label="Удалить"
            x-on:click.prevent="$event.target.closest('.x-removeable').remove()"
        >
            <x-moonshine::icon icon="x-mark" class="size-5" />
        </button>
    @endif
</div>
