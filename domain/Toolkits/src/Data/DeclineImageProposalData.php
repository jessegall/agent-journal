<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The reason a user gives for refusing a proposed tool.
 */
final class DeclineImageProposalData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Max(300)]
        public readonly string|Optional $reason = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string|Optional $reason = new Optional()): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The reason; none when the user gave none.
     *
     * @return Option<string>
     */
    public function why(): Option
    {
        if ($this->reason instanceof Optional || blank($this->reason)) {
            return new None();
        }

        return new Some($this->reason);
    }
}
