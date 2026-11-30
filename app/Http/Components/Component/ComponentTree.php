<?php

declare(strict_types=1);

namespace App\Http\Components\Component;

use App\Exceptions\LayoutRefused;

final class ComponentTree
{
    public const int DEPTH_LIMIT = 12;

    public const int PART_LIMIT = 500;

    public function assertValid(Component $root): void
    {
        $this->countWithin($root, $root->key, 0, self::PART_LIMIT);
    }

    private function countWithin(Component $node, string $path, int $depth, int $remaining): int
    {
        if ($node->key === '') {
            throw LayoutRefused::emptyKey($path);
        }

        if ($depth > self::DEPTH_LIMIT) {
            throw LayoutRefused::tooDeep($path, self::DEPTH_LIMIT);
        }

        if ($remaining < 1) {
            throw LayoutRefused::tooManyParts(self::PART_LIMIT);
        }

        $parts = 1;
        $keys = [];

        foreach ($node->builtChildren() as $child) {
            if (isset($keys[$child->key])) {
                throw LayoutRefused::siblingKeyRepeated($path, $child->key);
            }

            $keys[$child->key] = true;
            $parts += $this->countWithin($child, "{$path}.{$child->key}", $depth + 1, $remaining - $parts);
        }

        return $parts;
    }
}
