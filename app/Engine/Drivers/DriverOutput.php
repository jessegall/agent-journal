<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * One piece of a program's output: a text, or the end of a turn with its final text.
 */
final readonly class DriverOutput
{
    /**
     * @param  DriverOutputType  $type
     * @param  Option<string>  $text  none for a turn that ended without a word
     */
    public function __construct(public DriverOutputType $type, public Option $text = new None()) {}
}
