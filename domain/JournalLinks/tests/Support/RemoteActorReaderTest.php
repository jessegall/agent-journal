<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Actors\Dto\ActorOrigin;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\OutsiderReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\JournalLinks\Enums\RemoteMemberType;
use Domain\JournalLinks\Support\RemoteActorReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RemoteActorReader::class)]
final class RemoteActorReaderTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_a_member_of_another_journal_comes_from_there_and_nobody_else_does(): void
    {
        $user = $this->actor();
        $link = $this->hostLink($user);
        $person = $this->remoteMember($link);
        $agent = $this->remoteMember($link, 'Bolt', RemoteMemberType::Agent);

        $place = new Some(RecordReference::to(Inbox::class, $link->inbox_id->get()));

        $origins = $this->app->make(ActorOriginReader::class)
            ->originsOf([$user->actorId(), $person->actorId(), $agent->actorId()]);

        $this->assertEquals([
            $person->actorId() => new ActorOrigin('Journal of Ada', false, $place),
            $agent->actorId() => new ActorOrigin('Journal of Ada', true, $place),
        ], $origins);

        $this->assertEqualsCanonicalizing(
            [$person->actorId(), $agent->actorId()],
            $this->app->make(ActorOriginReader::class)->actorIdsFromElsewhere(),
        );
    }

    public function test_a_chat_with_a_member_of_another_journal_has_an_outsider(): void
    {
        $user = $this->actor();
        $link = $this->hostLink($user);
        $member = $this->remoteMember($link);
        $outsiders = $this->app->make(OutsiderReader::class);

        $this->assertFalse($outsiders->isIn($link->inbox_id->get()));

        $this->domain(InboxesApi::class)->addMember($link->inbox_id->get(), $member->actorId());

        $this->assertTrue($outsiders->isIn($link->inbox_id->get()));
    }
}
