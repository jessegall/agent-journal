<?php

declare(strict_types=1);

namespace Tests\Engine\Health\Gauges;

use App\Engine\Health\Gauges\LeftCommandGauge;
use App\Engine\Shell\Dto\LeftCommand;
use App\Engine\Shell\LeftCommandLog;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LeftCommandGauge::class)]
final class LeftCommandGaugeTest extends EngineTestCase
{
    public function test_it_counts_what_was_left_in_containers_in_the_last_hour_with_its_agent_and_container(): void
    {
        $agent = $this->newActor();
        $log = $this->app->make(LeftCommandLog::class);

        $log->record($agent->actorId(), LeftCommand::fromText('container-b|5:old')->get());

        $this->travel(61)->minutes();

        for ($command = 0; $command < 11; $command++) {
            $log->record($agent->actorId(), LeftCommand::fromText('container-a|5:node')->get());
        }

        $reading = $this->app->make(LeftCommandGauge::class)->read()->get();

        $this->assertSame(11.0, $reading->value);
        $this->assertTrue($reading->isOverLimit());
        $this->assertSame(['node'], array_column($reading->causes, 'name'));
        $this->assertSame([$agent->name(), 'container-a'], array_column($reading->causes[0]->facts, 'value'));
    }
}
