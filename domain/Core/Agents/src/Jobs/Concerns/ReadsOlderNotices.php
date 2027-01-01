<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs\Concerns;

use App\Engine\Options\None;

/**
 * Reads a notice that stood in line before an update, which names no source yet.
 */
trait ReadsOlderNotices
{
    /**
     * Fills in the job, without a source when it was written before there was one.
     *
     * @param  array<string, mixed>  $data
     */
    public function __unserialize(array $data): void
    {
        $values = [
            'source' => new None(),
            ...$data,
        ];

        foreach ($values as $name => $value) {
            $this->{$name} = $value;
        }
    }
}
