<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * An extension that is looked at for the first time.
 */
final class CreateExtensionData extends JournalDto
{
    /**
     * @param  string  $package
     * @param  string  $key
     * @param  string  $address
     * @param  string  $addedByActorId
     * @param  Option<string>  $title
     */
    public function __construct(
        public readonly string $package,
        public readonly string $key,
        public readonly string $address,
        public readonly string $addedByActorId,
        public readonly Option $title = new None(),
    ) {}
}
