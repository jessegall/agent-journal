<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Http\Data\PageActionData;
use Domain\Chat\Resources\ChatMarkResource;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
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
     * @param  Option<string>  $status  what became of what the mark stands for, in words; none when it says nothing of that
     * @param  list<WebPageData>  $webPages  the pages a search on the web found
     * @param  Option<string>  $input  everything the tool of the mark was given, as JSON text; none for another mark
     * @param  Option<string>  $output  everything the tool answered, as JSON text; none while it has not finished
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[DataCollectionOf(ChatMarkDetailData::class)]
        public readonly array $facts,
        public readonly Option $component,
        #[TypeScriptType('mixed')]
        public readonly Option $content,
        public readonly Option $action,
        public readonly bool $isRunning,
        public readonly Option $status = new None(),
        #[DataCollectionOf(WebPageData::class)]
        public readonly array $webPages = [],
        public readonly Option $input = new None(),
        public readonly Option $output = new None(),
    ) {}

    /**
     * The mark opened as a list of facts, each a label and its value.
     *
     * @param  ChatMarkResource  $mark
     * @param  array<string, string>  $facts  each value by its label
     * @return self
     */
    public static function facts(ChatMarkResource $mark, array $facts): self
    {
        return new self(
            $mark->id,
            ChatMarkDetailData::listOf($facts),
            None::create(),
            None::create(),
            None::create(),
            false,
        );
    }

    /**
     * The mark opened as the content its domain's component draws, with an action to go on with when there is one.
     *
     * @param  ChatMarkResource  $mark
     * @param  PageComponentData  $component
     * @param  JournalData  $content
     * @param  Option<PageActionData>  $action
     * @return self
     */
    public static function content(
        ChatMarkResource $mark,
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
        );
    }

    /**
     * The mark opened as its summary alone, with the one line that says its content cannot be shown.
     */
    public static function unavailable(ChatMarkResource $mark): self
    {
        $label = __('chat.mark_dialog.unavailable_label');
        $notice = __('chat.mark_dialog.unavailable');

        return self::facts($mark, [$label => $notice]);
    }

    /**
     * The same dialog, telling whether what it stands for still runs and what became of it.
     */
    public function withStatus(bool $isRunning, string $status): self
    {
        return clone ($this, [
            'isRunning' => $isRunning,
            'status' => new Some($status),
        ]);
    }

    /**
     * The same dialog with the mark's public facts above its own.
     *
     * @param  list<ChatMarkDetailData>  $public
     * @return self
     */
    public function withPublicFacts(array $public): self
    {
        $facts = [...$public, ...$this->facts];

        return clone ($this, ['facts' => $facts]);
    }

    /**
     * The same dialog with what the tool of the mark was given and answered, why it was refused, and the pages on the web
     * it found.
     */
    public function withToolCall(DriverRunToolCall $call): self
    {
        $webPages = array_values(WebPageData::collect($call->webPages));

        $reason = $call->request->refusal
            ->map(static fn (string $words): array => [__('chat.mark_dialog.reason_label') => $words])
            ->getOrElse([]);

        return clone ($this, [
            'facts' => [...$this->facts, ...ChatMarkDetailData::listOf($reason)],
            'webPages' => $webPages,
            'input' => Option::when($call->hasInput(), static fn (): string => $call->input),
            'output' => $call->output,
        ]);
    }
}
