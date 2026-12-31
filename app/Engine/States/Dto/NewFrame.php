<?php

declare(strict_types=1);

namespace App\Engine\States\Dto;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\Models\ActorFrame;

/**
 * What a frame that goes on a stack holds: the stored name of its state, the values of that and the frame it came from.
 */
final class NewFrame extends JournalDto
{
    /**
     * @param  string  $type
     * @param  array<string, mixed>  $data
     * @param  Option<ActorFrame>  $parent
     */
    public function __construct(
        public readonly string $type,
        #[KeyedByName('the name of each property of the state')]
        public readonly array $data = [],
        public readonly Option $parent = new None(),
    ) {}
}
