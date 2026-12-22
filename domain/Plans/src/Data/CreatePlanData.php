<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\ChildValue;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new plan is made with.
 */
final class CreatePlanData extends CommandData
{
    /**
     * @param  string  $title
     * @param  Option<string>  $brief  none for a plan made without one
     * @param  list<string>  $messages  the ids of the messages the plan comes from
     */
    public function __construct(
        #[Trimmed]
        #[Max(200)]
        public readonly string $title,
        public readonly Option $brief,
        #[Max(20)]
        #[ChildValue]
        public readonly array $messages = [],
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $title
     * @param  string|Option<string>|null  $brief
     * @param  list<string>  $messages
     * @return static
     */
    public static function new(string $title, string|Option|null $brief = null, array $messages = []): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
