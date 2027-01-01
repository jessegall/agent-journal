<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Http\AppContext\Resolvers\SearchWritersResolver;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\Http\NotesVisibility;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(SearchWritersResolver::class)]
final class SearchWritersResolverTest extends EngineTestCase
{
    use MigratesFixtures;
    use SeedsInbox;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->migrateFixtures(new TestExtensionDomain()->migrations());
    }

    public function test_it_lists_the_viewer_first_then_the_agents_with_their_chat_and_narrows_by_words(): void
    {
        $user = $this->actor();
        $agent = $this->newAgent('Ada');

        $this->openInbox('Paint', $user, $agent);

        $this->assertWriters('/tasks', [['Tester', null], ['Ada', 'Paint']]);
        $this->assertWriters('/tasks?writerWords=ada', [['Ada', 'Paint']]);
    }

    public function test_the_chat_of_an_agent_is_left_out_when_its_page_is_hidden_from_the_viewer(): void
    {
        $user = $this->actor();
        $agent = $this->newAgent('Ada');

        $this->openInbox('Paint', $user, $agent);
        $this->dispatch(new CreateTestNoteCommand(CreateNoteData::new(NotesVisibility::FOCUS)));

        $this->assertWriters('/tasks?writerWords=ada', [['Ada', null]]);
    }

    /**
     * The list holds these names with their chats, in this order.
     *
     * @param  string  $address
     * @param  list<array{string, string|null}>  $writers
     */
    private function assertWriters(string $address, array $writers): void
    {
        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('searchWriters', fn (AssertableInertia $reload) => $reload
                ->where('searchWriters', function (Collection $listed) use ($writers): bool {
                    $rows = $listed->map(static fn (array $row): array => [$row['name'], $row['chat']])->all();

                    $this->assertSame($writers, $rows);

                    return true;
                })));
    }

    private function newAgent(string $name): Actor
    {
        $values = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: $name);
        $agent = $this->dispatch(new CreateAgentCommand($this->accountId(), $values));

        return $this->app->make(ActorResolver::class)->actorOf($agent->actorId);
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
