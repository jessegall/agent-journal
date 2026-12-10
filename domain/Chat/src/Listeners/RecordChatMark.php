<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Deprecated\Bus\Attributes\Listeners\Durable;
use App\Deprecated\Bus\Contracts\Events\DurableListener;
use App\Deprecated\Skills\Events\SkillRead;
use App\Deprecated\States\Contracts\Events\RecordedChange;
use Domain\Chat\Commands\UpdateChatMark\UpdateChatMarkCommand;
use Domain\Chat\Events\RunPresentationChanged;
use Domain\Chat\Listeners\Marks\ProcessMarkFactory;
use Domain\Chat\Listeners\Marks\SkillReadMarkFactory;
use Domain\Chat\Support\Marks\ChatMarkRegistry;
use Generator;
use Illuminate\Contracts\Container\Container;

/**
 * A committed change Chat registered a mark for, delivered durably: its factory makes the mark, and each change it
 * brings is shown in the chat it names. A change no registration covers is never written for it.
 *
 * @deprecated
 */
#[Durable('chat.mark', 1)]
final readonly class RecordChatMark implements DurableListener
{
    public function __construct(private ChatMarkRegistry $marks, private Container $container) {}

    /**
     * Chat's editorial choice of the recorded changes it marks: each event class or group against its mark's factory.
     */
    public static function registerMarks(ChatMarkRegistry $marks): void
    {
        $marks->register(SkillRead::class, SkillReadMarkFactory::class);
        $marks->register(RunPresentationChanged::class, ProcessMarkFactory::class);
    }

    /**
     * A change with no address has no chat to show it, so it is never written for this listener.
     */
    public function accepts(RecordedChange $event): bool
    {
        return $event->origin->address !== null && $this->marks->factoryFor($event::class) !== null;
    }

    /**
     * @return Generator<int, UpdateChatMarkCommand, mixed, void>
     */
    public function handle(RecordedChange $event): Generator
    {
        $factoryClass = $this->marks->factoryFor($event::class);

        if ($factoryClass === null) {
            return;
        }

        foreach ($this->container->make($factoryClass)->make($event)->changes() as $change) {
            yield new UpdateChatMarkCommand($change);
        }
    }
}
