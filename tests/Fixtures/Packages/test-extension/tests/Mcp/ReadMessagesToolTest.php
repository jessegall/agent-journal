<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\TestExtension\Mcp\Tools\ReadMessagesTool;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Facades\Queue;
use Override;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

/**
 * The tool of an extension that reads what several agents and those that started them wrote.
 */
#[TestSubject(ReadMessagesTool::class)]
final class ReadMessagesToolTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAssignments;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => new TestExtensionDomain()->migrations(),
            '--realpath' => true,
        ]);

        // The agents only write here; none of them is started.
        Queue::fake([ReplyToMessage::class]);
    }

    public function test_the_messages_of_several_agents_are_read_in_one_query_by_who_may_read_them_alone(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $secondChild = $this->childOf($parent);

        $this->asActor($parent, fn (): string => $this->write($inboxId, 'Which ones?'));

        $arguments = ['agents' => [$child->id, $secondChild->id]];

        $read = static fn (array $given) => JournalServer::tool(ReadMessagesTool::class, $given)->assertHasNoErrors();
        $ofOne = $this->queriesOn('agents', static fn () => $read(['agents' => [$child->id]]));
        $ofBoth = $this->queriesOn('agents', static fn () => $read($arguments));

        $this->assertCount(count($ofOne), $ofBoth);
        $this->assertCount(1, $this->queriesOn('work_messages', static fn () => $read($arguments)));

        $read($arguments)->assertSee($child->id)->assertSee($secondChild->id);

        $stranger = $this->newActor();

        $this->asActor($stranger, static fn () => JournalServer::tool(ReadMessagesTool::class, $arguments)
            ->assertSee(__('test_extension.tools.read_messages.nothing')));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
