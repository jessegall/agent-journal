<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * Which branch to move, the commit it has to stand on and the later commit it moves to.
 */
final class MoveProjectBranchData extends CommandData
{
    public function __construct(
        #[Max(255), Regex('/\A[^-\x00-\x20][^\x00-\x20]*\z/')]
        public readonly string $branch,
        #[Regex('/\A([a-f0-9]{40}|[a-f0-9]{64})\z/')]
        public readonly string $fromCommit,
        #[Regex('/\A([a-f0-9]{40}|[a-f0-9]{64})\z/')]
        public readonly string $toCommit,
    ) {}

    /**
     * The validated move.
     */
    public static function new(string $branch, string $fromCommit, string $toCommit): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
