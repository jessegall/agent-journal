<?php

declare(strict_types=1);

namespace Tests\Fixtures\ParameterComments;

/**
 * Holds one comment among its parameters, which is refused, and one section divider, which is allowed.
 */
final readonly class ParameterNote
{
    public function __construct(

        // ----------[ Values ]----------

        // Whether the note is shown.
        public bool $isShown,
    ) {}
}
