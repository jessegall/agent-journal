<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Messages\Models\Message;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One message of a delegated job, the brief first: who sent it, its words and when.
 */
#[TypeScript]
final class SubagentMessageData extends Resource
{
    public function __construct(
        public readonly string $id,
        public readonly string $senderId,
        public readonly string $body,
        public readonly CarbonImmutable|null $sentAt,
    ) {}

    public static function fromMessage(Message $message): self
    {
        return self::from([
            'id' => $message->id,
            'senderId' => $message->sender_id,
            'body' => $message->body,
            'sentAt' => $message->created_at,
        ]);
    }
}
