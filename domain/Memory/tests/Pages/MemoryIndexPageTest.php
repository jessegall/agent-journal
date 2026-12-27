<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Pages;

use App\Engine\Domains\Navigation;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Http\Pages\MemoryIndexPage;
use Domain\Memory\MemoryDomain;
use Domain\Memory\Resources\MemoryResource;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MemoryIndexPage::class)]
final class MemoryIndexPageTest extends EngineTestCase
{
    public function test_the_memories_show_newest_number_first(): void
    {
        $this->actor();

        $this->memory();

        $newest = $this->memory();

        $this->get('/memories')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Memories')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    private function memory(): MemoryResource
    {
        return $this->dispatch(
            new CreateMemoryCommand(CreateMemoryData::new(text: 'Run only the domain tests.', weight: 9)),
        );
    }

    public function test_only_agents_write_memories_so_the_page_offers_no_new_one_and_no_menu_leads_to_it(): void
    {
        $this->actor();

        $this->get(route('memories.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('landing.ways', [])
            ->missing('frame.actions.primary')
            ->where('frame.forms', []));

        $this->assertEquals(Navigation::none(), new MemoryDomain()->navigation());
    }

    public function test_the_permanent_memories_stand_above_those_that_fade(): void
    {
        $this->actor();

        $permanent = $this->memory();
        $active = $this->memory();
        $promotion = UpdateMemoryData::new(status: MemoryStatus::Permanent);

        $this->dispatch(new UpdateMemoryCommand($permanent->id, $promotion));

        $this->get('/memories')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.key', $permanent->id)
            ->where('results.items.1.key', $active->id)
            ->where('results.sections', fn (Collection $sections): bool => $sections->pluck('total', 'key')->all() === [
                MemoryStatus::Permanent->value => 1,
                MemoryStatus::Active->value => 1,
            ]));
    }
}
