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
        $this->total($root, $root->key);
    }

    public function total(Component $root, string $path): int
    {
        return $this->countWithin($root, $path, 0, self::PART_LIMIT, false);
    }

    private function countWithin(
        Component $node,
        string $path,
        int $depth,
        int $remaining,
        bool $isInForm,
    ): int {
        if ($node->key === '') {
            throw LayoutRefused::emptyKey($path);
        }

        if ($depth > self::DEPTH_LIMIT) {
            throw LayoutRefused::tooDeep($path, self::DEPTH_LIMIT);
        }

        if ($remaining < 1) {
            throw LayoutRefused::tooManyParts(self::PART_LIMIT);
        }

        $node->assertContent($path, $isInForm);
        $parts = 1;
        $keys = [];

        foreach ($node->builtChildren() as $address => $child) {
            $key = is_string($address) ? $address : $child->key;

            if (isset($keys[$key])) {
                throw LayoutRefused::siblingKeyRepeated($path, $key);
            }

            $keys[$key] = true;

            $parts += $this->countWithin(
                $child,
                "{$path}.{$key}",
                $depth + 1,
                $remaining - $parts,
                $isInForm || $node->hostsFields(),
            );
        }

        return $parts;
    }
}
