<?php

declare(strict_types=1);

namespace App\Deprecated\Search;

use App\Deprecated\Search\Contracts\Work\WorkAllowance as WorkAllowanceContract;
use App\Deprecated\Search\Exceptions\WorkBudgetSpent;
use App\Deprecated\Support\IdList;

/**
 * The work one provider call may still do: candidates it may examine, related rows and policy checks it may make,
 * bytes of source text it may read and the moment it must stop. A provider charges each before the read that does
 * it, so a call that would go past its allowance stops before it reads.
 *
 * @deprecated
 */
final class WorkAllowance implements WorkAllowanceContract
{
    public const int CANDIDATE_LIMIT = 32;

    public const int RELATIONSHIP_LIMIT = 64;

    public const int POLICY_VALIDATION_LIMIT = 64;

    public const int BYTE_LIMIT = 65_536;

    private int $spentCandidates = 0;

    private int $spentRelationships = 0;

    private int $spentPolicyValidations = 0;

    private int $spentBytes = 0;

    private readonly int $startedNanoseconds;

    public function __construct(
        public readonly int $candidates,
        public readonly int $bytes,
        public readonly int $deadlineNanoseconds,
        public readonly int $relationships = self::RELATIONSHIP_LIMIT,
        public readonly int $policyValidations = self::POLICY_VALIDATION_LIMIT,
    ) {
        $this->startedNanoseconds = hrtime(true);
    }

    /**
     * The standard allowance of one batch, ending after the given milliseconds from now.
     */
    public static function forBatch(int $milliseconds): self
    {
        return new self(self::CANDIDATE_LIMIT, self::BYTE_LIMIT, hrtime(true) + $milliseconds * 1_000_000);
    }

    /**
     * The same allowance, unspent, for the next call: its time runs again from now.
     */
    public function renewed(): self
    {
        $duration = max(0, $this->deadlineNanoseconds - $this->startedNanoseconds);

        return new self(
            $this->candidates,
            $this->bytes,
            hrtime(true) + $duration,
            $this->relationships,
            $this->policyValidations,
        );
    }

    /**
     * @throws WorkBudgetSpent
     */
    public function chargeCandidates(int $count): void
    {
        $this->spentCandidates = self::charged('candidates', $this->spentCandidates, $count, $this->candidates);
    }

    /**
     * @throws WorkBudgetSpent
     */
    public function chargeRelationships(int $count): void
    {
        $this->spentRelationships = self::charged(
            'related rows',
            $this->spentRelationships,
            $count,
            $this->relationships,
        );
    }

    /**
     * @param  string|list<string>  ...$recordIds
     *
     * @throws WorkBudgetSpent
     */
    public function chargePolicyValidations(array|string ...$recordIds): void
    {
        $flatRecordIds = IdList::flatten($recordIds);

        $count = count($flatRecordIds);

        $this->spentPolicyValidations = self::charged(
            'policy checks',
            $this->spentPolicyValidations,
            $count,
            $this->policyValidations,
        );
    }

    /**
     * @throws WorkBudgetSpent
     */
    public function chargeBytes(int $count): void
    {
        $this->spentBytes = self::charged('bytes', $this->spentBytes, $count, $this->bytes);
    }

    /**
     * The candidates examined and the bytes read so far, for diagnostics.
     */
    public function spentCandidates(): int
    {
        return $this->spentCandidates;
    }

    public function spentBytes(): int
    {
        return $this->spentBytes;
    }

    public function remainingCandidates(): int
    {
        return max(0, $this->candidates - $this->spentCandidates);
    }

    public function remainingBytes(): int
    {
        return max(0, $this->bytes - $this->spentBytes);
    }

    public function hasTimeLeft(): bool
    {
        return hrtime(true) < $this->deadlineNanoseconds;
    }

    public function remainingMilliseconds(): int
    {
        return max(0, intdiv($this->deadlineNanoseconds - hrtime(true), 1_000_000));
    }

    /**
     * @throws WorkBudgetSpent
     */
    private static function charged(string $work, int $spent, int $count, int $allowance): int
    {
        if (self::exceedsAllowance($spent, $count, $allowance)) {
            throw WorkBudgetSpent::of($work, $allowance);
        }

        return $spent + $count;
    }

    private static function exceedsAllowance(int $spent, int $count, int $allowance): bool
    {
        return $spent + $count > $allowance;
    }
}
