<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Actions\ReaderActionAddress;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Http\Pages\MemoryIndexPage;
use Domain\Memory\MemoryApi;
use Domain\Memory\Resources\MemoryResource;
use Inertia\Testing\AssertableInertia;

#[PageTest(MemoryIndexPage::class)]
final class MemoryIndexPageTest extends EngineTestCase
{
    public function test_the_memories_show_newest_number_first(): void
    {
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
        $this->actor();

        return $this->domain(MemoryApi::class)->create(CreateMemoryData::from([
            'text' => 'Run only the domain tests.',
            'weight' => 9,
        ]));
    }

    public function test_the_page_and_its_empty_state_offer_its_new_action(): void
    {
        $this->actor();

        $this->get(route('memories.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('landing.ways.0.line', __('memory.landing.way_line'))
            ->where('frame.actions.primary.dialog', 'memories.create')
            ->where('frame.forms.0.url', ReaderActionAddress::withoutRecord(CreateMemoryCommand::class, ['weight' => 5])));
    }
}
