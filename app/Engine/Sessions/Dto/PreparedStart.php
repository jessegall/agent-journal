<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * One allowed session start as the journal prepared it for delivery: the exact text of the hook reply, and whether the
 * start follows a compaction. It records what was prepared, never that the driver read it.
 */
final readonly class PreparedStart
{
    /**
     * @param  RunOrigin  $origin
     * @param  string  $hookId
     * @param  bool  $isAfterCompaction
     * @param  Option<string>  $hook  the reply's text exactly as it was sent; none when it held nothing
     */
    public function __construct(
        public RunOrigin $origin,
        public string $hookId,
        public bool $isAfterCompaction,
        public Option $hook = new None(),
    ) {}

    /**
     * What a conversation keeps of the start for its dialog.
     *
     * @return array{hook: string|null}
     */
    public function snapshot(): array
    {
        return ['hook' => $this->hook->getOrElse(null)];
    }
}
