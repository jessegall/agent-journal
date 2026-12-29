<?php

declare(strict_types=1);

namespace Domain\Chat\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use Domain\Chat\Data\ChatConversationData;

/**
 * Builds a ChatConversationData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class ChatConversationDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'key',
        'title',
        'emptyText',
        'composerPlaceholder',
        'sendLabel',
        'markDialog',
        'changeMessageHref',
    ];

    /**
     * The builder with the key set.
     *
     * @param  string  $key
     * @return self
     */
    public function key(string $key): self
    {
        return $this->with('key', $key);
    }

    /**
     * The builder with the title set.
     *
     * @param  string  $title
     * @return self
     */
    public function title(string $title): self
    {
        return $this->with('title', $title);
    }

    /**
     * The builder with the reactions set.
     *
     * @param  list<string>  $reactions
     * @return self
     */
    public function reactions(array $reactions): self
    {
        return $this->with('reactions', $reactions);
    }

    /**
     * The builder with the message controls set.
     *
     * @param  array<mixed>  $messageControls
     * @return self
     */
    public function messageControls(array $messageControls): self
    {
        return $this->with('messageControls', $messageControls);
    }

    /**
     * The builder with the empty text set.
     *
     * @param  string  $emptyText
     * @return self
     */
    public function emptyText(string $emptyText): self
    {
        return $this->with('emptyText', $emptyText);
    }

    /**
     * The builder with the composer placeholder set.
     *
     * @param  string  $composerPlaceholder
     * @return self
     */
    public function composerPlaceholder(string $composerPlaceholder): self
    {
        return $this->with('composerPlaceholder', $composerPlaceholder);
    }

    /**
     * The builder with the send label set.
     *
     * @param  string  $sendLabel
     * @return self
     */
    public function sendLabel(string $sendLabel): self
    {
        return $this->with('sendLabel', $sendLabel);
    }

    /**
     * The builder with the mark dialog set.
     *
     * @param  DialogReferenceData  $markDialog
     * @return self
     */
    public function markDialog(DialogReferenceData $markDialog): self
    {
        return $this->with('markDialog', $markDialog);
    }

    /**
     * The builder with the change message href set.
     *
     * @param  string  $changeMessageHref
     * @return self
     */
    public function changeMessageHref(string $changeMessageHref): self
    {
        return $this->with('changeMessageHref', $changeMessageHref);
    }

    /**
     * The builder with the may write set.
     *
     * @param  bool  $mayWrite
     * @return self
     */
    public function mayWrite(bool $mayWrite): self
    {
        return $this->with('mayWrite', $mayWrite);
    }

    /**
     * The builder with the unarchive set.
     *
     * @param  Option<PageActionData>|PageActionData  $unarchive
     * @return self
     */
    public function unarchive(mixed $unarchive): self
    {
        return $this->with('unarchive', $unarchive);
    }

    /**
     * The ChatConversationData of the values set; refused while a required value is missing.
     *
     * @return ChatConversationData
     *
     * @throws BuildIncomplete
     */
    public function build(): ChatConversationData
    {
        return $this->built(ChatConversationData::class, self::REQUIRED);
    }
}
