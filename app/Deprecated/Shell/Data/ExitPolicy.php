<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Data;

use App\Deprecated\Shell\Enums\Outcome;
use App\Deprecated\Shell\Exceptions\VerificationContractInvalid;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use App\Deprecated\Shell\Data\ExitBranch;

/**
 * The exit statuses a check is known to end with, each with its meaning and evidence. Any status outside the list is
 * an execution error; nothing assumes that a nonzero status means findings. A check whose exits are not yet proven
 * lists none, so every status is an execution error until a proof adds them.
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class ExitPolicy extends Data
{
    /**
     * @param  list<ExitBranch>  $branches
     */
    public function __construct(public readonly array $branches) {}

    /**
     * @throws VerificationContractInvalid
     */
    public static function of(ExitBranch ...$branches): self
    {
        $statuses = array_map(fn (ExitBranch $branch) => $branch->status, $branches);

        $unique = array_unique($statuses);

        if (self::hasDuplicateStatuses($statuses, $unique)) {
            throw VerificationContractInvalid::field('exits', 'each exit status is listed once');
        }

        return new self(array_values($branches));
    }

    public static function unproven(): self
    {
        return new self([]);
    }

    public function outcomeOf(int $status): Outcome
    {
        $branches = array_filter(
            $this->branches,
            fn (ExitBranch $branch) => $branch->status === $status,
        );

        $branch = array_values($branches);

        if (! $this->hasBranch($branch)) {
            return Outcome::ExecutionError;
        }

        return $branch[0]->outcome;
    }

    /**
     * The branches no given exit status covers.
     *
     * @param  list<int>  $statuses
     * @return list<ExitBranch>
     */
    public function branchesMissing(array $statuses): array
    {
        $branches = collect($this->branches)->reject(fn (ExitBranch $branch) => in_array($branch->status, $statuses, true))->all();

        return array_values($branches);
    }

    /** @phpstan-assert-if-true !array{} $branch */
    private function hasBranch(mixed $branch): bool
    {
        return $branch !== [];
    }

    /**
     * @param  array<array-key, mixed>  $statuses
     * @param  array<array-key, mixed>  $unique
     */
    private static function hasDuplicateStatuses(array $statuses, array $unique): bool
    {
        return count($statuses) !== count($unique);
    }
}
