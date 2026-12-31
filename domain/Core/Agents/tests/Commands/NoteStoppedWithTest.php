<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use Domain\Core\Agents\Commands\NoteStoppedWith\NoteStoppedWithCommand;
use Domain\Core\Agents\Tests\Support\StopsFamilies;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoteStoppedWithCommand::class)]
final class NoteStoppedWithTest extends EngineTestCase
{
    use StopsFamilies;

    public function test_each_level_goes_on_with_the_one_above_and_an_earlier_note_stays(): void
    {
        $this->actor();

        [$parent, $child] = $this->assignedFamily();
        $grandchild = $this->childOf($child);
        $other = $this->childOf($parent);

        $this->dispatch(new NoteStoppedWithCommand($child->actorId(), [$grandchild->actorId()]));
        $this->dispatch(new NoteStoppedWithCommand(
            $parent->actorId(),
            [$child->actorId(), $grandchild->actorId(), $other->actorId()],
        ));

        $this->assertSame(
            [$parent->actorId(), $child->actorId(), $parent->actorId()],
            [$this->stoppedWith($child), $this->stoppedWith($grandchild), $this->stoppedWith($other)],
        );
    }
}
