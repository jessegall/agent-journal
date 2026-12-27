<?php

declare(strict_types=1);

namespace App\Mcp\Data;

use App\Engine\Data\JournalData;

/**
 * What the tools of one owner give back, as their tests recorded it.
 */
final class ToolAnswersData extends JournalData
{
    /**
     * @param  array<string, array<string, mixed>>  $answers  the JSON Schema of each answer, by the name of the tool
     */
    public function __construct(public readonly array $answers) {}
}
