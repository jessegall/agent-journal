<?php

declare(strict_types=1);

namespace Tests\Unit\Inboxes;

use App\Inboxes\Exceptions\InvalidInboxMembers;
use App\Inboxes\Values\InboxMembers;
use App\Support\ActorReference;
use Tests\TestCase;

/**
 * A member set's key does not depend on the order of its members; one member is a valid set, and an empty set or
 * one that names an actor twice is refused.
 */
final class InboxMembersTest extends TestCase
{
    private const string ADA = '01jd8x0g9m3qz6v4k2t7r5w1ce';

    private const string BOB = '01jd8x0g9m3qz6v4k2t7r5w1cf';

    public function test_the_members_in_reversed_order_give_one_key(): void
    {
        $ada = ActorReference::forUser(self::ADA);
        $bob = ActorReference::forAgent(self::BOB);

        $this->assertSame(new InboxMembers([$ada, $bob])->key(), new InboxMembers([$bob, $ada])->key());
    }

    public function test_one_member_is_a_valid_set_of_its_own(): void
    {
        $ada = ActorReference::forUser(self::ADA);

        $this->assertNotSame(
            new InboxMembers([$ada])->key(),
            new InboxMembers([$ada, ActorReference::forAgent(self::BOB)])->key(),
        );
    }

    public function test_an_empty_set_is_refused(): void
    {
        $this->expectException(InvalidInboxMembers::class);

        new InboxMembers([]);
    }

    public function test_a_member_named_twice_is_refused(): void
    {
        $this->expectException(InvalidInboxMembers::class);

        new InboxMembers([ActorReference::forUser(self::ADA), ActorReference::forUser(self::ADA)]);
    }
}
