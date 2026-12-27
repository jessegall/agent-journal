<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use Closure;
use Domain\Core\Agents\Tests\Support\SeedsOutsiders;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\SharedInboxResolver;
use Domain\Core\Inboxes\Support\OutsiderPlaces;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OutsiderPlaces::class)]
final class OutsiderPlacesTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsOutsiders;

    public function test_someone_of_another_journal_is_in_no_chat_but_the_shared_one(): void
    {
        $user = $this->actor();
        $outsider = $this->outsider();
        $inboxes = $this->domain(InboxesApi::class);
        $shared = $this->sharedInbox($outsider, $user);
        $other = $this->openInbox('Other', $user);

        $this->assertContains(
            $outsider->actorId(),
            Inbox::query()->findOrFail($shared->id)->members()->pluck('actor_id'),
        );

        $this->assertRefused(static fn () => $inboxes->addMember($other->id, $outsider->actorId()));
        $this->assertRefused(fn () => $this->openInbox('New', $user, $outsider));
    }

    public function test_a_message_to_someone_of_another_journal_goes_to_the_shared_chat_or_nowhere(): void
    {
        $outsider = $this->outsider();
        $user = $this->actor();
        $shared = $this->sharedInbox($outsider, $user, $this->newActor());

        $this->assertSame($shared->id, $this->inboxIdBetween($user, $outsider));

        $this->assertRefused(fn () => $this->inboxIdBetween($this->newActor(), $outsider));
        $this->assertRefused(fn () => $this->inboxIdBetween($user, $this->outsider('Ada')));
    }

    public function test_the_words_of_someone_of_another_journal_link_no_record_here(): void
    {
        $outsider = $this->outsider();
        $user = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $named = $this->openInbox('Harbour planning', $user);
        $shared = $this->sharedInbox($outsider, $user);
        $words = 'Look at the chat Harbour planning.';

        $this->asActor($outsider, static fn () => $inboxes->send($shared->id, $words));

        $ofUser = $inboxes->send($shared->id, $words);
        $linked = $this->app->make(LinkReader::class)
            ->idsLinkedTo(RecordReference::to(Inbox::class, $named->id), Message::class);

        $this->assertSame([$ofUser->id], $linked);
    }

    /**
     * The inbox a message of the actor to the other goes to.
     */
    private function inboxIdBetween(Actor $actor, Actor $other): string
    {
        return $this->asActor(
            $actor,
            fn (): string => $this->app->make(SharedInboxResolver::class)->inboxIdOf($other->actorId()),
        );
    }

    /**
     * The work is refused, as someone of another journal has no place there.
     */
    private function assertRefused(Closure $work): void
    {
        try {
            $work();
        } catch (InboxRefused $refused) {
            $this->assertSame('inbox.outsider_elsewhere', $refused->refusal);

            return;
        }

        $this->fail('Someone of another journal got in.');
    }
}
