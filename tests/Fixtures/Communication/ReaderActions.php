<?php

declare(strict_types=1);

namespace Tests\Fixtures\Communication;

use App\Messages\Contracts\MessageReaderPolicy;
use App\Messages\Enums\ReaderAction;
use App\Models\Messages\Message;
use App\Support\ActorReference;

/**
 * A reader policy a test sets: each named actor's action, and one action for every other reader.
 */
final readonly class ReaderActions implements MessageReaderPolicy
{
    /**
     * @param  array<string, ReaderAction>  $actionsByActor  keyed by the actor's text
     */
    public function __construct(private ReaderAction $otherwise, private array $actionsByActor = []) {}

    public function actionFor(ActorReference $reader, Message $message): ReaderAction
    {
        return $this->actionsByActor[$reader->text()] ?? $this->otherwise;
    }
}
