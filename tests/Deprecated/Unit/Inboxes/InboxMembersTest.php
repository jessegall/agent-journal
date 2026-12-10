<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Inboxes;

use App\Deprecated\Actors\ActorReference;
use App\Inboxes\Dtos\InboxMemberGroup;
use Illuminate\Validation\ValidationException;
use Tests\Deprecated\TestCase;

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

        $this->assertSame(InboxMemberGroup::of([$ada, $bob])->key(), InboxMemberGroup::of([$bob, $ada])->key());
    }

    public function test_one_member_is_a_valid_set_alone(): void
    {
        $ada = ActorReference::forUser(self::ADA);

        $expected = InboxMemberGroup::of([$ada])->key();
        $actual = InboxMemberGroup::of([$ada, ActorReference::forAgent(self::BOB)])->key();
        $this->assertNotSame(
            $expected,
            $actual,
        );
    }

    public function test_an_empty_set_is_refused(): void
    {
        $this->expectException(ValidationException::class);

        InboxMemberGroup::of([]);
    }

    public function test_a_member_named_twice_is_refused(): void
    {
        $this->expectException(ValidationException::class);

        InboxMemberGroup::of([ActorReference::forUser(self::ADA), ActorReference::forUser(self::ADA)]);
    }
}
