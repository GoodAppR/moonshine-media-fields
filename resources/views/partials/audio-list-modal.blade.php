@props([
    'modalSizeClass' => 'msf-modal-dialog-md',
    'editOnIndex' => false,
    'downloadOnIndex' => true,
    'mediaAttributes' => [],
])
<div x-data="msfAudioListPopup()" @msf-audio-list-popup.window="show($event.detail)" x-cloak>
    <template x-teleport="body">
        <div class="msf-audio-list-modal-wrapper" x-ref="audioListWrapper" style="display: none" :style="open && { display: 'block' }">
            <div
                x-show="open"
                x-transition
                class="modal"
                aria-modal="true"
                role="dialog"
                @click.self="close"
            >
                <div class="modal-dialog {{ $modalSizeClass ?? 'msf-modal-dialog-md' }}">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" x-text="'Аудио записи (' + (items?.length || 0) + ')'"></h5>
                            <button type="button" class="modal-close btn-fit" @click.stop="close" aria-label="Close">
                                <x-moonshine::icon icon="x-mark" />
                            </button>
                        </div>
                        <div class="modal-body max-h-[70vh] overflow-y-auto space-y-4">
                            <template x-for="(item, i) in items" :key="i">
                                <div class="p-3 rounded-lg border border-base-300 dark:border-base-600 bg-base-200/50 dark:bg-base-700/30">
                                    <div class="text-sm font-medium truncate mb-2 text-base-content" x-text="item.fileName"></div>
                                    <div class="msf-audio-player" x-data="msfAudioListItem()" x-init="init()">
                                        <audio x-ref="audioEl" :src="item.src" preload="{{ $mediaAttributes['preload'] ?? 'metadata' }}"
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
                                    @if($downloadOnIndex)
                                    <div class="msf-audio-modal-actions mt-2 pt-2 border-t border-base-300 dark:border-base-600">
                                        <a :href="item.src" target="_blank" :download="item.fileName"
                                            class="btn btn-ghost btn-sm">
                                            <x-moonshine::icon icon="arrow-down-tray" class="size-4" />
                                            <span class="ml-1">Скачать</span>
                                        </a>
                                    </div>
                                    @endif
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
            <div x-show="open" x-transition.opacity class="modal-backdrop"></div>
        </div>
    </template>
</div>
