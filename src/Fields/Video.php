<?php

declare(strict_types=1);

namespace MoonShine\MediaFields\Fields;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use MoonShine\MediaFields\Traits\WithEditUrl;
use MoonShine\MediaFields\Traits\WithMediaAttributes;
use MoonShine\Support\DTOs\FileItem;
use MoonShine\UI\Fields\File;
use MoonShine\UI\Fields\Image;

class Video extends File
{
    use WithEditUrl;
    use WithMediaAttributes;

    protected static bool $modalInjected = false;

    protected string $view = 'moonshine-media-fields::fields.video';

    protected bool $showPreviewOnIndex = true;

    protected bool $showPreview = true;

    protected bool $editOnIndex = false;

    protected ?string $poster = null;

    protected ?Image $posterField = null;

    protected ?string $posterColumn = null;

    protected ?string $posterDir = null;

    protected bool $showFileName = true;

    protected bool $posterFieldShowPreview = true;

    protected string $modalSize = 'md';

    protected ?string $videoMaxHeight = null;

    public function __construct(
        Closure|string|null $label = null,
        ?string $column = null,
        ?Closure $formatted = null
    ) {
        parent::__construct($label, $column, $formatted);

        $config = config('media_fields.video', []);
        $this->removable()
            ->keepOriginalFileName()
            ->allowedExtensions($config['extensions'] ?? ['mp4', 'mov', 'avi', 'mkv', 'webm'])
            ->dir($config['dir'] ?? 'video')
            ->accept('video/*');
    }

    /** Static poster URL. */
    public function poster(?string $url): static
    {
        $this->poster = $url;
        return $this;
    }

    /** Poster as embedded Image field. */
    public function posterField(Image $field): static
    {
        $this->posterField = $field;
        $this->bootPosterApply();
        return $this;
    }

    /** Show preview when uploading poster. */
    public function posterFieldShowPreview(bool $value = true): static
    {
        $this->posterFieldShowPreview = $value;
        return $this;
    }

    /** Poster column for index preview. */
    public function posterColumn(?string $column): static
    {
        $this->posterColumn = $column;
        return $this;
    }

    /** Poster storage directory when using posterColumn. */
    public function posterDir(?string $dir): static
    {
        $this->posterDir = $dir;
        return $this;
    }

    protected function bootPosterApply(): void
    {
        if ($this->posterField === null) {
            return;
        }

        $this->onAfterApply(function (mixed $data) {
            $posterField = $this->posterField;
            $column = $posterField->getColumn();
            $prefix = $this->getRequestKeyPrefix();
            $key = $prefix ? $prefix . '.' . $column : $column;
            $file = request()->file($key) ?? data_get(request()->allFiles(), $key);

            if ($file instanceof UploadedFile && $file->isValid()) {
                $storage = $posterField->getCore()->getStorage(disk: $posterField->getDisk());
                if (! $storage->exists($posterField->getDir())) {
                    $storage->makeDirectory($posterField->getDir());
                }
                $path = $file->store($posterField->getDir(), $posterField->getDisk());
                if ($path && $data) {
                    data_set($data, $column, $path);
                }
            } else {
                $keepKey = $posterField->getHiddenRemainingValuesKey();
                $kept = request()->get($keepKey);
                if (($kept === null || $kept === '') && $data !== null) {
                    data_set($data, $column, null);
                }
            }
            return $data;
        });
    }

    public function getPoster(): ?string
    {
        return $this->poster;
    }

    public function getPosterField(): ?Image
    {
        return $this->posterField;
    }

    public function showFileName(bool $value = true): static
    {
        $this->showFileName = $value;
        return $this;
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
        $this->modalSize = \in_array($size, ['sm', 'md', 'lg', 'xl', '2xl'], true) ? $size : 'md';
        return $this;
    }

    public function getModalSize(): string
    {
        return $this->modalSize;
    }

    public function videoMaxHeight(?string $height): static
    {
        $this->videoMaxHeight = $height;
        return $this;
    }

    protected function getFiles(): Collection
    {
        $parentFiles = parent::getFiles();
        if ($parentFiles->isNotEmpty()) {
            return $parentFiles;
        }

        $raw = $this->extractVideoValueFromData();
        if (empty($raw) || ! \is_string($raw)) {
            return $parentFiles;
        }

        try {
            $fullPath = $this->getPathWithDir($raw);
            return (new Collection())->put(0, new FileItem(
                fullPath: $fullPath,
                rawValue: $raw,
                name: \call_user_func($this->resolveNames(), $fullPath, 0, $this),
                attributes: \call_user_func($this->resolveItemAttributes(), $fullPath, 0, $this),
                extra: \call_user_func($this->resolveExtraAttributes(), $fullPath, 0, $this),
            ));
        } catch (\Throwable) {
            return $parentFiles;
        }
    }

