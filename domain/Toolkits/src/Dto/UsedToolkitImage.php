<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;

/**
 * A toolkit image in use on one driver.
 */
final class UsedToolkitImage extends JournalDto
{
    /**
     * @param  string  $imageId
     * @param  string  $name
     * @param  list<string>  $pins
     * @param  string  $providerKey
     */
    public function __construct(
        public readonly string $imageId,
        public readonly string $name,
        public readonly array $pins,
        public readonly string $providerKey,
    ) {}
}
