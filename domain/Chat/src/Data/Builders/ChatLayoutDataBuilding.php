<?php

declare(strict_types=1);

namespace Domain\Chat\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Http\ChildPages\Data\PagePanelData;
use Domain\Chat\Data\ChatLayoutData;
use Domain\Chat\Data\ChatPanelData;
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
        'tabsLabel',
        'listLabel',
        'listHref',
        'panel',
        'openPanel',
        'inputLabel',
        'outputLabel',
        'noOutputText',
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
     * The builder with the panel set.
     */
    public function panel(PagePanelData $panel): self
    {
        return $this->with('panel', $panel);
    }

    /**
     * The builder with the open panel set.
     *
     * @param  Option<ChatPanelData>  $openPanel
     * @return self
     */
    public function openPanel(Option $openPanel): self
    {
        return $this->with('openPanel', $openPanel);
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
