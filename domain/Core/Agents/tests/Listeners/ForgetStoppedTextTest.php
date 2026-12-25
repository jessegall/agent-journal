<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Contracts\RunTextLog;
use Domain\Core\Agents\Listeners\ForgetStoppedText;
use Domain\Core\Agents\Tests\Support\ShowsTurnTexts;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(ForgetStoppedText::class)]
final class ForgetStoppedTextTest extends EngineTestCase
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

    public function test_what_a_stopped_run_wrote_until_its_driver_was_gone_stays_as_its_message(): void
    {
        $this->show('story', 0, 'Once upon a time.');
        $this->dispatch(new StopDriverRunCommand($this->runId));
        $this->show('story', 1, ' There was a lamp.');

        $this->assertSame([], $this->bodies());

        $this->dispatch(new EndDriverRunCommand($this->runId));

        $this->assertSame(['Once upon a time. There was a lamp.'], $this->bodies());
        $this->assertSame([], $this->app->make(RunTextLog::class)->textsOf($this->origin()));
    }

    public function test_a_run_that_ends_by_itself_keeps_its_texts_for_who_writes_them(): void
    {
        $this->show('story', 0, 'Once upon a time.');
        $this->dispatch(new EndDriverRunCommand($this->runId));

        $this->assertSame([], $this->bodies());
        $this->assertSame(['Once upon a time.'], $this->app->make(RunTextLog::class)->textsOf($this->origin()));
    }
}
