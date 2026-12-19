<?php

declare(strict_types=1);

namespace Domain\Autofill\Tests\Listeners;

use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Enums\DialogDraftStatus;
use Domain\Autofill\Listeners\UnfilledDraftRefuser;
use Domain\Autofill\Tests\Support\SeedsDrafts;

#[ListenerTest(UnfilledDraftRefuser::class)]
final class UnfilledDraftRefuserTest extends EngineTestCase
{
    use SeedsDrafts;

    public function test_a_run_that_ends_refuses_the_drafts_it_left_and_not_a_later_one(): void
    {
        $actor = $this->actor();
        $chatId = $this->chatIdOf($actor);
        $left = $this->draftIn($chatId);
        $elsewhere = $this->draftIn($this->chatIdOf($actor));

        $this->travel(1)->minutes();

        $run = $this->workInRun($actor, $chatId);

        $this->travel(1)->minutes();

        $later = $this->draftIn($chatId);

        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->assertDatabaseHas('drafts', [
            'id' => $left->id,
            'status' => DialogDraftStatus::Refused,
        ]);

        $this->assertDatabaseHas('drafts', [
            'id' => $elsewhere->id,
            'status' => DialogDraftStatus::Waiting,
        ]);

        $this->assertDatabaseHas('drafts', [
            'id' => $later->id,
            'status' => DialogDraftStatus::Waiting,
        ]);
    }
}
