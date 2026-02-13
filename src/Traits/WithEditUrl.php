<?php

declare(strict_types=1);

namespace MoonShine\MediaFields\Traits;

use MoonShine\MediaFields\Services\EditUrlResolver;
use MoonShine\MediaFields\Services\MediaFieldService;

trait WithEditUrl
{
    protected function resolveEditUrl(): ?string
    {
        return app(EditUrlResolver::class)->resolve($this->getData());
    }

    protected function getModalSizeClass(): string
    {
        return app(MediaFieldService::class)->getModalSizeClass($this->modalSize ?? 'md');
    }
}
