<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Http\Pages\MemoryShowPage;
use Domain\Memory\MemoryApi;
use Domain\Memory\Resources\MemoryResource;
use Inertia\Testing\AssertableInertia;

#[PageTest(MemoryShowPage::class)]
final class MemoryShowPageTest extends EngineTestCase
{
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
            ->where('reader.menu.groups.0.items.0.label', __('memory.actions.edit'))
            ->where('reader.menu.groups.1.items.0.label', __('memory.actions.weight')));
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

        return $this->domain(MemoryApi::class)->create(CreateMemoryData::from([
            'text' => 'Run only the domain tests.',
            'weight' => 9,
        ]));
    }
}
