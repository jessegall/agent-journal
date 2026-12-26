<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\HookResponseData;
use App\Engine\Options\Option;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Engine\Shell\Lines\Dto\ShellLine;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCast;

/**
 * A hook that waits to be handled as it is stored, which the program for hooks writes too (rust/hooks).
 */
final class HookEventData extends JournalData
{
    /**
     * @param  array<string, mixed>  $call  as the driver sent it
     * @param  HookResponseData  $response
     * @param  list<string>  $textKeys  of the texts the agent got with the response, as the rules of its states named them
     * @param  list<WrappedSegmentData>  $segments  the sections of its shell line that run in the wrapper
     * @param  Option<int>  $cameAt  when it reached the front door, in milliseconds of the clock; none when the app answered
     * @param  Option<int>  $waitedMs  how long the agent waited for the response, in milliseconds
     * @param  Option<ShellLine>  $line  its shell line with what each part does; none for a tool without one
     */
    public function __construct(
        public readonly array $call,
        public readonly HookResponseData $response,
        public readonly array $textKeys,
        #[DataCollectionOf(WrappedSegmentData::class)]
        public readonly array $segments,
        public readonly Option $cameAt,
        public readonly Option $waitedMs,
        #[WithCast(OptionCast::class, ShellLine::class)]
        public readonly Option $line,
    ) {}
}
