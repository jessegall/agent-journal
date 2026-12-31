<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A skill as the page of a profile lists it: its id, its name and when to read it.
 */
#[TypeScript]
final class ProfileSkillData extends JournalData
{
    /**
     * @param  string  $value  the id of the skill
     * @param  string  $label
     * @param  Option<string>  $line  when to read it; none when nothing says so
     */
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly Option $line,
    ) {}
}
