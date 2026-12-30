<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Git\RepositoryAddress;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Integrations\Commands\AnswerOpenedRepositories\AnswerOpenedRepositoriesCommand;
use Domain\Integrations\Commands\CreateRepositoryRequest\CreateRepositoryRequestCommand;
use Domain\Integrations\Data\RequestedRepositoryData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Models\RepositoryRequest;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ChatDomain::class)]
#[TestSubject(AnswerOpenedRepositoriesCommand::class)]
final class AnswerOpenedRepositoriesTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsChatAccounts;

    private string $chatId;

    /**
     * @return void
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();

        $this->chatId = $this->chatOf($this->ada);

        $this->setIn($this->chatId, ChatAccountAccess::Chosen);

        foreach (['acme/shop', 'acme/tools'] as $name) {
            $repository = RequestedRepositoryData::waiting(RepositoryAddress::on('github.com', $name)->get(), true);
            $command = new CreateRepositoryRequestCommand($this->account->id, $this->chatId, $repository);

            $this->asActor($this->agent, fn () => $this->dispatch($command));
        }
    }

    public function test_a_chat_set_to_all_answers_every_repository_that_waited_and_its_agent_hears_it(): void
    {
        $this->setIn($this->chatId, ChatAccountAccess::All);

        $this->assertFalse(RepositoryRequest::query()->sole()->isWaiting());

        $said = $this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($this->chatId)->last(1))->sole();

        $this->assertStringContainsString('acme/shop', $said->body);
        $this->assertStringContainsString('acme/tools', $said->body);
    }

    public function test_the_requests_of_several_agents_are_answered_in_one_message(): void
    {
        $repository = RequestedRepositoryData::waiting(RepositoryAddress::on('github.com', 'acme/site')->get(), true);
        $command = new CreateRepositoryRequestCommand($this->account->id, $this->chatId, $repository);

        $this->asActor($this->agentActor(), fn () => $this->dispatch($command));

        $before = count($this->saidInChat());

        $queries = $this->queriesOn(
            'repository_requests',
            fn (): mixed => $this->setIn($this->chatId, ChatAccountAccess::All),
        );

        $writes = array_filter($queries, static fn (string $sql): bool => ! str_starts_with($sql, 'select'));

        $this->assertCount(1, $writes);

        $said = $this->saidInChat();

        $this->assertCount($before + 1, $said);
        $this->assertStringContainsString('acme/shop', $said[$before]);
        $this->assertStringContainsString('acme/site', $said[$before]);
    }

    public function test_a_repository_put_on_the_list_by_hand_is_answered_and_the_other_goes_on_waiting(): void
    {
        $this->listIn($this->chatId, 'acme/shop');

        $request = RepositoryRequest::query()->sole();

        $this->assertTrue($request->isWaiting());
        $this->assertSame(['acme/tools'], array_column($request->waitingRepositories(), 'repository'));
    }

    /**
     * The words of the messages in the chat, the oldest first.
     *
     * @return list<string>
     */
    private function saidInChat(): array
    {
        $messages = $this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($this->chatId)->last(20));

        return $messages->map(static fn (MessageContract $message): string => $message->body)->values()->all();
    }
}
