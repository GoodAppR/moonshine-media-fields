@props([
    'file' => [],
    'index' => 0,
    'removable' => true,
    'removableAttributes' => null,
    'hiddenAttributes' => null,
    'mediaAttributes' => [],
    'poster' => null,
    'mimeType' => 'video/mp4',
])
@php
    $fullPath = $file['full_path'] ?? $file['fullPath'] ?? (is_object($file) && method_exists($file, 'getFullPath') ? $file->getFullPath() : $file);
    $rawValue = $file['raw_value'] ?? $file['rawValue'] ?? (is_object($file) && method_exists($file, 'getRawValue') ? $file->getRawValue() : $fullPath);
    $filename = $file['name'] ?? (is_object($file) && method_exists($file, 'getName') ? $file->getName() : basename(is_string($rawValue) ? $rawValue : $fullPath));
    $displayName = basename($filename);
    $itemAttrs = isset($file['attributes']) ? $file['attributes']->merge(['data-id' => $index]) : null;
@endphp
<div
    {{ $itemAttrs?->merge(['class' => 'x-removeable dropzone-item dropzone-item-file msf-video-item flex flex-col gap-2 rounded-lg border border-base-300 dark:border-base-600 p-3 bg-base-200/50 overflow-hidden']) }}
    @if(is_null($itemAttrs))
    class="x-removeable dropzone-item dropzone-item-file msf-video-item flex flex-col gap-2 rounded-lg border border-base-300 dark:border-base-600 p-3 bg-base-200/50 overflow-hidden"
    @endif
>
    <x-moonshine::form.input type="hidden" :attributes="$hiddenAttributes" :value="$rawValue" />

    <div class="flex items-start gap-3">
        <div class="flex-1 min-w-0">
            <div class="text-sm font-medium truncate text-base-content mb-2 min-w-0 overflow-hidden" title="{{ $filename }}">{{ $displayName }}</div>
            <div class="msf-video-player-wrap">
                <video
                    class="w-full max-w-lg rounded-lg"
                    controls
                    preload="{{ $mediaAttributes['preload'] ?? 'metadata' }}"
                    @if(!empty($mediaAttributes['loop'])) loop @endif
                    @if(!empty($mediaAttributes['muted'])) muted @endif
                    @if($poster) poster="{{ $poster }}" @endif
                    src="{{ $fullPath }}"
                >
                    <source src="{{ $fullPath }}" type="{{ $mimeType }}">
                    Ваш браузер не поддерживает воспроизведение видео.
                </video>
            </div>
        </div>
        @if($removable)
            <button {{ $removableAttributes?->merge(['@click.prevent' => '$event.target.closest(".x-removeable").remove()', 'type' => 'button', 'class' => 'btn btn-sm btn-ghost text-error shrink-0']) }}>
                <x-moonshine::icon icon="x-mark" />
            </button>
        @endif
    </div>
</div>
