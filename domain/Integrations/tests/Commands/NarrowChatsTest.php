<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use Domain\Integrations\Commands\NarrowChats\NarrowChatsCommand;
use Domain\Integrations\Data\NarrowChatsData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Models\ChatProject;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Support\ChatAccountReader;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\UpdateProjectData;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(NarrowChatsCommand::class)]
final class NarrowChatsTest extends EngineTestCase
{
    use SeedsChatAccounts;

    private string $first = '';

    private string $second = '';

    /**
     * Two chats of Ada from before her account was limited to projects; the first has a project with a repository.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();

        [$this->first, $this->second] = [$this->chatOf($this->ada), $this->chatOf($this->ada)];

        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Webshop')));
        $remote = UpdateProjectData::withRemote('https://github.com/acme/webshop.git');

        $this->dispatch(new UpdateProjectCommand($project->id, $remote));

        $this->seedAsCommand(function () use ($project): void {
            ChatProject::create($this->first, $project->id, $this->ada->actorId());

            $this->account->setInNewChats($this->ada, ChatAccountAccess::All, followingIds: []);
            $this->account->setInNewChats($this->ada, ChatAccountAccess::Chosen, [$this->first, $this->second]);
        });
    }

    public function test_a_chosen_chat_reaches_its_project_alone_and_the_others_stay_as_they_are(): void
    {
        $this->narrow($this->ada, [$this->first]);

        $this->assertSame([ChatAccountAccess::Chosen, ChatAccountAccess::All], $this->accesses());

        $line = ChatRepository::query()->listedIn($this->first)->sole();

        $this->assertSame(['acme', 'webshop'], [$line->owner, $line->name->get()]);
    }

    public function test_a_chat_without_a_project_reaches_nothing_and_a_chat_where_the_account_is_off_stays(): void
    {
        $shared = $this->chatOf($this->ada, $this->bob);

        $this->setIn($shared, ChatAccountAccess::Off);
        $this->narrow($this->ada, [$this->second, $shared]);

        $this->assertSame([ChatAccountAccess::All, ChatAccountAccess::Chosen], $this->accesses());
        $this->assertSame(0, ChatRepository::query()->listedIn($this->second)->count());
        $this->assertSame(ChatAccountAccess::Off, $this->accessIn($shared));
    }

    public function test_a_chat_with_somebody_else_that_was_opened_wide_is_narrowed_too(): void
    {
        $shared = $this->chatOf($this->ada, $this->bob);

        $this->setIn($shared, ChatAccountAccess::All);
        $this->narrow($this->ada, [$shared]);

        $this->assertSame(ChatAccountAccess::Chosen, $this->accessIn($shared));
    }

    /**
     * Narrows the chats as the user.
     *
     * @param  Actor  $user
     * @param  list<string>  $inboxIds
     */
    private function narrow(Actor $user, array $inboxIds): void
    {
        $command = new NarrowChatsCommand($this->account->id, NarrowChatsData::new($inboxIds));

        $this->asActor($user, fn () => $this->dispatch($command));
    }

    /**
     * What the account is in the two older chats.
     *
     * @return list<ChatAccountAccess>
     */
    private function accesses(): array
    {
        return [$this->accessIn($this->first), $this->accessIn($this->second)];
    }

    /**
     * What the account is in the chat.
     */
    private function accessIn(string $chatId): ChatAccountAccess
    {
        return $this->app->make(ChatAccountReader::class)->accessIn($chatId, $this->account);
    }
}
