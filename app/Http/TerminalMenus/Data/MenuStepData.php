<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Data;

use App\Engine\Data\JournalData;

/**
 * One step of a row of steps: its name and how it stands, Waiting, Running, Done or Stopped, or the mark of the value
 * that holds it.
 */
final class MenuStepData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $state,
    ) {}

    /**
     * The step with the mark of the value that holds how it stands.
     */
    public static function of(string $label, string $state): self
    {
        return new self($label, $state);
    }
}
