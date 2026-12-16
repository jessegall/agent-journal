<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageComponentData;
use Domain\Chat\Models\ChatMark;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * What one opened chat mark shows: its facts, or the component of the domain that wrote it with that domain's content,
 * an action to go on with, and whether what it stands for still runs.
 */
#[TypeScript]
final class MarkDialogData extends JournalData
{
    /**
     * @param  string  $id  the mark's id
     * @param  list<ChatMarkDetailData>  $facts
     * @param  Option<PageComponentData>  $component  the component that draws the content; none for facts alone
     * @param  Option<JournalData>  $content  what the component draws; none for facts alone
     * @param  Option<PageActionData>  $action
     * @param  bool  $isRunning
     * @param  string  $status  what became of what the mark stands for, in words; empty when it says nothing of that
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[DataCollectionOf(ChatMarkDetailData::class)]
        public readonly array $facts,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $component,
        #[TypeScriptType('mixed')]
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $content,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $action,
        public readonly bool $isRunning,
        public readonly string $status,
    ) {}

    /**
     * The mark opened as a list of facts.
     *
     * @param  ChatMark  $mark
     * @param  list<ChatMarkDetailData>  $facts
     * @return self
     */
    public static function facts(ChatMark $mark, array $facts): self
    {
        return new self(
            $mark->id,
            $facts,
            None::create(),
            None::create(),
            None::create(),
            false,
            '',
        );
    }

    /**
     * The mark opened as the content its domain's component draws, with an action to go on with when there is one.
     *
     * @param  ChatMark  $mark
     * @param  PageComponentData  $component
     * @param  JournalData  $content
     * @param  Option<PageActionData>  $action
     * @return self
     */
    public static function content(
        ChatMark $mark,
        PageComponentData $component,
        JournalData $content,
        Option $action,
    ): self {
        return new self(
            $mark->id,
            [],
            new Some($component),
            new Some($content),
            $action,
            false,
            '',
        );
    }

    /**
     * The mark opened as its summary alone, with the one line that says its content cannot be shown.
     */
    public static function unavailable(ChatMark $mark): self
    {
        $notice = ChatMarkDetailData::from([
            'label' => __('chat.mark_dialog.unavailable_label'),
            'value' => __('chat.mark_dialog.unavailable'),
        ]);

        return self::facts($mark, [$notice]);
    }

    /**
     * The same dialog, telling whether what it stands for still runs and what became of it.
     */
    public function withStatus(bool $isRunning, string $status): self
    {
        return clone ($this, ['isRunning' => $isRunning, 'status' => $status]);
    }

    /**
     * The same dialog with the mark's public facts above its own.
     *
     * @param  list<ChatMarkDetailData>  $public
     * @return self
     */
    public function withPublicFacts(array $public): self
    {
        $facts = [
            ...$public,
            ...$this->facts,
        ];

        return clone ($this, ['facts' => $facts]);
    }
}
