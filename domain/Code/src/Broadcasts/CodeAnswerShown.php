<?php

declare(strict_types=1);

namespace Domain\Code\Broadcasts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Live\BroadcastsAfterAnswer;
use App\Http\Live\LiveValueShown;
use App\Http\Live\SentToViewers;
use Domain\Code\Data\CodeAnswerData;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;

/**
 * The broadcast of one folder or file to the person who asked for it, whole when it fits, so an open editor asks nothing
 * more.
 */
final readonly class CodeAnswerShown implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;
    use SentToViewers;

    /**
     * @param  list<string>  $viewerIds
     * @param  string  $filesKey
     * @param  CodeAnswerData  $answer
     * @param  Option<string>  $readName
     */
    public function __construct(
        public array $viewerIds,
        public string $filesKey,
        public CodeAnswerData $answer,
        public Option $readName = new None(),
    ) {}

    /**
     * Whether the answer fits in a broadcast.
     */
    public function isWhole(): bool
    {
        $sent = json_encode($this->answer->toArray(), JSON_THROW_ON_ERROR);

        return strlen($sent) <= LiveValueShown::BYTES_LIMIT;
    }

    /**
     * The event name an open editor listens for.
     */
    public function broadcastAs(): string
    {
        return 'CodeAnswerShown';
    }

    /**
     * Whose files they are, the read, what was asked and the answer; without the answer when it is too big, and the page then fetches it.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'filesKey' => $this->filesKey,
            'read' => $this->readName->getOrElse(null),
            'type' => $this->answer->type->value,
            'path' => $this->answer->path,
            'answer' => $this->isWhole() ? $this->answer->toArray() : null,
        ];
    }
}
