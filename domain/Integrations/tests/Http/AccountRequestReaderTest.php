<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\Some;
use Domain\Integrations\Commands\CreateRepositoryRequest\CreateRepositoryRequestCommand;
use Domain\Integrations\Data\AccountGrantLineData;
use Domain\Integrations\Data\RequestedRepositoryData;
use Domain\Integrations\Http\Support\AccountRequestReader;
use Domain\Integrations\Models\RepositoryGrant;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(AccountRequestReader::class)]
final class AccountRequestReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsChatAccounts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();
    }

    public function test_the_chats_of_all_requests_and_grants_are_read_as_often_as_of_one(): void
    {
        $this->askAndGiveIn($this->chatOf($this->ada), 'acme/shop');

        $ofOne = $this->chatQueries();

        foreach (['acme/site', 'acme/docs', 'acme/app'] as $repository) {
            $this->askAndGiveIn($this->chatOf($this->ada), $repository);
        }

        $this->assertCount(count($ofOne), $this->chatQueries());

        $reader = $this->app->make(AccountRequestReader::class);

        $this->asActor($this->ada, function () use ($reader): void {
            $this->assertCount(4, $reader->requestsOf($this->account));
            $this->assertSame(['Talk', 'Talk', 'Talk', 'Talk'], array_column($reader->grantsOf($this->account), 'line'));
        });
    }

    public function test_a_grant_whose_chat_is_not_found_says_it_is_deleted(): void
    {
        $this->askAndGiveIn($this->chatOf($this->ada), 'acme/shop');

        $grant = RepositoryGrant::query()->forAccount($this->account->id)->sole();
        $line = $this->asActor($this->ada, fn (): AccountGrantLineData => AccountGrantLineData::ofGrant($grant, []));

        $this->assertSame(__('integrations.account_chats.deleted_chat'), $line->line);
    }

    /**
     * What reading both lists asks of the chats, in a request that finds nothing kept by the one before it.
     *
     * @return list<string>
     */
    private function chatQueries(): array
    {
        $this->app->forgetScopedInstances();

        $reader = $this->app->make(AccountRequestReader::class);

        return $this->queriesOn('inboxes', fn (): mixed => $this->asActor($this->ada, fn (): array => [
            $reader->requestsOf($this->account),
            $reader->grantsOf($this->account),
        ]));
    }

    /**
     * Has the agent ask for the repository in the chat, and another repository given to that chat.
     */
    private function askAndGiveIn(string $chatId, string $repository): void
    {
        $address = RepositoryAddress::on('github.com', $repository)->get();
        $waiting = RequestedRepositoryData::waiting($address, true);
        $command = new CreateRepositoryRequestCommand($this->account->id, $chatId, $waiting);

        $this->asActor($this->agent, fn () => $this->dispatch($command));

        $this->seedAsCommand(fn () => RepositoryGrant::create($this->account, $address, new Some($chatId)));
    }
}
