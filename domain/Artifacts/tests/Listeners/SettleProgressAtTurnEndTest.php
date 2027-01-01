<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Listeners;

use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use Domain\Artifacts\Listeners\SettleProgressAtTurnEnd;
use Domain\Artifacts\Tests\Support\MarksScreens;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SettleProgressAtTurnEnd::class)]
final class SettleProgressAtTurnEndTest extends EngineTestCase
{
    use MarksScreens;
    use SeedsInbox;

    public function test_the_end_of_the_turn_takes_the_blur_away(): void
    {
        [$agent, $id] = $this->markedArtifact();
        $run = $this->workInRun($agent, $this->openInbox('Talk', [$agent])->id);

        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->assertFalse($this->isWorkedOn($id));
    }
}
