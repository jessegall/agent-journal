<?php

declare(strict_types=1);

namespace Domain\Demos\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Demos\Enums\DemoFailure;

/**
 * Why a run could not go on.
 */
final class DemoFailureData extends JournalData
{
    /**
     * @param  int  $runNumber
     * @param  DemoFailure  $failure
     * @param  Option<string>  $detail
     * @param  Option<string>  $output
     */
    public function __construct(
        public readonly int $runNumber,
        public readonly DemoFailure $failure,
        public readonly Option $detail = new None(),
        public readonly Option $output = new None(),
    ) {}

    /**
     * The values as their Data.
     *
     * @param  int  $runNumber
     * @param  DemoFailure  $failure
     * @param  Option<string>  $detail
     * @param  Option<string>  $output
     * @return static
     */
    public static function new(
        int $runNumber,
        DemoFailure $failure,
        Option $detail = new None(),
        Option $output = new None(),
    ): static
    {
        return new static($runNumber, $failure, $detail, $output);
    }
}
