<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Access\Grants;

use App\Deprecated\Access\Grants\Dtos\Approval;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use PhpOption\None;
use PhpOption\Some;
use Tests\Fixtures\Grants\KeptGrantFixture;
use Tests\Deprecated\TestCase;

/**
 * A grant kept on its own record holds once approved, until it is revoked or its expiry passes, and ends only once.
 */
final class GrantDriverTest extends TestCase
{
    public function test_an_approved_grant_holds_until_it_is_revoked_and_ends_only_once(): void
    {
        $grant = new KeptGrantFixture($this->approval(), new Some(CarbonImmutable::now()->addDay()), None::create());

        $this->assertTrue($grant->isInForce());
        $this->assertTrue($grant->revoke());
        $this->assertFalse($grant->isInForce());
        $this->assertFalse($grant->revoke());
    }

    public function test_a_grant_with_no_expiry_holds_until_it_is_revoked(): void
    {
        $grant = new KeptGrantFixture($this->approval(), None::create(), None::create());

        $this->assertTrue($grant->isInForce());
    }

    public function test_a_grant_past_its_expiry_no_longer_holds(): void
    {
        $grant = new KeptGrantFixture($this->approval(), new Some(CarbonImmutable::now()->subSecond()), None::create());

        $this->assertFalse($grant->isInForce());
    }

    public function test_a_grant_nobody_approved_does_not_hold(): void
    {
        $grant = new KeptGrantFixture(None::create(), None::create(), None::create());

        $this->assertFalse($grant->isInForce());
    }

    /**
     * @return Some<Approval>
     */
    private function approval(): Some
    {
        $approver = ActorReference::forUser('user');
        $subject = new RecordIdentity('task', 'task');

        return new Some(new Approval($approver, $subject, CarbonImmutable::now()));
    }
}
