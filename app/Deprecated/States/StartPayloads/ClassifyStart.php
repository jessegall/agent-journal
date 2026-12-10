<?php

declare(strict_types=1);

namespace App\Deprecated\States\StartPayloads;

use App\Deprecated\States\Contracts\StartPayload;

/**
 * The programs no rule knows that an agent ran unclassified, which it must now put into a group.
 *
 * @deprecated
 */
final readonly class ClassifyStart implements StartPayload
{
    /**
     * @param  list<string>  $programs
     */
    public function __construct(public string $agentId, public array $programs) {}
}
