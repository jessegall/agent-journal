<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * Why the owner refuses a change, when they say.
 */
final class RefuseIntegrationChangeData extends CommandData
{
    /**
     * @param  Option<string>  $reason
     */
    public function __construct(
        #[Trimmed]
        #[Max(2000)]
        public readonly Option $reason = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string|Option<string>|null  $reason
     * @return static
     */
    public static function new(string|Option|null $reason = null): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
