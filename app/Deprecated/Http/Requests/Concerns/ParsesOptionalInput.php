<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Concerns;

/**
 * A request whose text or number fields may be left out: each is read once, and a field left out or sent empty is
 * none.
 *
 * @deprecated
 */
trait ParsesOptionalInput
{
    private function optionalString(string $key): string|null
    {
        $text = $this->string($key)->toString();

        if (! $this->hasText($text)) {
            return null;
        }

        return $text;
    }

    private function optionalInteger(string $key): int|null
    {
        if (! $this->filled($key)) {
            return null;
        }

        return $this->integer($key);
    }

    /**
     * A text field read in lower case, such as an id a list goes on after; none when it is left out.
     */
    private function optionalLowercaseString(string $key): string|null
    {
        $text = $this->optionalString($key);

        if ($text === null) {
            return null;
        }

        return strtolower($text);
    }

    /**
     * A text field as a list of none or one, for a read that takes several.
     *
     * @return list<string>
     */
    private function optionalStringList(string $key): array
    {
        $text = $this->optionalString($key);

        if ($text === null) {
            return [];
        }

        return [$text];
    }

    /**
     * @phpstan-assert-if-true !'' $text
     */
    private function hasText(mixed $text): bool
    {
        return $text !== '';
    }
}
