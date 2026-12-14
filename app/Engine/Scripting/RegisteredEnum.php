<?php

declare(strict_types=1);

namespace App\Engine\Scripting;

use App\Engine\Scripting\Contracts\RegisteredName;
use App\Engine\Scripting\Contracts\ScriptEnum;
use BackedEnum;
use Override;
use UnitEnum;

/**
 * A fixed set of values a script may compare with, with the group its domain gives it: Journal, the domain's name, then
 * Enums.
 */
final readonly class RegisteredEnum implements RegisteredName
{
    public function __construct(private string $group, public ScriptEnum $enum) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function group(): string
    {
        return $this->group;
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
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return "{$this->group}.{$this->key()}";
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
