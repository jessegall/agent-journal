<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One part of a release beside the one a project uses, such as its skills: what it gains and loses, in plain text.
 */
#[TypeScript]
final class PluginChangeData extends JournalData
{
    /**
     * @param  string  $label
     * @param  list<string>  $added
     * @param  list<string>  $removed
     * @param  Option<string>  $warning  why the change needs a second look
     */
    public function __construct(
        public readonly string $label,
        public readonly array $added,
        public readonly array $removed,
        public readonly Option $warning,
    ) {}

    /**
     * The same change with the warning when it applies.
     */
    public function warnedWhen(bool $applies, string $warning): self
    {
        return new self($this->label, $this->added, $this->removed, Option::when($applies, $warning));
    }

    /**
     * The change of one part under its label.
     */
    public static function of(string $label, ListChangeData $change): self
    {
        return self::from([
            'label' => $label,
            'added' => $change->added,
            'removed' => $change->removed,
        ]);
    }
}
