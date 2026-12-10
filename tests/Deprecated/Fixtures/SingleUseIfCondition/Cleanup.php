<?php

declare(strict_types=1);

namespace Tests\Fixtures\SingleUseIfCheck;

final class Cleanup
{
    public function isRemovable(string $path, string|null $owner): bool
    {
        $isLink = is_link($path);

        if ($isLink) {
            return false;
        }

        $isMissing = ! file_exists($path);

        if (! $isMissing) {
            return $this->isOwned($owner);
        }

        $hasOwner = $owner !== null && $owner !== '';

        if ($hasOwner) {
            return false;
        }

        $isShared = $this->ownersOf($path)->contains(fn (string $each) => $each !== $owner);

        if ($isShared) {
            return false;
        }

        $isFolder = is_dir($path);

        if ($isFolder) {
            return $isFolder;
        }

        return true;
    }

    /**
     * @return \Illuminate\Support\Collection<int, string>
     */
    private function ownersOf(string $path): \Illuminate\Support\Collection
    {
        return collect([$path]);
    }

    private function isOwned(string|null $owner): bool
    {
        return $owner !== null;
    }
}
