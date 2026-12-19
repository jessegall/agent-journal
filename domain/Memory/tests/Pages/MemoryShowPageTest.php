<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Http\Pages\MemoryShowPage;
use Domain\Memory\Resources\MemoryResource;
use Inertia\Testing\AssertableInertia;

#[PageTest(MemoryShowPage::class)]
final class MemoryShowPageTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_memory_shows_beside_the_list(): void
    {
        $memory = $this->memory();

        $this->get("/memories/{$memory->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $memory->id)
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->where('reader.title', $memory->text)
            ->where('reader.meta', __('memory.from_memory.with_meta', ['number' => $memory->number]))
            ->where('reader.fields.0.value', MemoryStatus::Active->label())
            ->where('reader.fields.1.value', '9')
            ->missing('reader.body')
            ->where('reader.menu.forms', []));
    }

    public function test_a_memory_an_agent_wrote_opens_that_agent(): void
    {
        $this->actor();

        $agentActor = $this->agentActor();
        $agent = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($agentActor->actorId()))->sole();

        $memory = $this->asActor(
            $agentActor,
            fn (): MemoryResource => $this->dispatch(
                new CreateMemoryCommand(CreateMemoryData::new(text: 'Run only the domain tests.', weight: 9)),
            ),
        );

        $groups = $this->get("/memories/{$memory->id}")->inertiaProps('reader.menu.groups');
        $items = array_merge(...array_column($groups, 'items'));
        $label = __('agents.addressed_record.open_label');
        $open = array_find($items, static fn (array $item): bool => $item['label'] === $label);

        $this->assertSame(route('agents.show', $agent->id), $open['action']['page']['href']);
    }

    public function test_an_unknown_memory_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/memories/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    private function memory(): MemoryResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateMemoryCommand(CreateMemoryData::new(text: 'Run only the domain tests.', weight: 9)),
        );
    }
}
