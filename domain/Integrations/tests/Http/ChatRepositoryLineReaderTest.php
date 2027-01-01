<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Commands\AddChatRepository\AddChatRepositoryCommand;
use Domain\Integrations\Data\AddChatRepositoryData;
use Domain\Integrations\Http\Support\ChatRepositoryLineReader;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatRepositoryLineReader::class)]
final class ChatRepositoryLineReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsChatAccounts;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();
    }

    public function test_ten_repositories_of_several_owners_are_read_with_as_many_queries_as_one(): void
    {
        $carol = $this->newActor();
        $chatId = $this->domain(InboxesApi::class)->createFor($this->bob, 'Talk', [$this->bob, $this->agent])->id;
        $bobs = $this->asActor($this->bob, fn (): string => $this->connectedAccount($this->bob)->id);
        $owners = [$this->account, IntegrationAccount::query()->findOrFail(
            $this->asActor($carol, fn (): string => $this->connectedAccount($carol)->id),
        )];

        $this->listAsBob($chatId, $bobs, $owners, 1, 1);

        $one = $this->lookups($chatId);

        $this->listAsBob($chatId, $bobs, $owners, 2, 10);

        $ten = $this->lookups($chatId);

        $this->assertSame($one, $ten);
    }

    public function test_the_lender_of_a_line_is_looked_up_once(): void
    {
        $this->connectProject('acme/shop');

        $chatId = $this->chatOf($this->bob);
        $accountId = $this->asActor($this->bob, fn (): string => $this->connectedAccount($this->bob)->id);
        $command = new AddChatRepositoryCommand($accountId, AddChatRepositoryData::new($chatId, 'acme/shop'));

        $this->asActor($this->bob, fn () => $this->dispatch($command));

        $this->app->forgetScopedInstances();

        $reader = $this->app->make(ChatRepositoryLineReader::class);
        $lines = [];

        $reads = $this->queriesOn('project_github_accounts', function () use ($reader, $chatId, &$lines): void {
            $lines = $this->asActor($this->bob, fn (): array => $reader->linesOfLenders($chatId, $this->bob));
        });

        $this->assertCount(1, $lines);
        $this->assertCount(1, $reads);
    }

    /**
     * Connects a project for each numbered repository with one of the owners in turn, and has Bob list it.
     *
     * @param  string  $chatId
     * @param  string  $accountId
     * @param  list<IntegrationAccount>  $owners
     * @param  int  $from
     * @param  int  $to
     */
    private function listAsBob(string $chatId, string $accountId, array $owners, int $from, int $to): void
    {
        foreach (range($from, $to) as $number) {
            $owner = $owners[$number % count($owners)];

            $this->asActor($this->ada, fn () => $this->connectProjectWith($owner, "acme/shop{$number}"));

            $data = AddChatRepositoryData::new($chatId, "acme/shop{$number}");

            $this->asActor($this->bob, fn () => $this->dispatch(new AddChatRepositoryCommand($accountId, $data)));
        }
    }

    /**
     * How often reading the lines of the chat asks each table about who may reach what, with the number of lines.
     *
     * @return array<string, int>
     */
    private function lookups(string $chatId): array
    {
        $this->app->forgetScopedInstances();

        $reader = $this->app->make(ChatRepositoryLineReader::class);
        $lines = [];
        $queries = $this->questionsOf(function () use ($reader, $chatId, &$lines): void {
            $lines = $this->asActor($this->bob, fn (): array => $reader->linesOfList($chatId, $this->bob));
        });
        $tables = ['chat_repositories', 'repository_grants', 'repository_requests', 'chat_accounts'];
        $counts = [];

        foreach ([...$tables, 'project_github_accounts', 'integration_accounts'] as $table) {
            $counts[$table] = count(array_filter(
                $queries,
                static fn (string $sql): bool => str_contains($sql, "from \"{$table}\""),
            ));
        }

        $this->assertNotSame([], $lines);

        return $counts;
    }
}