    private function extractVideoValueFromData(): ?string
    {
        $value = $this->toValue(withDefault: false);
        if ($value && \is_string($value)) {
            return $value;
        }
        if (\is_array($value) && ! empty($value)) {
            $first = reset($value);

            return \is_string($first) ? $first : null;
        }

        $data = $this->getData();
        if ($data === null) {
            return null;
        }
        $model = $data instanceof \Illuminate\Database\Eloquent\Model
            ? $data
            : (method_exists($data, 'getOriginal') ? $data->getOriginal() : null);
        if (! $model instanceof \Illuminate\Database\Eloquent\Model) {
            return null;
        }

        $val = $model->getAttribute($this->getColumn());
        if ($val && \is_string($val)) {
            return $val;
        }

        $raw = $model->getRawOriginal($this->getColumn());
        return \is_string($raw) ? $raw : null;
    }

    private function getPosterPathSafeForPreview(mixed $item): ?string
    {
        $model = $item instanceof \Illuminate\Database\Eloquent\Model
            ? $item
            : (method_exists($item, 'getOriginal') ? $item->getOriginal() : null);
        if (! $model instanceof \Illuminate\Database\Eloquent\Model) {
            return null;
        }
        $col = $this->posterField !== null
            ? $this->posterField->getColumn()
            : $this->posterColumn;
        if (! \is_string($col) || $col === '') {
            return null;
        }
        $attrs = $model->getAttributes();
        $v = $attrs[$col] ?? null;

        return \is_string($v) ? $v : null;
    }

    private function getPosterUrlForPreview(mixed $item): ?string
    {
        $posterPath = $this->getPosterPathSafeForPreview($item);
        if (empty($posterPath)) {
            return null;
        }

        $buildFullPath = function (string $dir, string $path): string {
            $dir = rtrim($dir, '/');
            $path = \ltrim($path, '/');
            if ($dir === '' || \str_starts_with($path, $dir . '/')) {
                return $path ?: $dir;
            }
            return $dir . '/' . $path;
        };

        if ($this->posterField !== null) {
            $dir = $this->posterField->getDir();
            $fullPath = $buildFullPath($dir, $posterPath);
            return $this->posterField->getStorageUrl($fullPath);
        }

        if ($this->posterColumn !== null) {
            $dir = $this->posterDir ?? 'media/posters';
            $fullPath = $buildFullPath($dir, $posterPath);
            return $this->getStorageUrl($fullPath);
        }

        return null;
    }

    private function getPosterPathSafe(): ?string
    {
        $data = $this->getData();
        if ($data === null || $this->posterField === null) {
            return null;
        }
        $col = $this->posterField->getColumn();
        if (!\is_string($col) || $col === '') {
            return null;
        }
        $model = $data instanceof \Illuminate\Database\Eloquent\Model ? $data : (method_exists($data, 'getOriginal') ? $data->getOriginal() : null);
        if (!$model instanceof \Illuminate\Database\Eloquent\Model) {
            return null;
        }
        $attrs = $model->getAttributes();
        $v = $attrs[$col] ?? null;
        return \is_string($v) ? $v : null;
    }

    protected function viewData(): array
    {
        $parentData = parent::viewData();
        $files = $parentData['files'] ?? [];

        $poster = $this->poster;
        if ($poster === null && $this->posterField !== null) {
            $posterPath = $this->getPosterPathSafe();
            if ($posterPath && \is_string($posterPath)) {
                $dir = $this->posterField->getDir();
                $fullPath = $dir ? rtrim($dir, '/') . '/' . \ltrim($posterPath, '/') : $posterPath;
                $poster = $this->posterField->getStorageUrl($fullPath);
            }
        } elseif ($poster !== null && \strlen($poster) > 0 && $poster[0] === '/') {
            $poster = asset($poster);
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
            'poster' => $poster,
            'showPreview' => $this->showPreview,
            'posterFieldHtml' => $posterFieldHtml,
            'posterFieldShowPreview' => $this->posterFieldShowPreview,
        ]);
    }

    protected function resolvePreview(): \Illuminate\Contracts\Support\Renderable|string
    {
        $value = $this->toValue(withDefault: false);
        if (empty($value)) {
            return '<span class="text-base-content/50">—</span>';
        }

        $url = $this->getPathWithDir($value);
        $posterUrl = $this->poster ? ($this->poster[0] === '/' ? asset($this->poster) : $this->poster) : null;

        $modalHtml = '';
        if (!self::$modalInjected && $this->showPreviewOnIndex) {
            $modalHtml = view('moonshine-media-fields::partials.video-modal', [
                'modalSizeClass' => $this->getModalSizeClass(),
                'showFileName' => $this->showFileName,
                'videoMaxHeight' => $this->videoMaxHeight,
                'mediaAttributes' => $this->getMediaAttributes(),
            ])->render();
            self::$modalInjected = true;
        }

        $editUrl = $this->editOnIndex ? $this->resolveEditUrl() : null;

        $item = $this->getData();
        if ($posterUrl === null && $item !== null) {
            $posterUrl = $this->getPosterUrlForPreview($item);
        }

        return $modalHtml . view('moonshine-media-fields::partials.video-index-cell', [
            'url' => $url,
            'posterUrl' => $posterUrl,
            'filename' => basename($value),
            'editUrl' => $editUrl,
            'showPreviewOnIndex' => $this->showPreviewOnIndex,
            'showFileName' => $this->showFileName,
        ])->render();
    }
}
