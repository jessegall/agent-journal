<?php

declare(strict_types=1);

namespace Tests\Fixtures\Grants;

use App\Deprecated\Access\Grants\Concerns\KeepsGrant;
use App\Deprecated\Access\Grants\Contracts\KeptGrant;
use App\Deprecated\Access\Grants\Dtos\Approval;
use Carbon\CarbonImmutable;
use PhpOption\Option;

/**
 * A grant held in memory with the approval, expiry and end it is given, for the tests of the record grant driver.
 */
final class KeptGrantFixture implements KeptGrant
{
    use KeepsGrant;

    /**
     * @param  Option<Approval>  $approval
     * @param  Option<CarbonImmutable>  $expiresAt
     * @param  Option<CarbonImmutable>  $endedAt
     */
    public function __construct(
        private readonly Option $approval,
        private readonly Option $expiresAt,
        private Option $endedAt,
    ) {}

    public function approval(): Option
    {
        return $this->approval;
    }

    public function grantExpiresAt(): Option
    {
        return $this->expiresAt;
    }

    public function grantEndedAt(): Option
    {
        return $this->endedAt;
    }

    public function revoke(): bool
    {
        if ($this->grantDriver()->hasEnded($this)) {
            return false;
        }

        $this->endedAt = Option::fromValue(CarbonImmutable::now());

        return true;
    }
}
