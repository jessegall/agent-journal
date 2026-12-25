<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\ChildValue;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Optional;

/**
 * How a process ended: what it printed and the code it ended with, when its program reported one.
 */
final class FinishProcessData extends CommandData
{
    /**
     * @param  int|Optional  $exitCode
     * @param  Option<string>  $output  none when it printed nothing
     * @param  Option<UsedMemoryData>  $memory  none when nothing measured it
     */
    public function __construct(
        public readonly int|Optional $exitCode = new Optional(),
        public readonly Option $output = new None(),
        #[ChildValue]
        public readonly Option $memory = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  int|Optional  $exitCode
     * @param  string|Option<string>|null  $output
     * @param  Option<UsedMemoryData>  $memory
     * @return static
     */
    public static function new(
        int|Optional $exitCode = new Optional(),
        string|Option|null $output = null,
        Option $memory = new None(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
