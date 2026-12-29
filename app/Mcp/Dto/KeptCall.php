<?php

declare(strict_types=1);

namespace App\Mcp\Dto;

use App\Engine\Data\JournalDto;

/**
 * A call a tool asked about, as the agent made it.
 */
final class KeptCall extends JournalDto
{
    /**
     * @param  string  $tool  the name of the tool
     * @param  array<string, mixed>  $arguments
     */
    public function __construct(public readonly string $tool, public readonly array $arguments) {}
}
