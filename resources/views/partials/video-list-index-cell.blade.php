@props(['items' => [], 'count' => 0, 'editUrl' => null, 'hasPosters' => false])
@php
    $itemsJson = json_encode($items);
    $posterItems = array_filter($items, fn($i) => !empty($i['poster']));
@endphp
<div class="msf-video-list-index flex items-center gap-2">
    @if($hasPosters && count($posterItems) > 0)
        <div class="flex gap-1 flex-wrap items-center">
            @foreach($items as $index => $item)
                @if(!empty($item['poster']))
                    <div class="zoom-in bg-base cursor-pointer relative shrink-0 overflow-hidden rounded-md h-10 w-14"
                        onclick="dispatchEvent(new CustomEvent('msf-video-list-popup', { bubbles: true, detail: { items: {{ $itemsJson }} } }))"
                        title="Смотреть ({{ $count }})">
                        <img class="h-full w-full object-cover" src="{{ $item['poster'] }}" alt="Видео {{ $index + 1 }}">
                        <div class="absolute bottom-0 right-0 bg-primary text-primary-content text-[10px] font-medium px-0.5 rounded-tl min-w-[18px] text-center">
                            {{ $index + 1 }}
                        </div>
                    </div>
                @endif
            @endforeach
            <span class="text-xs text-base-content/60 shrink-0">({{ $count }})</span>
        </div>
    @else
        <button type="button" class="btn btn-primary btn-sm gap-1 rounded-full"
            onclick="dispatchEvent(new CustomEvent('msf-video-list-popup', { bubbles: true, detail: { items: {{ $itemsJson }} } }))"
            title="Смотреть ({{ $count }})">
            <x-moonshine::icon icon="video-camera" class="size-4" />
            <span class="text-xs">{{ $count }}</span>
        </button>
    @endif
    @if($editUrl)
        <a href="{{ $editUrl }}" class="btn btn-ghost btn-sm btn-square" title="Редактировать"><x-moonshine::icon icon="pencil" /></a>
    @endif
</div>
