<?php

declare(strict_types=1);

namespace MoonShine\MediaFields\Services;

final class EditUrlResolver
{
    public function resolve(?object $item): ?string
    {
        if ($item === null) {
            return null;
        }

        try {
            $request = moonshineRequest();
            if (!$request->hasResource()) {
                return null;
            }

            $resource = $request->getResource();
            if ($resource->getFormPage() === null) {
                return null;
            }

            return $resource->getFormPageUrl($item->getKey());
        } catch (\Throwable) {
            return null;
        }
    }
}
