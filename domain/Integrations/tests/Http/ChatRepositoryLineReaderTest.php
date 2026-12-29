<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use Domain\Integrations\Commands\AddChatRepository\AddChatRepositoryCommand;
use Domain\Integrations\Data\AddChatRepositoryData;
use Domain\Integrations\Http\Support\ChatRepositoryLineReader;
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
}
