<?php

declare(strict_types=1);

namespace Domain\Toolkits\Contracts;

use Domain\Toolkits\Dto\EntryCopy;
use Domain\Toolkits\Dto\EntryLink;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Exceptions\ToolkitRefused;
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

    /**
     * The type of entry the definition is of.
     */
    public function entryType(): EntryType;

    /**
     * The definition of a copy of the entry of one key under another key.
     *
     * @param  string  $fromKey
     * @param  EntryCopy  $copy
     * @return self
     *
     * @throws ToolkitRefused
     */
    public function copied(string $fromKey, EntryCopy $copy): self;

    /**
     * The command names the definition offers.
     *
     * @return list<string>
     */
    public function availablePrograms(): array;
}
