@props([
    'modalSizeClass' => 'msf-modal-dialog-lg',
    'videoMaxHeight' => null,
    'gridColumns' => null,
])
@php
    $maxHeightStyle = $videoMaxHeight ? "max-height: {$videoMaxHeight};" : '';
    $useGrid = $gridColumns !== null && $gridColumns >= 2 && $gridColumns <= 4;
    $gridClass = $useGrid ? "msf-video-list-grid cols-{$gridColumns}" : 'msf-video-list-carousel';
@endphp
<div x-data="msfVideoListPopup()" @msf-video-list-popup.window="show($event.detail)" x-cloak>
    <template x-teleport="body">
        <div class="msf-video-list-modal-wrapper" x-ref="videoListWrapper" style="display: none" :style="open && { display: 'block' }">
            <div x-show="open" x-transition class="modal" aria-modal="true" role="dialog" @click.self="close">
                <div class="modal-dialog {{ $modalSizeClass ?? 'msf-modal-dialog-lg' }}">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" x-text="'Видео (' + (items?.length || 0) + ')'"></h5>
                            <button type="button" class="modal-close btn-fit" @click.stop="close"><x-moonshine::icon icon="x-mark" /></button>
                        </div>
                        <div class="modal-body max-h-[70vh] overflow-y-auto">
                            <div class="{{ $gridClass }}" x-ref="carousel">
                                <template x-for="(item, i) in items" :key="i">
                                    <div class="msf-video-list-item shrink-0 flex flex-col gap-1">
                                        <div class="text-sm font-medium truncate text-base-content" x-text="item.fileName"></div>
                                        <div class="msf-video-player-wrap">
                                            <video class="w-full rounded-lg" controls preload="metadata" :src="item.src" :poster="item.poster || ''" @if($maxHeightStyle) style="{{ $maxHeightStyle }}" @endif></video>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div x-show="open" x-transition.opacity class="modal-backdrop"></div>
        </div>
    </template>
</div>
