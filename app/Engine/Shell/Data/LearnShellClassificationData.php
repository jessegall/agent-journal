<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\CommandData;
use App\Engine\Shell\Classifying\Enums\Action;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * A segment an agent ran, as the journal showed it, and the actions the agent says it takes.
 */
final class LearnShellClassificationData extends CommandData
{
    /**
     * @param  string  $segment
     * @param  list<Action>  $actions  none for a segment that reads, writes and runs nothing, such as echo
     */
    public function __construct(
        #[Min(1), Max(4000)]
        public readonly string $segment,
        #[Present]
        public readonly array $actions,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $segment
     * @param  list<Action>  $actions
     * @return static
     */
    public static function new(string $segment, array $actions): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
