<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Models;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\UserReader;
use Domain\JournalLinks\Models\RemoteMember;
use Domain\JournalLinks\RemoteMemberActorType;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Illuminate\Database\UniqueConstraintViolationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RemoteMember::class)]
final class RemoteMemberTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_a_member_of_another_journal_is_an_actor_and_no_user(): void
    {
        $user = $this->actor();
        $member = $this->remoteMember($this->hostLink($user), 'Ada');
        $type = new RemoteMemberActorType();

        $this->assertSame('Ada', $this->app->make(ActorNameReader::class)->nameOf($member->actorId()));
        $this->assertSame([], $this->app->make(UserReader::class)->among([$member->actorId()]));
        $this->assertTrue($type->includes($member));
        $this->assertFalse($type->includes($user));
    }

    public function test_an_id_of_the_other_journal_stands_once_in_a_link_and_may_return_in_another(): void
    {
        $user = $this->actor();
        $link = $this->hostLink($user);
        $first = $this->remoteMember($link, remoteId: '01MAHFKM28G9R3SVPBA2RK6HR3');
        $second = $this->remoteMember($this->hostLink($user), remoteId: '01MAHFKM28G9R3SVPBA2RK6HR3');

        $this->assertNotSame($first->actorId(), $second->actorId());

        $this->assertThrows(
            fn () => $this->remoteMember($link, remoteId: '01MAHFKM28G9R3SVPBA2RK6HR3'),
            UniqueConstraintViolationException::class,
        );
    }
}
