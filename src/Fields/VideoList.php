<?php

declare(strict_types=1);

namespace MoonShine\MediaFields\Fields;

use Closure;
use Illuminate\Support\Collection;
use Illuminate\Http\UploadedFile;
use MoonShine\MediaFields\Traits\WithEditUrl;
use MoonShine\MediaFields\Traits\WithMediaAttributes;
use MoonShine\Support\DTOs\FileItem;
use MoonShine\UI\Fields\File;

class VideoList extends File
{
    use WithEditUrl;
    use WithMediaAttributes;

    protected static bool $modalInjected = false;

    protected string $view = 'moonshine-media-fields::fields.video-list';

    protected bool $showPreviewOnIndex = true;

    protected bool $showPreview = true;

    protected bool $editOnIndex = false;

    protected ?int $maxFiles = null;

    protected ?int $maxFileSizeKb = null;

    protected bool $allowPosterPerVideo = false;

    protected string $modalSize = 'lg';

    protected ?string $videoMaxHeight = null;

    protected ?int $gridColumns = null;

    protected ?VideoListPosters $posterField = null;

    public function __construct(
        Closure|string|null $label = null,
        ?string $column = null,
        ?Closure $formatted = null
    ) {
        parent::__construct($label, $column, $formatted);

        $config = config('media_fields.video', []);
        $this->multiple()
            ->removable()
            ->keepOriginalFileName()
            ->allowedExtensions($config['extensions'] ?? ['mp4', 'mov', 'avi', 'mkv', 'webm'])
            ->dir($config['dir'] ?? 'video')
            ->accept('video/*');

        $this->remainingValuesResolver(function (): Collection {
            $key = $this->getHiddenRemainingValuesKey();
            $values = $this->getCore()->getRequest()->get($key);
            if (\is_array($values)) {
                return new Collection(array_values(array_filter($values, function ($v) {
                    return $v !== null && $v !== '';
                })));
            }
            if (\is_string($values) && $values !== '') {
                return new Collection([$values]);
            }
            return new Collection();
        });
    }

    public function maxFiles(?int $count): static
    {
        $this->maxFiles = $count;
        return $this;
    }

    public function maxFileSizeKb(?int $kb): static
    {
        $this->maxFileSizeKb = $kb;
        return $this;
    }

    public function allowPosterPerVideo(bool $value = true): static
    {
        $this->allowPosterPerVideo = $value;
        return $this;
    }

    /** Poster per video as embedded field. */
    public function posterField(VideoListPosters $field): static
    {
        $this->posterField = $field;
        $this->allowPosterPerVideo(true);
        $this->bootPosterApply();
        return $this;
    }

    protected function bootPosterApply(): void
    {
        if ($this->posterField === null) {
            return;
        }

        $this->onAfterApply(function (mixed $data) {
            $prefix = $this->getRequestKeyPrefix();
            $column = $this->posterField->getColumn();
            $posterKey = $prefix ? $prefix . '.' . $column : $column;
            $keep = request()->input('video_list_posters_keep') ?? [];
            $files = request()->file($posterKey) ?? request()->file('video_list_posters');
            if (! \is_array($files)) {
                $files = [];
            }

            $result = [];
            $maxIndex = max(
                \is_array($keep) ? (count($keep) - 1) : -1,
                \is_array($files) ? (count($files) - 1) : -1
            );

            for ($i = 0; $i <= $maxIndex; $i++) {
                $file = $files[$i] ?? null;
                $kept = \is_array($keep) ? ($keep[$i] ?? null) : null;
                $kept = (\is_string($kept) && $kept !== '') ? $kept : null;

                if ($file instanceof UploadedFile && $file->isValid()) {
                    $this->posterField->resolveStorage();
                    $path = $file->store($this->posterField->getDir(), $this->posterField->getDisk());
                    $result[$i] = $path ?: $kept;
                } elseif ($kept) {
                    $result[$i] = $kept;
                } else {
                    $result[$i] = null;
                }
            }

            ksort($result);
            if ($data) {
                data_set($data, $this->posterField->getColumn(), array_values($result));
            }
            return $data;
        });
    }

