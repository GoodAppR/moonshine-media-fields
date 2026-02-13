@props([
    'url' => '',
    'posterUrl' => null,
    'filename' => '',
    'editUrl' => null,
    'showPreviewOnIndex' => true,
    'showFileName' => true,
])
@if($showPreviewOnIndex)
    <div class="msf-video-index flex items-center gap-2">
        @if($posterUrl)
            <div class="zoom-in h-10 w-14 overflow-hidden rounded-md bg-white dark:bg-base-700 cursor-pointer relative shrink-0" onclick="dispatchEvent(new CustomEvent('msf-video-popup', { bubbles: true, detail: { src: {{ json_encode($url) }}, poster: {{ json_encode($posterUrl) }}, fileName: {{ json_encode($filename) }} } }))">
                <img src="{{ $posterUrl }}" alt="{{ $filename }}" class="h-full w-full object-cover">
                <div class="absolute inset-0 flex items-center justify-center bg-black/30">
                    <x-moonshine::icon icon="play" class="size-5 text-white" />
                </div>
            </div>
        @else
            <button type="button" class="btn btn-circle btn-primary btn-sm shrink-0" onclick="dispatchEvent(new CustomEvent('msf-video-popup', { bubbles: true, detail: { src: {{ json_encode($url) }}, fileName: {{ json_encode($filename) }} } }))" title="Смотреть">
                <x-moonshine::icon icon="video-camera" />
            </button>
            @if($showFileName)
            <span class="text-sm truncate max-w-[120px]" title="{{ $filename }}">{{ $filename }}</span>
            @endif
        @endif
        @if($showFileName && $posterUrl)
        <span class="text-sm truncate max-w-[120px] shrink-0" title="{{ $filename }}">{{ $filename }}</span>
        @endif
        @if($editUrl)
            <a href="{{ $editUrl }}" class="btn btn-ghost btn-sm btn-square" title="Редактировать"><x-moonshine::icon icon="pencil" /></a>
        @endif
    </div>
@else
    <span class="text-sm">{{ $filename }}</span>
@endif
