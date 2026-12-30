<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\States\Commands\KeepGivenText\KeepGivenTextCommand;
use App\Engine\States\GivenTextReader;
use App\Engine\States\Models\ActorFrame;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(KeepGivenTextCommand::class)]
final class KeepGivenTextTest extends EngineTestCase
{
    public function test_the_first_marked_text_makes_one_frame_that_takes_the_later_marks_in(): void
    {
        $actor = $this->actor();

        $this->assertSame(0, ActorFrame::query()->forTypes(['engine.given_text'])->count());

        $this->dispatch(new KeepGivenTextCommand($actor->actorId(), 'record:1', 'first'));
        $this->dispatch(new KeepGivenTextCommand($actor->actorId(), 'record:2', 'second'));
        $this->dispatch(new KeepGivenTextCommand($actor->actorId(), 'record:1', 'third'));

        $given = $this->app->make(GivenTextReader::class);

        $this->assertSame(1, ActorFrame::query()->forTypes(['engine.given_text'])->count());
        $this->assertSame('third', $given->markOf($actor, 'record:1')->getOrElse(''));
        $this->assertSame('second', $given->markOf($actor, 'record:2')->getOrElse(''));
    }
}
