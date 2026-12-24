<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Chat\Enums\ChatEntryType;
use Domain\Chat\Http\Menus\MarkMenu;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The line across a chat that says its agent goes on with another account, model or effort.
 */
#[TypeScript]
final class AgentChangeEntryData extends ChatEntryData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".ChatEntryType::AgentChange->value."'")]
    public ChatEntryType $type {
        get => ChatEntryType::AgentChange;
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
     * @param  AgentChangeData  $change
     */
    public function __construct(
        string $id,
        string $position,
        string $actorId,
        ChatAuthorData $author,
        string $text,
        string $at,
        public readonly AgentChangeData $change,
    ) {
        parent::__construct($id, $position, $actorId, $author, $text, $at);
    }
}
