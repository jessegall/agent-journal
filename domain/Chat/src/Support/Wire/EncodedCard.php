<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Wire;

use Domain\Chat\Support\Cards\DockHeader;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\Cards\DockLink;
use JsonSerializable;

/**
 * One placement's card as the browser receives it: the wire version, the placement and the source, its header, the
 * page it opens and its root part. A card past its budget, or one whose parts cannot be written, carries only its
 * header.
 */
final readonly class EncodedCard implements JsonSerializable
{
    public const int VERSION = 1;

    public string $accessibleName;

    /**
     * @param  array{
     *     title: string,
     *     icon: string,
     *     state: array<string, mixed>|null,
     *     details: list<array<string, mixed>>,
     *     width: string,
     * }  $header
     * @param  array<string, mixed>|null  $root
     */
    public function __construct(
        public string $placementId,
        public DockIdentity $source,
        public array $header,
        public DockLink|null $open,
        public array|null $root,
    ) {
        $this->accessibleName = $header['title'];
    }

    /**
     * A card whose parts could not be written: its header alone, without a state or details.
     */
    public static function headerOnly(string $placementId, DockIdentity $source, DockHeader $header): self
    {
        $plainHeader = [
            'title' => $header->title,
            'value' => $header->value,
            'icon' => $header->icon->value,
            'state' => null,
            'details' => [],
            'width' => $header->width->value,
        ];

        return new self($placementId, $source, $plainHeader, null, null);
    }

    public function jsonSerialize(): mixed
    {
        return [
            'version' => self::VERSION,
            'placementId' => $this->placementId,
            'source' => [
                'type' => $this->source->type,
                'id' => $this->source->id,
            ],
            'accessibleName' => $this->accessibleName,
            'header' => $this->header,
            'open' => $this->open,
            'root' => $this->root,
        ];
    }
}
