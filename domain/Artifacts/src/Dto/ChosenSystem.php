<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * One choice of a design system that holds, with the key of the project it is for.
 */
final readonly class ChosenSystem
{
    /**
     * @param  SystemInForce  $found
     * @param  Option<string>  $project  none for the one of the journal
     */
    public function __construct(
        public SystemInForce $found,
        public Option $project = new None(),
    ) {}
}
