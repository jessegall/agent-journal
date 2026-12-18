<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Options\Some;
use App\Engine\Sessions\TurnCollector;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;

#[EngineTest(TurnCollector::class)]
final class TurnCollectorTest extends EngineTestCase
{
    public function test_a_completed_turn_without_a_word_has_no_reply(): void
    {
        $collector = new TurnCollector();

        $collector->output(new DriverOutput(DriverOutputType::TurnCompleted, new Some(' ')));

        $this->assertTrue($collector->reply()->isEmpty());
    }

    public function test_the_tokens_of_a_turn_add_up(): void
    {
        $collector = new TurnCollector();

        $collector->addTokens(1200);
        $collector->addTokens(34);

        $this->assertSame(1234, $collector->usedTokens);
    }

    public function test_a_failed_turn_has_no_reply(): void
    {
        $collector = new TurnCollector();

        $collector->output(new DriverOutput(DriverOutputType::TurnFailed, new Some('Interrupted')));

        $this->assertTrue($collector->reply()->isEmpty());
    }
}