    public function removeExcludedFiles(null|array|string|Collection $newValue = null): void
    {
        if ($newValue instanceof Collection) {
            $newValue = $newValue->toArray();
        }
        parent::removeExcludedFiles($newValue);
    }

    public function showPreviewOnIndex(bool $value = true): static
    {
        $this->showPreviewOnIndex = $value;
        return $this;
    }

    public function showPreview(bool $value = true): static
    {
        $this->showPreview = $value;
        return $this;
    }

    public function editOnIndex(bool $value = true): static
    {
        $this->editOnIndex = $value;
        return $this;
    }

    public function modalSize(string $size): static
    {
        $this->modalSize = in_array($size, ['sm', 'md', 'lg', 'xl', '2xl']) ? $size : 'lg';
        return $this;
    }

    public function videoMaxHeight(?string $height): static
    {
        $this->videoMaxHeight = $height;
        return $this;
    }

    public function gridColumns(?int $cols): static
    {
        $this->gridColumns = $cols !== null ? max(2, min(4, $cols)) : null;
        return $this;
    }

    protected function getFiles(): Collection
    {
        $parentFiles = parent::getFiles();
        if ($parentFiles->isNotEmpty()) {
            return $parentFiles;
        }

        $rawPaths = $this->extractVideoValuesFromData();
        if (empty($rawPaths)) {
            return $parentFiles;
        }

        $collection = new Collection();
        foreach ($rawPaths as $i => $path) {
            if ($path && \is_string($path)) {
                try {
                    $fullPath = $this->getPathWithDir($path);
                    $collection->put($i, new FileItem(
                        fullPath: $fullPath,
                        rawValue: $path,
                        name: \call_user_func($this->resolveNames(), $fullPath, $i, $this),
                        attributes: \call_user_func($this->resolveItemAttributes(), $fullPath, $i, $this),
                        extra: \call_user_func($this->resolveExtraAttributes(), $fullPath, $i, $this),
                    ));
                } catch (\Throwable) {
                    continue;
                }
            }
        }

        return $collection;
    }

    /**
     * Extract video paths from model/data for edit mode when normal fill didn't run.
     */
    private function extractVideoValuesFromData(): array
    {
        $value = $this->toValue(withDefault: false);
        $values = \is_array($value) ? array_values(array_filter((array) $value)) : ($value ? [$value] : []);
        if (! empty($values)) {
            return $values;
        }

        $data = $this->getData();
        if ($data === null) {
            return [];
        }

        $model = $data instanceof \Illuminate\Database\Eloquent\Model
            ? $data
            : (method_exists($data, 'getOriginal') ? $data->getOriginal() : null);
        if (! $model instanceof \Illuminate\Database\Eloquent\Model) {
            return [];
        }

        $column = $this->getColumn();
        $val = $model->getAttribute($column);
        if (\is_array($val)) {
            return array_values(array_filter($val));
        }
        if (\is_string($val)) {
            $decoded = json_decode($val, true);
            return \is_array($decoded) ? array_values(array_filter($decoded)) : ($val ? [$val] : []);
        }

        $raw = $model->getRawOriginal($column);
        if (\is_array($raw)) {
            return array_values(array_filter($raw));
        }
        if (\is_string($raw)) {
            $decoded = json_decode($raw, true);
            return \is_array($decoded) ? array_values(array_filter($decoded)) : ($raw ? [$raw] : []);
        }

        return [];
    }

    /**
     * Safe get of video_list_posters - avoids Model::getAttribute/hasAttribute.
     */
    private function getPosterPathsSafe(): array
    {
        $data = $this->getData();
        if ($data === null) {
            return [];
        }
        $model = $data instanceof \Illuminate\Database\Eloquent\Model ? $data : (method_exists($data, 'getOriginal') ? $data->getOriginal() : null);
        if (! $model instanceof \Illuminate\Database\Eloquent\Model) {
            return [];
        }
        $column = $this->posterField?->getColumn() ?? 'video_list_posters';
        $attrs = $model->getAttributes();
        $v = $attrs[$column] ?? null;
        if (\is_array($v)) {
            return array_values(array_filter($v));
        }
        if (\is_string($v)) {
            $decoded = json_decode($v, true);
            return \is_array($decoded) ? array_values(array_filter($decoded)) : [];
        }
        return [];
    }

