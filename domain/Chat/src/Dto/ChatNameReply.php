<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Drivers\DisposableAgents\Reply;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The name a disposable agent gives a chat.
 */
final class ChatNameReply extends Reply
{
    /**
     * How many characters a name may take.
     */
    private const int LENGTH_LIMIT = 40;

    public function __construct(
        #[Max(self::LENGTH_LIMIT)]
        public readonly string $name,
    ) {}

    /**
     * The start of the message's first line as the name, or the name of its first file when it has no words.
     */
    public static function ofFirstWords(MessageContract $message): self
    {
        $text = Str::trim($message->body);

        foreach ($message->attachedUploads()->take(1) as $upload) {
            $text = Option::fromValue($text)->getOrElse($upload->name);
        }

        $firstLine = Str::before($text, "\n");
        $name = Str::limit($firstLine, self::LENGTH_LIMIT, '…', preserveWords: true);

        return new self($name);
    }
}
