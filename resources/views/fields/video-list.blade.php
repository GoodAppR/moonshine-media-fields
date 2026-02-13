@props([
    'files' => [],
    'isRemovable' => false,
    'removableAttributes' => null,
    'hiddenAttributes' => null,
    'dropzoneAttributes' => null,
    'mediaAttributes' => [],
    'maxFiles' => null,
    'maxFileSizeKb' => null,
    'allowPosterPerVideo' => false,
    'showPreview' => true,
    'gridColumns' => null,
    'videoMaxHeight' => null,
    'posters' => [],
    'posterFieldHtml' => '',
])
@php
    $useGrid = $gridColumns !== null && $gridColumns >= 2 && $gridColumns <= 4;
    $previewGridClass = $useGrid ? "msf-video-list-grid cols-{$gridColumns}" : 'msf-video-list-carousel';
    $maxHeightStyle = $videoMaxHeight ? "max-height: {$videoMaxHeight};" : '';
@endphp
<div class="form-group form-group-dropzone msf-video-list-field" {{ $attributes->only('data-field-selector') }}
    x-data="msfVideoListForm()" x-init="init()">
    <x-moonshine::form.input type="file" {{ $attributes->merge(['class' => 'form-file-upload msf-video-list-input'])->except(['id', 'data-field-selector']) }} />
    @if($maxFiles || $maxFileSizeKb)
        <p class="mt-1 text-xs text-base-content/60">@if($maxFiles)Макс. {{ $maxFiles }} файл(ов). @endif @if($maxFileSizeKb)Макс. {{ round($maxFileSizeKb/1024, 1) }} МБ@endif</p>
    @endif
    @if($files !== [])
        <div class="dropzone mt-2" data-remove-on-form-reset="1">
            <div class="{{ $previewGridClass }}" style="{{ $useGrid ? '' : 'scroll-behavior: smooth;' }}">
                @foreach($files as $index => $file)
                    @php
                        $itemHiddenAttrs = $hiddenAttributes;
                        if ($hiddenAttributes) {
                            $baseName = $hiddenAttributes->get('name', '');
                            $indexedName = preg_replace('/\[\]$/', '[' . $index . ']', $baseName) ?: $baseName;
                            $itemHiddenAttrs = $hiddenAttributes->merge([
                                'name' => $indexedName,
                                'data-name' => $indexedName,
                            ]);
                        }
                    @endphp
                    @php
                        $fileName = $file['name'] ?? basename($file['raw_value'] ?? $file['full_path'] ?? $file ?? '');
                        $itemMimeType = app(\MoonShine\MediaFields\Services\MediaFieldService::class)->getVideoMimeType(is_string($fileName) ? $fileName : '');
                    @endphp
                    @include('moonshine-media-fields::partials.video-list-file-item', [
                        'file' => $file,
                        'index' => $index,
                        'removable' => true,
                        'removableAttributes' => $removableAttributes,
                        'hiddenAttributes' => $itemHiddenAttrs,
                        'mediaAttributes' => $mediaAttributes ?? [],
                        'gridMode' => $useGrid,
                        'poster' => $posters[$index] ?? null,
                        'allowPosterPerVideo' => $allowPosterPerVideo,
                        'mimeType' => $itemMimeType,
                    ])
                @endforeach
            </div>
        </div>
    @endif

    @if($showPreview)
    <template x-if="previewItems.length">
        <div class="mt-2 space-y-3">
            <p class="text-sm font-medium text-base-content/80">Просмотреть выбранные видео</p>
            <div class="{{ $previewGridClass }}" x-ref="previewContainer" data-files-count="{{ count($files ?? []) }}">
                <template x-for="(item, i) in previewItems" :key="i">
                    <div class="msf-video-list-preview-item relative rounded-lg border border-base-300 dark:border-base-600 bg-base-200/50 dark:bg-base-700/30 overflow-hidden group">
                        <div class="msf-video-player-wrap">
                            <video class="w-full rounded-lg" controls preload="metadata"
                                :src="item.url"
                                @if($maxHeightStyle) style="{{ $maxHeightStyle }}" @endif
                            ></video>
                        </div>
                        @if($allowPosterPerVideo)
                        <div class="p-2 border-t border-base-300 dark:border-base-600" x-data="msfPosterPreview()" x-init="init()">
                            <template x-if="previewUrl">
                                <div class="mb-1">
                                    <p class="text-xs text-base-content/60 mb-1">Превью постера</p>
                                    <img :src="previewUrl" alt="Превью постера" class="w-16 h-16 object-cover rounded">
                                </div>
                            </template>
                            <label class="text-xs text-base-content/60 block mb-1">Постер</label>
                            <input type="file" accept="image/*" class="form-file-upload form-control"
                                :name="'video_list_posters[' + ({{ count($files ?? []) }} + i) + ']'">
                        </div>
                        @endif
                        <div class="flex items-center justify-between gap-2 p-2">
                            <span class="text-sm truncate flex-1 min-w-0" x-text="item.name"></span>
                            <button type="button" class="btn btn-sm btn-ghost text-error shrink-0"
                                title="Удалить из списка" aria-label="Удалить"
                                x-on:click.prevent="removePreviewItem(i)">
                                <x-moonshine::icon icon="x-mark" class="size-5" />
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </template>
    @endif

    @if($posterFieldHtml)
    <div class="mt-3">
        {!! $posterFieldHtml !!}
    </div>
    @endif
</div>
