<?php

declare(strict_types=1);

namespace MoonShine\MediaFields\Traits;

trait WithMediaAttributes
{
    protected bool $controls = true;

    protected bool $autoplay = false;

    protected bool $loop = false;

    protected bool $muted = false;

    protected string $preload = 'metadata';

    public function controls(bool $show = true): static
    {
        $this->controls = $show;
        return $this;
    }

    public function autoplay(bool $value = true): static
    {
        $this->autoplay = $value;
        return $this;
    }

    public function loop(bool $value = true): static
    {
        $this->loop = $value;
        return $this;
    }

    public function muted(bool $value = true): static
    {
        $this->muted = $value;
        return $this;
    }

    public function preload(string $value): static
    {
        $this->preload = in_array($value, ['none', 'metadata', 'auto']) ? $value : 'metadata';
        return $this;
    }

    public function getMediaAttributes(): array
    {
        return array_filter([
            'controls' => $this->controls,
            'autoplay' => $this->autoplay,
            'loop' => $this->loop,
            'muted' => $this->muted,
            'preload' => $this->preload,
        ], fn ($v) => $v !== '' && $v !== null);
    }
}
