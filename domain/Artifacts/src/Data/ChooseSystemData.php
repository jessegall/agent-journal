<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The design system that is chosen; none chooses none of its own.
 */
final class ChooseSystemData extends CommandData
{
    /**
     * @param  Option<string>  $system  the id of the design system
     */
    public function __construct(
        #[Max(26)]
        public readonly Option $system = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string|Option<string>|null  $system
     * @return static
     */
    public static function new(string|Option|null $system = null): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
