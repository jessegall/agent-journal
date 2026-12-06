<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ShowProjectedTranscriptSource;

use App\Records\Contracts\AuthoredModel;
use App\Support\Time\Contracts\ServerClock;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Exceptions\ChatSourceRefused;
use Domain\Chat\Support\ChatEntryRecorder;
use Illuminate\Database\Eloquent\Relations\Relation;

final readonly class ShowProjectedTranscriptSourceHandler extends ChatCommandHandler
{
    public function __construct(private ServerClock $clock, private ChatEntryRecorder $entries) {}

    /**
     * Adds the row that shows the source, read without any viewer's scope since the projection admitted it; answers the
     * row's id.
     *
     * @throws ChatSourceRefused
     */
    public function handle(ShowProjectedTranscriptSourceCommand $command): string
    {
        $type = $command->source->type;
        $model = Relation::getMorphedModel($type) ?? throw ChatSourceRefused::unknownType($type);
        $source = $model::query()->withoutGlobalScopes()->findOrFail($command->source->id);

        if (! $source instanceof AuthoredModel) {
            throw ChatSourceRefused::notAuthored($type);
        }

        return $this->entries->entryFor($command->chatId, $source, $command->type, $this->clock->now())->getKey();
    }
}
