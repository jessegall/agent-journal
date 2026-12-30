<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Data\FirstMessageData;
use Domain\Chat\Enums\ChatStartAction;
use Illuminate\Http\UploadedFile;

/**
 * What recognises a request for a new chat when it is sent again: who asks, its key and what was chosen.
 */
final class ChatStartRequest extends JournalDto
{
    /**
     * @param  ChatStartAction  $action
     * @param  string  $keyDigest
     * @param  string  $inputDigest  the digest of all that was chosen for the chat, its message included
     */
    public function __construct(
        public readonly ChatStartAction $action,
        public readonly string $keyDigest,
        public readonly string $inputDigest,
    ) {}

    /**
     * The request of a user under this key.
     */
    public static function ofUser(string $key, CreateChatCommand $command): self
    {
        $input = [
            $command->accountId,
            $command->data->toArray(),
            [...$command->project],
            [...$command->machine],
            $command->choices,
            [...$command->message->map(self::textOf(...))],
        ];

        foreach ($command->workspace as $workspace) {
            $input[] = $workspace->isWorktree();
        }

        return new self(ChatStartAction::ByUser, self::digestOf([$key]), self::digestOf($input));
    }

    /**
     * The request of an agent under this key, in the chat with its user.
     */
    public static function ofAgent(string $key, StartChatCommand $command): self
    {
        $input = [$command->inboxId, $command->data->toArray()];

        return new self(ChatStartAction::ByAgent, self::digestOf([$key]), self::digestOf($input));
    }

    /**
     * The first message with the name and size of each of its files.
     *
     * @param  FirstMessageData  $message
     * @return array{string, list<array{string, int}>}
     */
    private static function textOf(FirstMessageData $message): array
    {
        $files = array_map(
            static fn (UploadedFile $file): array => [$file->getClientOriginalName(), (int) $file->getSize()],
            $message->files,
        );

        return [$message->body, $files];
    }

    /**
     * The digest of the values.
     *
     * @param  list<mixed>  $values
     * @return string
     */
    private static function digestOf(array $values): string
    {
        $text = json_encode($values, JSON_THROW_ON_ERROR);

        return hash('sha256', $text);
    }
}
