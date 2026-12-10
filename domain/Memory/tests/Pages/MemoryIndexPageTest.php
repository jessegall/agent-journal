<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Http\Pages\MemoryIndexPage;
use Domain\Memory\MemoryDomain;
use Domain\Memory\Resources\MemoryResource;
use Inertia\Testing\AssertableInertia;

#[Tests(MemoryIndexPage::class)]
final class MemoryIndexPageTest extends EngineTestCase
{
    public function test_the_memories_show_newest_number_first(): void
    {
        $this->memory();
        $newest = $this->memory();

        $this->get('/memories')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('memories/Index')
            ->where('frame.title', 'Memories')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    private function memory(): MemoryResource
    {
        return $this->domain(MemoryDomain::class)->create($this->actor(), new CreateMemoryData('Run only the domain tests.', 9));
    }
}
