<?php

declare(strict_types=1);

namespace App\Deprecated\States\StartPayloads;

use App\Deprecated\States\Contracts\StartPayload;

/**
 * The classified programs an agent may still write a reader for.
 *
 * @deprecated
 */
final readonly class ReaderStart implements StartPayload
{
    /**
     * @param  list<string>  $programs
     */
    public function __construct(public string $agentId, public array $programs) {}
}
