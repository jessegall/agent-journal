<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * An element another one names, with how often it is drawn for it.
 */
final readonly class NamedElement
{
    public function __construct(
        public StillElement $element,
        public int $times,
        public DrawnContext $context,
    ) {}
}
