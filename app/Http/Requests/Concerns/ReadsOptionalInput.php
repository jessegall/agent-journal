<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

/**
 * A request whose text or number fields may be left out: each is read once, and a field left out or sent empty is
 * none.
 */
trait ReadsOptionalInput
{
    private function optionalText(string $key): string|null
    {
        $text = $this->string($key)->toString();

        if ($text === '') {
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
    private function optionalLowercaseText(string $key): string|null
    {
        $text = $this->optionalText($key);

        if ($text === null) {
            return null;
        }

        return strtolower($text);
    }
}
