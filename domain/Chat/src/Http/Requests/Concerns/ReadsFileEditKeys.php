<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests\Concerns;

/**
 * Reads the identifiers of file rows whose changes were requested.
 */
trait ReadsFileEditKeys
{
    /**
     * The edit keys included with the partial visit.
     *
     * @return list<string>
     */
    public function fileEditKeys(): array
    {
        $keys = $this->query('fileEdits');

        if (is_string($keys)) {
            return explode(',', $keys);
        }

        return [];
    }
}
