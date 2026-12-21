<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * Which older tasks get the project the journal proposes, and what happens to the others.
 */
final class ChooseTaskProjectsData extends CommandData
{
    /**
     * The choice that leaves the other tasks for another time.
     */
    public const string LATER = 'later';

    /**
     * @param  list<string>  $proposed  the ids of the tasks that get the project proposed for them
     * @param  string  $project  the project of the others, none, or later
     * @param  list<string>  $others  the ids of the tasks that get that project
     */
    public function __construct(
        public readonly array $proposed = [],
        #[Trimmed]
        #[Max(191)]
        public readonly string $project = self::LATER,
        public readonly array $others = [],
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  list<string>  $proposed
     * @param  string  $project
     * @param  list<string>  $others
     * @return static
     */
    public static function new(array $proposed = [], string $project = self::LATER, array $others = []): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
