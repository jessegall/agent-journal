<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use App\Engine\Data\JournalData;
use App\Http\Support\SafeMarkdown;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The body of a skill as an agent was given it, drawn as safe HTML in the dialog of its read mark.
 */
#[TypeScript]
final class SkillMarkData extends JournalData
{
    public function __construct(public readonly string $html) {}

    /**
     * The body that was read, as safe HTML.
     */
    public static function ofBody(string $body): self
    {
        return new self(SafeMarkdown::htmlOf($body));
    }
}
