<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Wire;

use Domain\Chat\Contracts\Docking\CardEncoder as CardEncoderContract;
use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Support\Cards\DockCard;
use Domain\Chat\Support\Cards\DockHeader;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\Cards\DockLink;

/**
 * Writes a card for the browser through the element map: its header, then each element as its mapped literal type, its key,
 * its fields and its children. A card past its node or byte budget keeps only its header.
 */
final readonly class CardEncoder implements CardEncoderContract
{
    public function __construct(private ElementMap $elements, private DestinationEncoder $destinations) {}

    public function encode(DockCard $card, string $entryId, DockIdentity $source): EncodedCard
    {
        $root = $this->node($card->root);
        $header = $this->header($card->header);

        if ($this->exceedsCardBudget($card, $root)) {
            return new EncodedCard($entryId, $source, $header);
        }

        $open = $this->open($card);

        return new EncodedCard($entryId, $source, $header, $open, $root);
    }

    /**
     * @return array{
     *     title: string,
     *     icon: string,
     *     value: string,
     *     state: array<string, mixed>|null,
     *     details: list<array<string, mixed>>,
     *     width: string,
     * }
     */
    private function header(DockHeader $header): array
    {
        return [
            'title' => $header->title,
            'value' => $header->value,
            'icon' => $header->icon->value,
            'state' => $this->stateOf($header),
            'details' => array_map($this->node(...), $header->details),
            'width' => $header->width->value,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function stateOf(DockHeader $header): array|null
    {
        if ($header->state === null) {
            return null;
        }

        return $this->node($header->state);
    }

    /**
     * @return array<string, mixed>
     */
    private function node(DockElement $element): array
    {
        $descriptor = $this->elements->descriptorOf($element);

        $node = [
            'type' => $descriptor->type->value,
            'key' => $element->key(),
        ];

        foreach ($descriptor->fields as $field) {
            $node[$field->name()] = $field->encode($element, $this->destinations);
        }

        if ($descriptor->type->isContainer()) {
            $node['children'] = array_map($this->node(...), $element->children());
        }

        return $node;
    }

    private function open(DockCard $card): DockLink|null
    {
        if ($card->open === null) {
            return null;
        }

        return $this->destinations->encode($card->open);
    }

    /** @param  array<array-key, mixed>  $root */
    private function exceedsCardBudget(\Domain\Chat\Support\Cards\DockCard $card, array $root): bool
    {
        return $card->isOverBudget || strlen((string) json_encode($root)) > DockCard::BYTE_LIMIT;
    }
}
