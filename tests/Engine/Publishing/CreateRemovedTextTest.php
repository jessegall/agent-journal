<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Publishing\Commands\CreateRemovedText\CreateRemovedTextCommand;
use App\Engine\Publishing\Models\RemovedText;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateRemovedTextCommand::class)]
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

    public function test_removing_the_same_key_twice_keeps_the_latest_actor_and_only_one_row(): void
    {
        $this->actor();
        $other = $this->newActor();
        $command = CreateRemovedTextCommand::ofKey('rules/one');
        $this->dispatch($command);
        $this->asActor($other, fn () => $this->dispatch(CreateRemovedTextCommand::ofKey('rules/one')));

        $removed = RemovedText::query()->sole();

        $this->assertSame('rules/one', $removed->key);
        $this->assertSame($other->actorId(), $removed->actor_id);
    }
}
