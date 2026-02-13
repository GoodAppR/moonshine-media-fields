@props([
    'modalSizeClass' => 'msf-modal-dialog-md',
    'editOnIndex' => false,
    'downloadPreviewModal' => false,
    'showFileName' => true,
    'mediaAttributes' => [],
])
<div x-data="msfAudioPopup()" @msf-audio-popup.window="show($event.detail)" x-cloak>
    <template x-teleport="body">
        <div class="msf-audio-modal-wrapper" style="display: none" :style="open && { display: 'block' }">
            <div
                x-show="open"
                x-transition:enter="transition ease-out duration-250"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="modal"
                aria-modal="true"
                role="dialog"
                @click.self="close"
            >
                <div class="modal-dialog {{ $modalSizeClass ?? 'msf-modal-dialog-md' }}">
                    <div class="modal-content">
                        <div class="modal-header">
                            @if($showFileName)
                            <h5 class="modal-title" x-text="fileName || 'Аудио'"></h5>
                            @else
                            <h5 class="modal-title">Аудио</h5>
                            @endif
                            <button type="button" class="modal-close btn-fit" @click.stop="close" aria-label="Close">
                                <x-moonshine::icon icon="x-mark" />
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="msf-audio-player">
                                <audio x-ref="audioEl" preload="{{ $mediaAttributes['preload'] ?? 'metadata' }}"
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
                            @if($downloadPreviewModal)
                            <div class="msf-audio-modal-actions flex flex-wrap gap-2">
                                <a x-bind:href="src" target="_blank" x-bind:download="fileName"
                                    class="btn btn-primary btn-sm">
                                    <x-moonshine::icon icon="arrow-down-tray" />
                                    <span class="ml-1">Скачать</span>
                                </a>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            <div x-show="open" x-transition.opacity class="modal-backdrop"></div>
        </div>
    </template>
</div>
