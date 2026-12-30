<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests\Concerns;

use App\Http\Requests\OptionalInput;

/**
 * Reads the keys of what the viewer opened from a partial visit.
 */
trait ReadsOpenedKeys
{
    /**
     * The edit keys included with the partial visit.
     *
     * @return list<string>
     */
    public function fileEditKeys(): array
    {
        return $this->keysIn('fileEdits');
    }

    /**
     * The keys of the terminal lines whose output the partial visit reads.
     *
     * @return list<string>
     */
    public function terminalOutputKeys(): array
    {
        return $this->keysIn('outputs');
    }

    /**
     * The keys the query names under the field, with commas between them.
     *
     * @param  string  $field
     * @return list<string>
     */
    private function keysIn(string $field): array
    {
        return OptionalInput::addressStringOf($this, $field)
            ->map(static fn (string $keys): array => explode(',', $keys))
            ->getOrElse([]);
    }
}
