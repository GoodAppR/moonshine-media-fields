@props([
    'items' => [],
    'count' => 0,
])
<div class="form-group msf-video-list-posters-field" {{ $attributes->only('data-field-selector') }}>
    @if($count > 0)
        <p class="text-sm font-medium text-base-content/80 mb-2">Постеры для видео (по порядку)</p>
        <div class="space-y-3">
            @foreach($items as $index => $item)
                <div class="flex items-center gap-3 p-3 rounded-lg border border-base-300 dark:border-base-600 bg-base-200/50 dark:bg-base-700/30 msf-poster-row" x-data="{ removed: false, ...msfPosterPreview() }" x-init="init()">
                    <span class="text-sm text-base-content/70 shrink-0 w-8">#{{ $index + 1 }}</span>
                    <template x-if="previewUrl">
                        <div class="shrink-0">
                            <p class="text-xs text-base-content/60 mb-1">Превью</p>
                            <img :src="previewUrl" alt="Постер {{ $index + 1 }}" class="w-16 h-16 object-cover rounded">
                        </div>
                    </template>
                    @if($item['path'])
                        <template x-if="!previewUrl && !removed">
                            <div class="shrink-0">
                                <img src="{{ $item['url'] }}" alt="Постер {{ $index + 1 }}" class="w-16 h-16 object-cover rounded">
                            </div>
                        </template>
                    @endif
                    <input type="hidden" name="video_list_posters_keep[{{ $index }}]" value="{{ $item['path'] ?? '' }}" x-ref="keepInput" data-poster-keep>
                    <div class="flex-1 min-w-0" x-show="!removed">
                        <x-moonshine::form.input
                            type="file"
                            accept="image/*"
                            name="video_list_posters[{{ $index }}]"
                            class="form-file-upload"
                        />
                    </div>
                    @if($item['path'])
                    <button type="button" class="btn btn-circle btn-sm btn-error shrink-0" title="Удалить постер" aria-label="Удалить" x-show="!removed"
                        @click="removed = true; $refs.keepInput.value = '';">
                        <x-moonshine::icon icon="x-mark" />
                    </button>
                    @endif
                </div>
            @endforeach
        </div>
    @else
        <p class="text-sm text-base-content/50">Сначала загрузите видео в списке выше</p>
    @endif
</div>
