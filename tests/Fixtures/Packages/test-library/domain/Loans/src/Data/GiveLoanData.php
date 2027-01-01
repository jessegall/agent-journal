<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * Which agent is given the return of a loan, and how it learns of it.
 */
final class GiveLoanData extends CommandData
{
    /**
     * @param  string  $actorId
     * @param  bool  $needsWake
     * @param  Option<string>  $requestKey
     */
    public function __construct(
        #[Ulid]
        public readonly string $actorId,
        public readonly bool $needsWake = true,
        public readonly Option $requestKey = new None(),
    ) {}

    /**
     * The values checked by their rules.
     *
     * @param  string  $actorId
     * @param  bool  $needsWake
     * @param  string|Option<string>|null  $requestKey
     * @return static
     */
    public static function new(string $actorId, bool $needsWake = true, string|Option|null $requestKey = null): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