    protected function viewData(): array
    {
        $parentData = parent::viewData();
        $files = $parentData['files'] ?? [];

        $posters = [];
        if ($this->allowPosterPerVideo) {
            $posterPaths = $this->getPosterPathsSafe();
            if (\is_array($posterPaths)) {
                foreach ($posterPaths as $i => $path) {
                    if ($path && \is_string($path)) {
                        $dir = $this->posterField?->getDir() ?? 'media/posters';
                        $fullPath = (\str_contains($path, '/') ? '' : rtrim($dir, '/') . '/') . \ltrim($path, '/');
                        $posters[$i] = [
                            'path' => $path,
                            'url' => $this->getStorageUrl($fullPath),
                        ];
                    }
                }
            }
        }

        $posterFieldHtml = '';
        if ($this->posterField !== null) {
            try {
                $posterField = clone $this->posterField;
                $data = $this->getData();
                $posterField->setData($data);
                if ($data !== null) {
                    $posterField->fillData($data);
                }
                if ($this->getRequestKeyPrefix()) {
                    $posterField->setRequestKeyPrefix($this->getRequestKeyPrefix());
                }
                $posterFieldHtml = $posterField->render();
            } catch (\Throwable $e) {
                $posterFieldHtml = '';
            }
        }

        return array_merge($parentData, [
            'files' => $files,
            'mediaAttributes' => $this->getMediaAttributes(),
            'maxFiles' => $this->maxFiles,
            'maxFileSizeKb' => $this->maxFileSizeKb,
            'allowPosterPerVideo' => $this->allowPosterPerVideo,
            'showPreview' => $this->showPreview,
            'gridColumns' => $this->gridColumns,
            'videoMaxHeight' => $this->videoMaxHeight,
            'posters' => $posters,
            'posterFieldHtml' => $posterFieldHtml,
        ]);
    }

    protected function resolvePreview(): \Illuminate\Contracts\Support\Renderable|string
    {
        $value = $this->toValue(withDefault: false);
        $values = is_array($value) ? array_values(array_filter($value)) : ($value ? [$value] : []);

        if (empty($values)) {
            return '<span class="text-base-content/50">—</span>';
        }

        $count = count($values);
        $posterPaths = $this->getPosterPathsSafe();

        $items = array_map(function ($v, $i) use ($posterPaths) {
            $posterUrl = null;
            if (isset($posterPaths[$i]) && \is_string($posterPaths[$i])) {
                $path = $posterPaths[$i];
                $fullPath = (\str_contains($path, '/') ? '' : 'media/posters/') . \ltrim($path, '/');
                $posterUrl = $this->getStorageUrl($fullPath);
            }
            return [
                'src' => $this->getPathWithDir($v),
                'fileName' => basename($v),
                'poster' => $posterUrl,
            ];
        }, $values, array_keys($values));

        $modalHtml = '';
        if (!self::$modalInjected && $this->showPreviewOnIndex) {
            $modalHtml = view('moonshine-media-fields::partials.video-list-modal', [
                'modalSizeClass' => $this->getModalSizeClass(),
                'videoMaxHeight' => $this->videoMaxHeight,
                'gridColumns' => $this->gridColumns,
            ])->render();
            self::$modalInjected = true;
        }

        $editUrl = $this->editOnIndex ? $this->resolveEditUrl() : null;

        $hasPosters = $this->posterField !== null && count(array_filter($items, fn($i) => !empty($i['poster']))) > 0;

        return $modalHtml . view('moonshine-media-fields::partials.video-list-index-cell', [
            'items' => $items,
            'count' => $count,
            'editUrl' => $editUrl,
            'hasPosters' => $hasPosters,
        ])->render();
    }
}
