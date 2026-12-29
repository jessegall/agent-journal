<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * One element of the new file.
 */
final class StillElement
{
    /**
     * @var array<string, string>
     */
    public array $attributes = [];

    /**
     * @var list<StillElement|string>
     */
    public array $children = [];

    public function __construct(public readonly string $name, public readonly bool $isSvg = false) {}
}
