<?php

declare(strict_types=1);

namespace MoonShine\MediaFields\Fields;

use Closure;
use Illuminate\Support\Collection;
use MoonShine\MediaFields\Traits\WithEditUrl;
use MoonShine\MediaFields\Traits\WithMediaAttributes;
use MoonShine\UI\Fields\File;

class AudioList extends File
{
    use WithEditUrl;
    use WithMediaAttributes;

    protected static bool $modalInjected = false;

    protected string $view = 'moonshine-media-fields::fields.audio-list';

    protected bool $showPreviewOnIndex = true;

    protected bool $editOnIndex = false;

    protected bool $downloadOnIndex = true;

    protected ?int $maxFiles = null;

    protected ?int $maxFileSizeKb = null;

    protected string $modalSize = 'md';

    protected ?string $maxHeightContainer = null;

    protected bool $showPreview = true;

    public function __construct(
        Closure|string|null $label = null,
        ?string $column = null,
        ?Closure $formatted = null
    ) {
        parent::__construct($label, $column, $formatted);

        $config = config('media_fields.audio', []);
        $this->multiple()
            ->removable()
            ->keepOriginalFileName()
            ->allowedExtensions($config['extensions'] ?? ['mp3', 'wav', 'ogg', 'm4a', 'aac', 'flac'])
            ->dir($config['dir'] ?? 'audio')
            ->accept('audio/*');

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

    public function editOnIndex(bool $value = true): static
    {
        $this->editOnIndex = $value;
        return $this;
    }

    public function downloadOnIndex(bool $value = true): static
    {
        $this->downloadOnIndex = $value;
        return $this;
    }

    public function modalSize(string $size): static
    {
        $this->modalSize = in_array($size, ['sm', 'md', 'lg', 'xl', '2xl']) ? $size : 'md';
        return $this;
    }

    public function maxHeightContainer(?string $height): static
    {
        $this->maxHeightContainer = $height;
        return $this;
    }

    public function showPreview(bool $value = true): static
    {
        $this->showPreview = $value;
        return $this;
    }

    protected function viewData(): array
    {
        return array_merge(parent::viewData(), [
            'mediaAttributes' => $this->getMediaAttributes(),
            'maxFiles' => $this->maxFiles,
            'maxFileSizeKb' => $this->maxFileSizeKb,
            'maxHeightContainer' => $this->maxHeightContainer,
            'showPreview' => $this->showPreview,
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

        $modalHtml = '';
        if (!self::$modalInjected && $this->showPreviewOnIndex) {
            $modalHtml = view('moonshine-media-fields::partials.audio-list-modal', [
                'modalSizeClass' => $this->getModalSizeClass(),
                'editOnIndex' => $this->editOnIndex,
                'downloadOnIndex' => $this->downloadOnIndex,
                'mediaAttributes' => $this->getMediaAttributes(),
            ])->render();
            self::$modalInjected = true;
        }

        $editUrl = $this->editOnIndex ? $this->resolveEditUrl() : null;

        $items = array_map(fn ($v) => [
            'src' => $this->getPathWithDir($v),
            'fileName' => basename($v),
        ], $values);

        return $modalHtml . view('moonshine-media-fields::partials.audio-list-index-cell', [
            'items' => $items,
            'count' => $count,
            'editUrl' => $editUrl,
            'showPreviewOnIndex' => $this->showPreviewOnIndex,
        ])->render();
    }
}
