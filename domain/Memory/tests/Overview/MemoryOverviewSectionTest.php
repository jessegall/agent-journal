<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Overview;

use App\Engine\Domains\QueryLimit;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Memory\Overview\MemoryOverviewSection;
use Domain\Memory\Tests\Support\FillsMemories;
use Domain\Memory\Tests\Support\SeedsMemories;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MemoryOverviewSection::class)]
final class MemoryOverviewSectionTest extends EngineTestCase
{
    use FillsMemories;
    use SeedsAccounts;
    use SeedsMemories;

    public function test_an_agent_reads_its_permanent_memories_first_and_then_the_heaviest(): void
    {
        $agent = $this->agent();

        $this->remember($agent, 'A light one', 2);
        $this->remember($agent, 'A heavy one', 8);
        $this->rememberPermanently($agent, 'One that stays');

        $lines = $this->app->make(MemoryOverviewSection::class)->linesFor($agent);

        $this->assertCount(3, $lines);
        $this->assertStringContainsString('One that stays', $lines[0]);
        $this->assertStringContainsString('A heavy one', $lines[1]);
        $this->assertStringContainsString('A light one', $lines[2]);
    }

    public function test_an_agent_with_more_memories_than_one_query_gives_reads_each_of_them(): void
    {
        $agent = $this->agent();

        $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, true));
        $this->fillWithMemories($agent, QueryLimit::MOST_RECORDS + 1);

        $lines = $this->app->make(MemoryOverviewSection::class)->linesFor($agent);

        $this->assertCount(QueryLimit::MOST_RECORDS + 1, array_unique($lines));
    }
}
