<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Wire;

use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\Cards\DockLink;
use JsonSerializable;

/**
 * One entry's card as the browser receives it: the wire version, the entry and the source, its header, the
 * page it opens and its root element. A card past its budget carries only its header.
 *
 * @deprecated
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
        public string $entryId,
        public DockIdentity $source,
        public array $header,
        public DockLink|null $open = null,
        public array|null $root = null,
    ) {
        $this->accessibleName = $header['title'];
    }

    public function jsonSerialize(): mixed
    {
        return [
            'version' => self::VERSION,
            'entryId' => $this->entryId,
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
