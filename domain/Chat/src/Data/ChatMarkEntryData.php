<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Dialogs\Enums\DialogHeight;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Chat\Enums\ChatEntryType;
use Domain\Chat\Http\Menus\MarkMenu;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A mark in a chat, as one quiet line: a step the agent took, or a line across the conversation.
 */
#[TypeScript]
final class ChatMarkEntryData extends ChatEntryData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".ChatEntryType::Mark->value."'")]
    public ChatEntryType $type {
        get => ChatEntryType::Mark;
    }

    /**
     * {@inheritDoc}
     *
     * @var Option<MenuReferenceData>
     */
    #[Computed]
    #[Override]
    public Option $contextMenu {
        get => new Some(MenuReferenceData::to(MarkMenu::class, $this->id));
    }

    /**
     * @param  string  $id
     * @param  string  $position
     * @param  string  $actorId
     * @param  ChatAuthorData  $author
     * @param  string  $text
     * @param  string  $at
     * @param  bool  $isByViewer
     * @param  Icon  $icon
     * @param  list<ChatMarkDetailData>  $details
     * @param  DialogHeight  $dialogHeight  how high its dialog opens
     * @param  bool  $isBoundary  whether it is a compaction, which stands across the conversation outside any group
     * @param  bool  $isRunning  whether it is a compaction that goes on
     * @param  bool  $isInline  whether it stands in the chat itself, outside the folded steps
     * @param  Option<string>  $href  the address of the record it opens beside the chat; none for one with a dialog
     * @param  Option<string>  $groupLine  the words for several of these lines after each other, with :count in them
     * @param  Option<string>  $panelHref  where a closed panel opens when it comes in; none for one that opens nothing
     * @param  Option<ChatSearchData>  $search  the results it shows of a search
     */
    public function __construct(
        string $id,
        string $position,
        string $actorId,
        ChatAuthorData $author,
        string $text,
        string $at,
        bool $isByViewer,
        public readonly Icon $icon,
        #[DataCollectionOf(ChatMarkDetailData::class)]
        public readonly array $details,
        public readonly DialogHeight $dialogHeight,
        public readonly bool $isBoundary,
        public readonly bool $isRunning,
        public readonly bool $isInline,
        public readonly Option $href,
        public readonly Option $groupLine,
        public readonly Option $panelHref,
        public readonly Option $search,
    ) {
        parent::__construct($id, $position, $actorId, $author, $text, $at, $isByViewer);
    }
}
