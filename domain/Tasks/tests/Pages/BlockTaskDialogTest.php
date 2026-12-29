<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Http\Data\DialogReferenceData;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Http\Dialogs\BlockTaskDialog;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BlockTaskDialog::class)]
final class BlockTaskDialogTest extends EngineTestCase
{
    use SeedsTasks;

    public function test_it_asks_for_why_what_and_when_with_what_is_waited_for_chosen(): void
    {
        $task = $this->task();
        $other = $this->task();
        $data = BlockTaskData::new('Needs the socket', ["task:{$other->id}"]);
        $this->dispatch(new BlockTaskCommand($task->id, $data));

        $dialog = DialogReferenceData::forRecord(BlockTaskDialog::class, $task->id);

        $this->assertDialog("/tasks/{$task->id}", $dialog, function (AssertableInertia $page) use ($other): void {
            $fields = collect($page->toArray()['props']['dialog']['fields'])->keyBy('name');

            $this->assertSame(['reason', 'waitsFor', 'until', 'check'], $fields->keys()->all());
            $this->assertSame('Needs the socket', $fields['reason']['value']);
            $this->assertSame(["task:{$other->id}"], $fields['waitsFor']['chosen']);
        });
    }
}
