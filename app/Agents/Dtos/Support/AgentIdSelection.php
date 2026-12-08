<?php

declare(strict_types=1);

namespace App\Agents\Dtos\Support;

/**
 * The agents a caller asks for, by their ids.
 */
final readonly class AgentIdSelection
{
    /**
     * @param  list<string>  $ids
     */
    public function __construct(public array $ids) {}
}
