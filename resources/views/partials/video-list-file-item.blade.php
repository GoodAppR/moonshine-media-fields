@props([
    'file' => [],
    'index' => 0,
    'removable' => true,
    'removableAttributes' => null,
    'hiddenAttributes' => null,
    'mediaAttributes' => [],
    'gridMode' => false,
    'poster' => null,
    'allowPosterPerVideo' => false,
    'mimeType' => 'video/mp4',
])
@php
    $fullPath = $file['full_path'] ?? $file['fullPath'] ?? (is_object($file) && method_exists($file, 'getFullPath') ? $file->getFullPath() : $file);
    $rawValue = $file['raw_value'] ?? $file['rawValue'] ?? (is_object($file) && method_exists($file, 'getRawValue') ? $file->getRawValue() : $fullPath);
    $filename = $file['name'] ?? (is_object($file) && method_exists($file, 'getName') ? $file->getName() : basename(is_string($rawValue) ? $rawValue : $fullPath));
    $displayName = basename($filename);
    $itemAttrs = isset($file['attributes']) ? $file['attributes']->merge(['data-id' => $index]) : null;
    $itemClass = 'x-removeable dropzone-item dropzone-item-file msf-video-list-item rounded-lg border border-base-300 dark:border-base-600 p-3 bg-base-200/50 flex flex-col overflow-hidden';
    if (!$gridMode) {
        $itemClass .= ' shrink-0 snap-center';
    } else {
        $itemClass .= ' min-w-0';
    }
@endphp
<div
    {{ $itemAttrs?->merge(['class' => $itemClass]) }}
    @if(is_null($itemAttrs)) class="{{ $itemClass }}" @endif
>
    <x-moonshine::form.input type="hidden" :attributes="$hiddenAttributes" :value="$rawValue" />
    <div class="msf-video-player-wrap">
        <video class="w-full rounded aspect-video object-contain" controls preload="{{ $mediaAttributes['preload'] ?? 'metadata' }}"
            style="max-height: 280px; min-height: 180px;"
            @if(!empty($mediaAttributes['loop'])) loop @endif
            @if(!empty($mediaAttributes['muted'])) muted @endif
            @if($poster && isset($poster['url'])) poster="{{ $poster['url'] }}" @endif
            src="{{ $fullPath }}"
        >
            <source src="{{ $fullPath }}" type="{{ $mimeType }}">
            Ваш браузер не поддерживает воспроизведение видео.
        </video>
    </div>
    @if($allowPosterPerVideo)
    <div class="mt-2" x-data="{ posterRemoved: false }">
        <div x-data="msfPosterPreview()" x-init="init()">
            <template x-if="previewUrl">
                <div class="mb-2">
                    <p class="text-xs text-base-content/60 mb-1">Превью постера</p>
                    <img :src="previewUrl" alt="Превью постера" class="w-24 h-24 object-cover rounded">
                </div>
            </template>
        </div>
        @if($poster && isset($poster['path']) && isset($poster['url']))
        <div class="mb-2 flex items-start gap-2" x-show="!posterRemoved">
            <div>
                <p class="text-xs text-base-content/60 mb-1">Постер</p>
                <img src="{{ $poster['url'] }}" alt="Постер" class="w-24 h-24 object-cover rounded">
            </div>
            <button type="button" class="btn btn-circle btn-sm btn-error shrink-0 mt-5" title="Удалить постер" aria-label="Удалить"
                @click="posterRemoved = true; $el.closest('[x-data]').querySelector('[data-poster-keep]').value = '';">
                <x-moonshine::icon icon="x-mark" />
            </button>
        </div>
        @endif
        <input type="hidden" name="video_list_posters_keep[{{ $index }}]" value="{{ $poster['path'] ?? '' }}" data-poster-keep>
        <div class="mt-1">
            <label class="text-xs text-base-content/60 block mb-1">Загрузить новый постер</label>
            <input type="file" accept="image/*" name="video_list_posters[{{ $index }}]" class="form-file-upload form-control text-xs">
        </div>
    </div>
    @endif
    <div class="flex items-center justify-between gap-2 mt-1 min-w-0">
        <span class="text-xs truncate flex-1" title="{{ $filename }}">{{ $displayName }}</span>
        @if($removable)
            <button type="button" class="btn btn-sm btn-ghost text-error shrink-0"
                title="Удалить из списка" aria-label="Удалить"
                x-on:click.prevent="$event.currentTarget.closest('.x-removeable').remove()">
                <x-moonshine::icon icon="x-mark" class="size-5" />
            </button>
        @endif
    </div>
</div>
