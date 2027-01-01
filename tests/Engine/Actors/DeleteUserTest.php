<?php

declare(strict_types=1);

namespace Tests\Engine\Actors;

use App\Engine\Actors\Commands\AddUser\AddUserCommand;
use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Actors\Commands\DeleteUser\DeleteUserCommand;
use App\Engine\Actors\Exceptions\UserRefused;
use App\Engine\Actors\Models\Actor;
use App\Models\User;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsSharedLinks;

#[TestSubject(DeleteUserCommand::class)]
final class DeleteUserTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsSharedLinks;

    private User $owner;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
    }

    public function test_an_owner_deletes_another_user_and_never_themselves(): void
    {
        $user = $this->add('grace@example.com');

        $this->assertRefused(fn () => $this->as($this->owner, new DeleteUserCommand($this->owner->id)));

        $this->as($this->owner, new DeleteUserCommand($user->id));

        $this->assertNull(User::query()->find($user->id));
        $this->assertSame('Grace Hopper', Actor::query()->findOrFail($user->id)->name->get());
    }

    public function test_a_chat_only_the_deleted_user_was_in_goes_to_the_owner(): void
    {
        $user = $this->add('grace@example.com');
        $inboxes = $this->domain(InboxesApi::class);
        $inboxId = $this->openInbox('Own', [$user])->id;

        $this->as($this->owner, new DeleteUserCommand($user->id));

        $inbox = $inboxes->findMany(InboxFilters::all()->withMembers()->only($inboxId))[$inboxId];

        $this->assertContains($this->owner->id, $inbox->memberActorIds());
    }

    public function test_the_public_links_the_deleted_user_issued_end(): void
    {
        $user = $this->add('grace@example.com');
        $theirs = $this->seededLink((string) Str::ulid(), ['issuer_actor_id' => $user->actorId()]);
        $other = $this->seededLink((string) Str::ulid(), [
            'issuer_actor_id' => $this->owner->actorId(),
            'key_digest' => str_repeat('1', 64),
        ]);

        $this->as($this->owner, new DeleteUserCommand($user->id));

        $this->assertLinkEnded($theirs['link'], 'account_gone');
        $this->assertLinkOpen($other['link']);
    }

    private function add(string $email): User
    {
        return $this->as($this->owner, new AddUserCommand('Grace', 'Hopper', $email));
    }

    private function as(User $user, object $command): mixed
    {
        return $this->asActor($user, fn (): mixed => $this->dispatch($command));
    }

    private function assertRefused(callable $change): void
    {
        try {
            $change();
        } catch (UserRefused) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('The change was not refused.');
    }
}
