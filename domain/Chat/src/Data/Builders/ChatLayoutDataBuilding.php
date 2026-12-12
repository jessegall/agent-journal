<?php

declare(strict_types=1);

namespace Domain\Chat\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use Domain\Chat\Data\ChatLayoutData;
use PhpOption\Option;

/**
 * Builds a ChatLayoutData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class ChatLayoutDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'title',
        'tabs',
        'currentKey',
        'firstUnreadKey',
        'tabsLabel',
        'listLabel',
        'listHref',
        'emptyText',
        'composerPlaceholder',
        'sendLabel',
        'panels',
        'openPanelKey',
        'closePanelHref',
        'closePanelLabel',
        'inspectorLabel',
        'inputLabel',
        'outputLabel',
        'noOutputText',
        'markWhenLabel',
        'markSegmentsLabel',
        'reactions',
        'widthLabel',
        'newChatLabel',
        'newChatHref',
    ];

    /**
     * The builder with the title set.
     */
    public function title(string $title): self
    {
        return $this->with('title', $title);
    }

    /**
     * The builder with the tabs set.
     *
     * @param  array<mixed>  $tabs
     * @return self
     */
    public function tabs(array $tabs): self
    {
        return $this->with('tabs', $tabs);
    }

    /**
     * The builder with the current key set.
     */
    public function currentKey(string $currentKey): self
    {
        return $this->with('currentKey', $currentKey);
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
     * The builder with the tabs label set.
     */
    public function tabsLabel(string $tabsLabel): self
    {
        return $this->with('tabsLabel', $tabsLabel);
    }

    /**
     * The builder with the list label set.
     */
    public function listLabel(string $listLabel): self
    {
        return $this->with('listLabel', $listLabel);
    }

    /**
     * The builder with the list href set.
     */
    public function listHref(string $listHref): self
    {
        return $this->with('listHref', $listHref);
    }

    /**
     * The builder with the empty text set.
     */
    public function emptyText(string $emptyText): self
    {
        return $this->with('emptyText', $emptyText);
    }

    /**
     * The builder with the composer placeholder set.
     */
    public function composerPlaceholder(string $composerPlaceholder): self
    {
        return $this->with('composerPlaceholder', $composerPlaceholder);
    }

    /**
     * The builder with the send label set.
     */
    public function sendLabel(string $sendLabel): self
    {
        return $this->with('sendLabel', $sendLabel);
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
     * The builder with the open panel key set.
     *
     * @param  Option<string>  $openPanelKey
     * @return self
     */
    public function openPanelKey(Option $openPanelKey): self
    {
        return $this->with('openPanelKey', $openPanelKey);
    }

    /**
     * The builder with the close panel href set.
     */
    public function closePanelHref(string $closePanelHref): self
    {
        return $this->with('closePanelHref', $closePanelHref);
    }

    /**
     * The builder with the close panel label set.
     */
    public function closePanelLabel(string $closePanelLabel): self
    {
        return $this->with('closePanelLabel', $closePanelLabel);
    }

    /**
     * The builder with the inspector label set.
     */
    public function inspectorLabel(string $inspectorLabel): self
    {
        return $this->with('inspectorLabel', $inspectorLabel);
    }

    /**
     * The builder with the input label set.
     */
    public function inputLabel(string $inputLabel): self
    {
        return $this->with('inputLabel', $inputLabel);
    }

    /**
     * The builder with the output label set.
     */
    public function outputLabel(string $outputLabel): self
    {
        return $this->with('outputLabel', $outputLabel);
    }

    /**
     * The builder with the no output text set.
     */
    public function noOutputText(string $noOutputText): self
    {
        return $this->with('noOutputText', $noOutputText);
    }

    /**
     * The builder with the mark when label set.
     */
    public function markWhenLabel(string $markWhenLabel): self
    {
        return $this->with('markWhenLabel', $markWhenLabel);
    }

    /**
     * The builder with the mark segments label set.
     */
    public function markSegmentsLabel(string $markSegmentsLabel): self
    {
        return $this->with('markSegmentsLabel', $markSegmentsLabel);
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
     * The builder with the width label set.
     */
    public function widthLabel(string $widthLabel): self
    {
        return $this->with('widthLabel', $widthLabel);
    }

    /**
     * The builder with the new chat label set.
     */
    public function newChatLabel(string $newChatLabel): self
    {
        return $this->with('newChatLabel', $newChatLabel);
    }

    /**
     * The builder with the new chat href set.
     */
    public function newChatHref(string $newChatHref): self
    {
        return $this->with('newChatHref', $newChatHref);
    }

    /**
     * The ChatLayoutData of the values set; refused while a required value is missing.
     *
     * @return ChatLayoutData
     *
     * @throws BuildIncomplete
     */
    public function build(): ChatLayoutData
    {
        return $this->built(ChatLayoutData::class, self::REQUIRED);
    }
}
