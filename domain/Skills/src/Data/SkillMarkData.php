<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Support\SafeMarkdown;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The body of a skill as an agent was given it, drawn as safe HTML in the dialog of its read mark.
 */
#[TypeScript]
final class SkillMarkData extends JournalData
{
    /**
     * @param  string  $html
     * @param  Option<string>  $reason  why the skill was read; none for one the agent opened by itself
     */
    public function __construct(public readonly string $html, public readonly Option $reason = new None()) {}

    /**
     * The body that was read, as safe HTML, with why.
     *
     * @param  string  $body
     * @param  Option<string>  $reason
     * @return self
     */
    public static function ofBody(string $body, Option $reason = new None()): self
    {
        return new self(SafeMarkdown::htmlOf($body), $reason);
    }
}
