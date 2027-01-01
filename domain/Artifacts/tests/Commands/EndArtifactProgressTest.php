<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Artifacts\Commands\EndArtifactProgress\EndArtifactProgressCommand;
use Domain\Artifacts\Events\ArtifactProgressEnded;
use Domain\Artifacts\Tests\Support\MarksScreens;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EndArtifactProgressCommand::class)]
final class EndArtifactProgressTest extends EngineTestCase
{
    use MarksScreens;

    public function test_ending_the_mark_shows_the_screens_as_they_are_and_raises_it_once(): void
    {
        [, $id] = $this->markedArtifact();

        $this->recordEvents();

        $this->dispatch(new EndArtifactProgressCommand($id));
        $this->dispatch(new EndArtifactProgressCommand($id));

        $this->assertFalse($this->isWorkedOn($id));
        $this->assertRaisedTimes(ArtifactProgressEnded::class, 1);
    }

    public function test_the_end_of_an_earlier_version_leaves_the_mark_of_a_later_one(): void
    {
        [$agent, $id] = $this->markedArtifact();

        $this->publish($agent, $id, 1, [], inProgress: ['home']);
        $this->dispatch(new EndArtifactProgressCommand($id, new Some(1)));

        $this->assertTrue($this->isWorkedOn($id));
    }
}
