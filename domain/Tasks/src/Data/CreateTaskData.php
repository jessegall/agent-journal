<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new task is made with.
 */
final class CreateTaskData extends CommandData
{
    /**
     * @param  string  $title
     * @param  Option<string>  $brief  none for a task made without one
     */
    public function __construct(
        #[Trimmed]
        #[Max(200)]
        public readonly string $title,
        public readonly Option $brief,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $title
     * @param  string|Option<string>|null  $brief
     * @return static
     */
    public static function new(string $title, string|Option|null $brief = null): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
