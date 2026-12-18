<?php

declare(strict_types=1);

namespace Tests\Engine\Domains;

use App\Engine\Domains\OptionHasMany;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;

#[EngineTest(OptionHasMany::class)]
final class OptionHasManyTest extends EngineTestCase
{
    use RecordsNativeChildren;

    public function test_the_records_that_name_several_parents_in_an_optional_column_are_read_at_once(): void
    {
        $host = $this->host();
        $child = $this->startedChildOf($host, $this->runOf($host->actorId, 'claude'));

        $agents = Agent::query()->get()->load('children')->keyBy('id');

        $this->assertSame([$child->id], $agents[$host->id]->children->pluck('id')->all());
        $this->assertCount(0, $agents[$child->id]->children);
    }
}
