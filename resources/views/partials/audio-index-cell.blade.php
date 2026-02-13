@props([
    'url' => '',
    'filename' => '',
    'editUrl' => null,
    'downloadOnIndex' => true,
    'showFileName' => true,
])
<div class="msf-audio-index flex items-center gap-2">
    <button
        type="button"
        class="btn btn-circle btn-primary btn-sm msf-audio-play"
        onclick="dispatchEvent(new CustomEvent('msf-audio-popup', { bubbles: true, detail: { src: {{ json_encode($url) }}, fileName: {{ json_encode($filename) }} } }))"
        title="Прослушать"
    >
        <x-moonshine::icon icon="play" />
    </button>
    @if($showFileName)
    <div class="flex-1 min-w-0">
        <div class="font-medium text-sm truncate" title="{{ $filename }}">{{ $filename }}</div>
    </div>
    @endif
    @if($editUrl)
        <a href="{{ $editUrl }}" class="btn btn-ghost btn-sm btn-square" title="Редактировать">
            <x-moonshine::icon icon="pencil" />
        </a>
    @endif
    @if($downloadOnIndex)
        <a href="{{ $url }}" target="_blank" download="{{ $filename }}" class="btn btn-ghost btn-sm btn-square" title="Скачать">
            <x-moonshine::icon icon="arrow-down-tray" />
        </a>
    @endif
</div>
