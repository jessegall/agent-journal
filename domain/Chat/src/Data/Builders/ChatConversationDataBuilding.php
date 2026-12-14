<?php

declare(strict_types=1);

namespace Domain\Chat\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use Domain\Chat\Data\ChatConversationData;
use PhpOption\Option;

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
        'firstUnreadKey',
        'panels',
        'reactions',
        'messageControls',
        'emptyText',
        'composerPlaceholder',
        'sendLabel',
        'markWhenLabel',
        'markSegmentsLabel',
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
     * The builder with the first unread key set.
     *
     * @param  Option<string>  $firstUnreadKey
     * @return self
     */
    public function firstUnreadKey(Option $firstUnreadKey): self
    {
        return $this->with('firstUnreadKey', $firstUnreadKey);
    }

    /**
     * The builder with the panels set.
     *
     * @param  array<mixed>  $panels
     * @return self
     */
    public function panels(array $panels): self
    {
        return $this->with('panels', $panels);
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
     * The builder with the mark when label set.
     *
     * @param  string  $markWhenLabel
     * @return self
     */
    public function markWhenLabel(string $markWhenLabel): self
    {
        return $this->with('markWhenLabel', $markWhenLabel);
    }

    /**
     * The builder with the mark segments label set.
     *
     * @param  string  $markSegmentsLabel
     * @return self
     */
    public function markSegmentsLabel(string $markSegmentsLabel): self
    {
        return $this->with('markSegmentsLabel', $markSegmentsLabel);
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
