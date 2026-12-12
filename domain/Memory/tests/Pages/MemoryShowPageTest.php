<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Http\Pages\MemoryShowPage;
use Domain\Memory\MemoryStore;
use Domain\Memory\Resources\MemoryResource;
use Inertia\Testing\AssertableInertia;

#[Tests(MemoryShowPage::class)]
final class MemoryShowPageTest extends EngineTestCase
{
    public function test_the_memory_shows_beside_the_list(): void
    {
        $memory = $this->memory();

        $this->get("/memories/{$memory->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('memories/Index')
            ->where('selectedKey', $memory->id)
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->where('reader.fields.1.value', '9')
            ->where('reader.body', 'Run only the domain tests.'));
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

        return $this->domain(MemoryStore::class)->create(CreateMemoryData::from([
            'text' => 'Run only the domain tests.',
            'weight' => 9,
        ]));
    }
}
