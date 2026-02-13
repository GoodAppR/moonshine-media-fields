<?php

declare(strict_types=1);

namespace MoonShine\MediaFields\Fields;

use Illuminate\Http\UploadedFile;
use MoonShine\UI\Fields\Field;
use MoonShine\UI\Traits\WithStorage;

class VideoListPosters extends Field
{
    use WithStorage;

    protected string $view = 'moonshine-media-fields::fields.video-list-posters';

    protected static string $posterDir = 'media/posters';

    protected ?string $videosColumn = null;

    public function __construct(
        \Closure|string|null $label = null,
        ?string $column = null,
        ?\Closure $formatted = null
    ) {
        parent::__construct($label, $column, $formatted);
        $this->dir(self::$posterDir);
        $this->onApply(function (mixed $data, mixed $value, $field): mixed {
            $keep = request()->input('video_list_posters_keep') ?? [];
            $files = request()->file('video_list_posters');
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
                    $field->resolveStorage();
                    $path = $file->store($field->getDir(), $field->getDisk());
                    $result[$i] = $path ?: $kept;
                } elseif ($kept) {
                    $result[$i] = $kept;
                } else {
                    $result[$i] = null;
                }
            }

            ksort($result);
            data_set($data, $field->getColumn(), array_values($result));
            return $data;
        });
    }

    public function videosColumn(?string $column): static
    {
        $this->videosColumn = $column ?? 'video_list';
        return $this;
    }

    public function resolveStorage(): void
    {
        if (! $this->getCore()->getStorage(disk: $this->getDisk())->exists($this->getDir())) {
            $this->getCore()->getStorage(disk: $this->getDisk())->makeDirectory($this->getDir());
        }
    }

    public function toValue(bool $withDefault = true): mixed
    {
        $data = $this->getData();
        $column = $this->column();
        if ($data === null || !\is_string($column) || $column === '') {
            return $withDefault ? [] : null;
        }
        $arr = $this->dataToArray($data);
        return $arr[$column] ?? ($withDefault ? [] : null);
    }

    private function dataToArray(mixed $data): array
    {
        if (\is_array($data)) {
            return $data;
        }
        $model = null;
        if ($data instanceof \Illuminate\Database\Eloquent\Model) {
            $model = $data;
        } elseif (\is_object($data) && method_exists($data, 'getOriginal')) {
            $model = $data->getOriginal();
            if (!$model instanceof \Illuminate\Database\Eloquent\Model) {
                return (array) $model;
            }
        } else {
            return [];
        }
        $attrs = $model->getAttributes();
        $cols = array_unique(array_filter([
            $this->videosColumn ?? 'video_list',
            $this->column(),
        ], fn($c) => \is_string($c) && $c !== ''));
        $result = [];
        foreach ($cols as $col) {
            if (isset($attrs[$col])) {
                $v = $attrs[$col];
                $result[$col] = \is_string($v) ? (json_decode($v, true) ?? []) : (\is_array($v) ? $v : []);
            }
        }
        return $result;
    }

    protected function resolvePreview(): \Illuminate\Contracts\Support\Renderable|string
    {
        return '<span class="text-base-content/50">—</span>';
    }


    protected function viewData(): array
    {
        $data = $this->getData();
        $column = $this->column();
        $videosColumn = $this->videosColumn ?? 'video_list';

        $videos = [];
        $posters = [];
        if ($data !== null) {
            $arr = $this->dataToArray($data);
            if (\is_string($videosColumn) && $videosColumn !== '' && isset($arr[$videosColumn])) {
                $raw = $arr[$videosColumn];
                $videos = \is_array($raw) ? $raw : ($raw ? [$raw] : []);
            }
            if (\is_string($column) && $column !== '' && isset($arr[$column])) {
                $raw = $arr[$column];
                $posters = \is_array($raw) ? $raw : ($raw ? [$raw] : []);
            }
        }

        $count = max(count($videos), count($posters));
        $items = [];
        for ($i = 0; $i < $count; $i++) {
            $path = $posters[$i] ?? null;
            $fullUrl = $path ? $this->getStorageUrl(
                (\str_contains($path, '/') ? '' : rtrim($this->getDir(), '/') . '/') . \ltrim($path, '/')
            ) : null;
            $items[] = [
                'path' => $path,
                'url' => $fullUrl,
            ];
        }

        return [
            'attributes' => $this->getAttributes(),
            'label' => $this->getLabel(),
            'column' => $this->getColumn(),
            'value' => $items,
            'errors' => [],
            'items' => $items,
            'count' => $count,
        ];
    }
}
