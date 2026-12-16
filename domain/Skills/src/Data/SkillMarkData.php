<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The body of a skill as an agent was given it, drawn as safe HTML in the dialog of its read mark.
 */
#[TypeScript]
final class SkillMarkData extends JournalData
{
    public function __construct(public readonly string $html) {}
}
