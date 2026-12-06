<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChatMessage;

use App\Records\Contracts\AuthoredModel;
use App\Support\Time\Contracts\ServerClock;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Exceptions\ChatSourceRefused;
use Domain\Chat\Support\ChatEntryRecorder;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Finds the record by its alias in the morph map and records it in the inbox's chat.
 */
final readonly class CreateChatMessageHandler extends ChatCommandHandler
{
    public function __construct(private ServerClock $clock, private ChatEntryRecorder $entries) {}

    /**
     * @throws ChatSourceRefused
     */
    public function handle(CreateChatMessageCommand $command): string
    {
        $model = Relation::getMorphedModel(
            $command->source->type,
        ) ?? throw ChatSourceRefused::unknownType($command->source->type);

        $source = $model::query()->findOrFail($command->source->id);

        if (! $source instanceof AuthoredModel) {
            throw ChatSourceRefused::notAuthored($command->source->type);
        }

        return $this->entries->entryFor($command->chatId, $source, $command->type, $this->clock->now())->getKey();
    }
}
