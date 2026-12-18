<?php

declare(strict_types=1);

namespace Tests\Fixtures\NestedCalls;

use Tests\Fixtures\NestedCalls\Models\Package;

/**
 * Calls nested the ways the nested call check refuses, beside the ways it lets through.
 */
final class PackageService
{
    public function shipNested(string $id): void
    {
        $this->ship(Package::query()->findOrFail($id));
    }

    public function labelNested(string $id): void
    {
        Package::find($id)?->label();
    }

    public function labelFound(string $id): void
    {
        Package::query()->findOrFail($id)->label();
    }

    public function labelLocked(string $id): void
    {
        Package::findLocked($id)->label();
    }

    public function shipBound(string $id): void
    {
        $package = Package::query()->findOrFail($id);
        $this->ship($package);
    }

    public function resourceOf(string $id): PackageResource
    {
        return Package::query()->findOrFail($id)->asResource();
    }

    public function labelsOf(array $ids): array
    {
        return Package::query()->findMany($ids)->mapWithKeys(self::labelById(...))->all();
    }

    public function filterBySubquery(): void
    {
        $this->restrict(Package::query()->where('open', true));
    }
}
