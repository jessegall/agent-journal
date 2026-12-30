<?php

declare(strict_types=1);

namespace Tests\Http\Spotlight;

use App\Http\Spotlight\Sources\ProcessSpotlight;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(ProcessSpotlight::class)]
final class ProcessSpotlightTest extends AgentContainerTestCase
{
    public function test_it_offers_to_stop_each_process_that_runs_in_the_background(): void
    {
        $this->workingAgent();

        $process = $this->startProcess();

        [$line] = $this->app->make(ProcessSpotlight::class)->items();
        [$stop] = $line->item->items;

        $this->assertSame(__('core.spotlight.stop_process'), $line->item->label);
        $this->assertStringContainsString($process->id, $stop->action->get()->page->href->get());
    }

    public function test_it_offers_nothing_while_no_process_runs(): void
    {
        $this->workingAgent();

        $this->assertSame([], $this->app->make(ProcessSpotlight::class)->items());
    }
}
