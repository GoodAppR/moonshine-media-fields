<?php

declare(strict_types=1);

namespace MoonShine\MediaFields\Fields;

use Closure;
use MoonShine\MediaFields\Traits\WithEditUrl;
use MoonShine\MediaFields\Traits\WithMediaAttributes;
use MoonShine\UI\Fields\File;

class Audio extends File
{
    use WithEditUrl;
    use WithMediaAttributes;

    protected static bool $modalInjected = false;

    protected string $view = 'moonshine-media-fields::fields.audio';

    protected bool $showPreviewOnIndex = true;

    protected bool $editOnIndex = false;

    protected bool $downloadOnIndex = true;

    protected bool $downloadPreviewModal = false;

    protected bool $showFileName = true;

    protected string $modalSize = 'md';

    protected bool $showPreview = true;

    public function __construct(
        Closure|string|null $label = null,
        ?string $column = null,
        ?Closure $formatted = null
    ) {
        parent::__construct($label, $column, $formatted);

        $config = config('media_fields.audio', []);
        $this->removable()
            ->keepOriginalFileName()
            ->allowedExtensions($config['extensions'] ?? ['mp3', 'wav', 'ogg', 'm4a', 'aac', 'flac'])
            ->dir($config['dir'] ?? 'audio')
            ->accept('audio/*');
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

    public function downloadPreviewModal(bool $value = true): static
    {
        $this->downloadPreviewModal = $value;
        return $this;
    }

    public function showFileName(bool $value = true): static
    {
        $this->showFileName = $value;
        return $this;
    }

    public function modalSize(string $size): static
    {
        $this->modalSize = in_array($size, ['sm', 'md', 'lg', 'xl', '2xl']) ? $size : 'md';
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
            'showPreview' => $this->showPreview,
        ]);
    }

    protected function resolvePreview(): \Illuminate\Contracts\Support\Renderable|string
    {
        $value = $this->toValue(withDefault: false);
        $value = is_array($value) && count($value) > 0 ? $value[0] : $value;
        if (empty($value)) {
            return '<span class="text-base-content/50">—</span>';
        }

        $url = $this->getPathWithDir($value);
        $filename = basename($value);

        $modalHtml = '';
        if (!self::$modalInjected) {
            $modalHtml = view('moonshine-media-fields::partials.audio-modal', [
                'modalSizeClass' => $this->getModalSizeClass(),
                'editOnIndex' => $this->editOnIndex,
                'downloadPreviewModal' => $this->downloadPreviewModal,
                'showFileName' => $this->showFileName,
                'mediaAttributes' => $this->getMediaAttributes(),
            ])->render();
            self::$modalInjected = true;
        }

        $editUrl = $this->editOnIndex ? $this->resolveEditUrl() : null;

        return $modalHtml . view('moonshine-media-fields::partials.audio-index-cell', [
            'url' => $url,
            'filename' => $filename,
            'editUrl' => $editUrl,
            'downloadOnIndex' => $this->downloadOnIndex,
            'showFileName' => $this->showFileName,
        ])->render();
    }
}
