<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The chosen machine and the owner's confirmation when the old machine is away.
 */
final class MoveMachineAgentData extends CommandData
{
    /**
     * @param  string  $machine
     * @param  bool  $useSavedSnapshot
     * @param  Option<string>  $message
     */
    public function __construct(
        #[Max(60)]
        public readonly string $machine,
        public readonly bool $useSavedSnapshot = false,
        public readonly Option $message = new None(),
    ) {}
}
