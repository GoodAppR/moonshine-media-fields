@props([
    'value' => '',
    'files' => [],
    'isRemovable' => false,
    'canDownload' => false,
    'removableAttributes' => null,
    'hiddenAttributes' => null,
    'dropzoneAttributes' => null,
    'mediaAttributes' => [],
    'poster' => null,
    'showPreview' => true,
    'posterFieldHtml' => '',
    'posterFieldShowPreview' => true,
])
<div class="form-group form-group-dropzone msf-video-field" {{ $attributes->only('data-field-selector') }}
    x-data="msfVideoForm()" x-init="init()">
    <x-moonshine::form.input
        type="file"
        {{ $attributes->merge(['class' => 'form-file-upload msf-video-input'])->except(['id', 'data-field-selector'])}}
    />

    @if($files !== [])
        <div class="dropzone mt-2" data-remove-on-form-reset="1">
            <div {{ $dropzoneAttributes?->merge(['class' => 'dropzone-items space-y-3']) ?? "class=dropzone-items space-y-3" }}>
                @foreach($files as $index => $file)
                    @php
                        $fileName = $file['name'] ?? basename($file['raw_value'] ?? $file['full_path'] ?? $file ?? '');
                        $mimeType = app(\MoonShine\MediaFields\Services\MediaFieldService::class)->getVideoMimeType(is_string($fileName) ? $fileName : '');
                    @endphp
                    @include('moonshine-media-fields::partials.video-file-item', [
                        'file' => $file,
                        'index' => $index,
                        'removable' => $isRemovable,
                        'removableAttributes' => $removableAttributes,
                        'hiddenAttributes' => $hiddenAttributes,
                        'mediaAttributes' => $mediaAttributes ?? [],
                        'poster' => $poster,
                        'mimeType' => $mimeType,
                    ])
                @endforeach
            </div>
        </div>
    @endif

    @if($showPreview)
    <template x-if="previewItem">
        <div class="mt-2 msf-video-item flex flex-col gap-3 w-full p-3 rounded-lg border border-base-300 dark:border-base-600 bg-base-200/50 dark:bg-base-700/30">
            <div class="flex items-center justify-between gap-3">
                <div class="text-sm font-medium truncate text-base-content" x-text="previewItem?.name"></div>
                <button type="button" class="btn btn-sm btn-ghost text-error shrink-0"
                    title="Удалить" aria-label="Удалить"
                    x-on:click.prevent="clearPreview()">
                    <x-moonshine::icon icon="x-mark" class="size-5" />
                </button>
            </div>
            <div class="msf-video-player-wrap w-full rounded-lg overflow-hidden">
                <video x-ref="previewVideo" class="w-full rounded-lg" controls
                    :src="previewItem?.url"
                    preload="{{ $mediaAttributes['preload'] ?? 'metadata' }}"
                    @if(!empty($mediaAttributes['loop'])) loop @endif
                    @if(!empty($mediaAttributes['muted'])) muted @endif
                    @if($poster) poster="{{ $poster }}" @endif
                ></video>
            </div>
            <p class="text-xs text-base-content/60">Просмотреть загружаемое видео</p>
        </div>
    </template>
    @endif

    @if($posterFieldHtml)
    <div class="mt-3" @if($posterFieldShowPreview) x-data="msfPosterPreview()" x-init="init()" @endif>
        @if($posterFieldShowPreview)
        <template x-if="previewUrl">
            <div class="mb-2 p-2 rounded-lg border border-base-300 dark:border-base-600 bg-base-200/50 dark:bg-base-700/30">
                <p class="text-xs text-base-content/60 mb-1">Превью постера</p>
                <img :src="previewUrl" alt="Превью постера" class="max-w-xs max-h-32 object-contain rounded">
            </div>
        </template>
        @endif
        {!! $posterFieldHtml !!}
    </div>
    @endif
</div>
