<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Chat\Enums\ChatEntryType;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What every entry of a chat has: its type, who wrote it, its words, its moment and its place. Each type of entry
 * extends it with the values only that type has.
 */
#[TypeScript]
abstract class ChatEntryData extends JournalData implements Contextual
{
    /**
     * Every type of entry, for the type a list of them has in TypeScript.
     */
    public const string ANY_ENTRY = ChatMessageEntryData::class
        .'|'.ChatMarkEntryData::class
        .'|'.AgentChangeEntryData::class
        .'|'.ChatCardEntryData::class
        .'|'.ChatMomentEntryData::class
        .'|'.AgentMessageEntryData::class
        .'|'.WorkMessageEntryData::class
        .'|'.BulkMessageEntryData::class;

    #[Computed]
    abstract public ChatEntryType $type { get; }

    /**
     * The entry's menu; none for an entry without one.
     *
     * @var Option<MenuReferenceData>
     */
    #[Computed]
    public Option $contextMenu {
        get => new None();
    }

    /**
     * @param  string  $id
     * @param  string  $position  its place in the chat, a text that sorts as the entries do
     * @param  string  $actorId
     * @param  ChatAuthorData  $author
     * @param  string  $text
     * @param  string  $at
     * @param  bool  $isByViewer
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $position,
        #[Ulid]
        public readonly string $actorId,
        public readonly ChatAuthorData $author,
        public readonly string $text,
        public readonly string $at,
        public readonly bool $isByViewer = false,
    ) {}
}
