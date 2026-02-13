@props([
    'items' => [],
    'count' => 0,
    'editUrl' => null,
    'showPreviewOnIndex' => true,
])
@php
    $itemsJson = json_encode($items);
@endphp
<div class="msf-audio-list-index flex items-center gap-2">
    @if($showPreviewOnIndex)
        <button
            type="button"
            class="btn btn-primary btn-sm gap-1 rounded-full msf-audio-list-play"
            onclick="dispatchEvent(new CustomEvent('msf-audio-list-popup', { bubbles: true, detail: { items: {{ $itemsJson }}, count: {{ $count }} } }))"
            title="Прослушать ({{ $count }})"
        >
            <x-moonshine::icon icon="play" class="size-4" />
            <span class="text-xs">{{ $count }}</span>
        </button>
    @else
        <span class="text-sm">{{ $count }} аудио</span>
    @endif
    <div class="flex-1 min-w-0"></div>
    @if($editUrl)
        <a href="{{ $editUrl }}" class="btn btn-ghost btn-sm btn-square" title="Редактировать">
            <x-moonshine::icon icon="pencil" />
        </a>
    @endif
</div>
