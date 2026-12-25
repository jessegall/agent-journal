<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Commands;

use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Books\Commands\ReadBookPage\ReadBookPageCommand;
use Domain\Books\Data\ReadBookPageData;
use Domain\Books\Tests\Support\SeedsBooks;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ReadBookPageCommand::class)]
final class ReadBookPageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsBooks;

    public function test_a_page_links_the_book_to_the_agent_that_reads(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $book = $this->book();
        $page = $this->page($book, 'Bookings', 'Slots');

        $this->asActor($agent, fn () => $this->dispatch(new ReadBookPageCommand($page->id, ReadBookPageData::new())));

        $reader = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($agent->actorId()))->sole();
        $links = $this->domain(LinkReader::class);

        $this->assertTrue($links->isLinked(new RecordReference('agent', $reader->id), RecordReference::of($book)));
    }
}
