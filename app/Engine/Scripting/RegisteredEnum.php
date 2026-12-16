<?php

declare(strict_types=1);

namespace App\Engine\Scripting;

use App\Engine\Scripting\Contracts\ScriptEnum;
use BackedEnum;
use Override;
use UnitEnum;

/**
 * A fixed set of values a script may compare with, with the group its domain gives it: Journal, the domain's name, then
 * Enums.
 */
final readonly class RegisteredEnum extends GroupedName
{
    public function __construct(string $group, public ScriptEnum $enum)
    {
        parent::__construct($group);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return $this->enum::key();
    }

    /**
     * The value each case stands for, by its full name: a backed case's value, else its name.
     *
     * @return array<string, int|string>
     */
    public function values(): array
    {
        $values = [];

        foreach ($this->enum->enum()::cases() as $case) {
            $values["{$this->name()}.{$case->name}"] = self::valueOf($case);
        }

        return $values;
    }

    /**
     * The value a case stands for in a script.
     */
    private static function valueOf(UnitEnum $case): int|string
    {
        if ($case instanceof BackedEnum) {
            return $case->value;
        }

        return $case->name;
    }
}
