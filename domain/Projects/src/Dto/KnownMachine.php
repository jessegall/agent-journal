<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What is known of a machine: what it is called, and the digest of the mark it made for itself.
 */
final class KnownMachine extends JournalDto
{
    /**
     * @param  Option<string>  $name
     * @param  Option<string>  $mark
     */
    public function __construct(
        public readonly Option $name = new None(),
        public readonly Option $mark = new None(),
    ) {}

    /**
     * Whether the two are one machine: by their marks when both have one, otherwise by their names.
     */
    public function isSameAs(self $other): bool
    {
        foreach ($this->mark as $mine) {
            foreach ($other->mark as $theirs) {
                return $mine === $theirs;
            }
        }

        return MachineName::areSame($this->name, $other->name);
    }
}
