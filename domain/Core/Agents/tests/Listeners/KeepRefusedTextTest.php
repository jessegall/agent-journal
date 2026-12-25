<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Sessions\Contracts\RunTextLog;
use Domain\Core\Agents\Listeners\KeepRefusedText;
use Domain\Core\Agents\Tests\Support\ShowsTurnTexts;
use Illuminate\Support\Facades\Queue;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(KeepRefusedText::class)]
final class KeepRefusedTextTest extends EngineTestCase
{
    use ShowsTurnTexts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        $this->startTurn();
    }

    /**
     * @param  HookDecision  $decision
     * @param  list<string>  $staying
     */
    #[TestWith([HookDecision::Deny, ['The routes are ready.']])]
    #[TestWith([HookDecision::Neutral, []])]
    public function test_what_was_written_until_a_refused_stop_stays_once_the_agent_writes_on(
        HookDecision $decision,
        array $staying,
    ): void {
        $texts = $this->app->make(RunTextLog::class);

        $this->show('report', 0, 'The routes are ready.');
        $this->stop($decision);
        $this->show('answer', 0, 'I kept a memory.');
        $this->stop($decision);

        $this->assertSame($staying, $texts->stayingTextsOf($this->origin()));
    }
}
