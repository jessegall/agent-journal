<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BlankStrings;

use App\Engine\Options\Option;

/**
 * A drawer with labels by key and an owner that may be missing.
 */
final class Drawer
{
    private string|null $handle = null;

    /**
     * @param  array<string, string>  $labels
     * @param  Option<string>  $owner
     */
    public function __construct(
        private readonly array $labels,
        private readonly Option $owner,
    ) {}

    public function label(string $key): string
    {
        $label = $this->labels[$key] ?? '';

        if ($label === '') {
            return 'Unlabelled';
        }

        return strtoupper($label);
    }

    public function isOwned(): bool
    {
        return $this->owner->getOrElse('') !== '';
    }

    public function ownerLine(bool $isShown): string
    {
        $owner = $isShown ? $this->owner->getOrElse('') : '';

        return $owner === '' ? 'Nobody' : "Owned by {$owner}";
    }

    public function heading(string $key): string
    {
        $label = $this->labels[$key] ?? '';

        return "Drawer {$label}";
    }

    public function hasHandle(): bool
    {
        $handle = $this->handle ?? '';

        return $handle !== '';
    }
}
