<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Publishing\Commands\CreateRemovedText\CreateRemovedTextCommand;
use App\Engine\Publishing\Models\RemovedText;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;

#[CommandTest(CreateRemovedTextCommand::class)]
final class CreateRemovedTextTest extends EngineTestCase
{
    public function test_the_removal_is_kept_for_the_actor_who_removed_the_text(): void
    {
        $actor = $this->actor();

        $this->dispatch(CreateRemovedTextCommand::ofKey('rules/one'));

        $removed = RemovedText::query()->firstOrFail();

        $this->assertSame('rules/one', $removed->key);
        $this->assertSame($actor->actorId(), $removed->actor_id);
    }
}
