<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use Domain\Chat\Dto\PreviewLine;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an agent started doing, as a chat's status line shows it: the safe title of the tool or program, and a muted
 * subject beside it when one is safe to show.
 */
#[TypeScript]
final class ChatAgentActivityData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $actorId
     * @param  string  $title
     * @param  Option<string>  $subject  none when nothing beside the title is safe to show
     */
    public function __construct(
        public readonly string $key,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $title,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $subject,
    ) {}

    /**
     * The activity of the key that shows the safe line.
     */
    public static function ofLine(string $key, string $actorId, PreviewLine $line): self
    {
        return new self($key, $actorId, $line->title, $line->subject);
    }

    /**
     * The activity a cache entry kept as plain values, since the cache restores no objects.
     *
     * @param  array{key: string, actorId: string, title: string, subject: string|null}  $stored
     * @return self
     */
    public static function fromStored(array $stored): self
    {
        $subject = Option::fromValue($stored['subject']);

        return new self($stored['key'], $stored['actorId'], $stored['title'], $subject);
    }
}
