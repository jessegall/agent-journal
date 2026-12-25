<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Contracts\RunTextLog;
use Domain\Core\Agents\Listeners\KeepTextBeforePrompt;
use Domain\Core\Agents\Tests\Support\ShowsTurnTexts;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(KeepTextBeforePrompt::class)]
final class KeepTextBeforePromptTest extends EngineTestCase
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

    public function test_the_text_of_a_stopped_turn_is_written_before_the_next_one_which_stays_whole(): void
    {
        $this->show('story', 0, 'Once upon a time.');
        $this->dispatch(new StopDriverRunCommand($this->runId));

        $this->travel(2)->seconds();
        $this->prompt();
        $this->assertSame(['Once upon a time.'], $this->bodies());

        $this->show('answer', 0, 'It is done.');
        $this->writeStoppedText();

        $this->assertSame(['Once upon a time.'], $this->bodies());
        $this->assertSame(['It is done.'], $this->app->make(RunTextLog::class)->textsOf($this->origin()));
    }

    public function test_a_prompt_after_a_turn_nobody_stopped_writes_nothing(): void
    {
        $this->show('story', 0, 'Once upon a time.');
        $this->prompt();

        $this->assertSame([], $this->bodies());
    }
}
