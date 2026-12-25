<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Commands;

use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Books\Commands\ReadBook\ReadBookCommand;
use Domain\Books\Tests\Support\SeedsBooks;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ReadBookCommand::class)]
final class ReadBookTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsBooks;

    public function test_the_contents_links_the_book_to_the_agent_that_reads(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $book = $this->book();

        $this->asActor($agent, fn () => $this->dispatch(new ReadBookCommand($book->id)));

        $reader = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($agent->actorId()))->sole();
        $links = $this->domain(LinkReader::class);

        $this->assertTrue($links->isLinked(new RecordReference('agent', $reader->id), RecordReference::of($book)));
    }
}
