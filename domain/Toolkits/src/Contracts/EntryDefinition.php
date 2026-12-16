<?php

declare(strict_types=1);

namespace Domain\Toolkits\Contracts;

use Domain\Toolkits\Dto\EntryLink;
use Illuminate\Contracts\Support\Arrayable;

/**
 * The typed definition of a catalogue entry, which names the entries it needs.
 *
 * @extends Arrayable<string, mixed>
 */
interface EntryDefinition extends Arrayable
{
    /**
     * The entries this one needs, each with the type it must have, in the order its definition names them.
     *
     * @return list<EntryLink>
     */
    public function links(): array;
}
