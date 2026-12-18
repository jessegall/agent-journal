<?php

declare(strict_types=1);

namespace Tests\Engine\Domains;

use App\Engine\Domains\OptionBelongsTo;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;

#[EngineTest(OptionBelongsTo::class)]
final class OptionBelongsToTest extends EngineTestCase
{
    use RecordsNativeChildren;

    public function test_an_optional_link_is_read_one_by_one_and_for_several_records_at_once(): void
    {
        $host = $this->host();
        $child = $this->startedChildOf($host, $this->runOf($host->actorId, 'claude'));

        $agents = Agent::query()->get()->load('parent')->keyBy('id');

        $this->assertSame($host->id, $agents[$child->id]->parent?->id);
        $this->assertNull($agents[$host->id]->parent);
        $this->assertSame($host->id, $agents[$child->id]->findParent()->get()->id);
        $this->assertTrue($agents[$host->id]->findParent()->isEmpty());
    }
}
