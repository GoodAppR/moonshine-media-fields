@props([
    'modalSizeClass' => 'msf-modal-dialog-md',
    'showFileName' => true,
    'videoMaxHeight' => null,
    'mediaAttributes' => [],
])
@php
    $maxHeightStyle = $videoMaxHeight ? "max-height: {$videoMaxHeight};" : '';
@endphp
<div x-data="msfVideoPopup()" @msf-video-popup.window="show($event.detail)" x-cloak>
    <template x-teleport="body">
        <div class="msf-video-modal-wrapper" style="display: none" :style="open && { display: 'block' }">
            <div x-show="open" x-transition class="modal" aria-modal="true" role="dialog" @click.self="close">
                <div class="modal-dialog {{ $modalSizeClass ?? 'msf-modal-dialog-md' }}">
                    <div class="modal-content">
                        <div class="modal-header">
                            @if($showFileName)
                            <h5 class="modal-title" x-text="fileName || 'Видео'"></h5>
                            @else
                            <h5 class="modal-title">Видео</h5>
                            @endif
                            <button type="button" class="modal-close btn-fit" @click.stop="close"><x-moonshine::icon icon="x-mark" /></button>
                        </div>
                        <div class="modal-body">
                            <div class="msf-video-player-wrap">
                                <video x-ref="videoEl" class="w-full" controls preload="metadata" playsinline
                                    @if($maxHeightStyle) style="{{ $maxHeightStyle }}" @endif
                                    :poster="poster"></video>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div x-show="open" x-transition.opacity class="modal-backdrop"></div>
        </div>
    </template>
</div>
