<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RecordActivityMark;

use App\Actors\ActorReference;
use App\Bus\Attributes\HandledBy;
use App\Support\Data\RecordIdentity;
use Domain\Chat\ChatCommand;
use Domain\Chat\Enums\ActivityMarkType;

/**
 * Marks in an agent's own chat something it did beside talking; only the chat domain's own listeners run it.
 *
 * @extends ChatCommand<RecordIdentity>
 */
#[HandledBy(RecordActivityMarkHandler::class)]
final readonly class RecordActivityMarkCommand extends ChatCommand
{
    public function __construct(public ActorReference $agent, public ActivityMarkType $type, public string $subject) {}
}
