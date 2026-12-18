<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\Option;

/**
 * The type of a value a script reads or writes.
 */
enum ScriptType: string
{
    use ComparesSelf;
    case Text = 'text';
    case Number = 'number';
    case YesNo = 'yes_no';
    case List = 'list';

    /**
     * The name of the type a writer of a script reads, such as yes or no.
     */
    public function label(): string
    {
        return match ($this) {
            self::Text => __('core.engine.scripting.enums.script_type.text'),
            self::Number => __('core.engine.scripting.enums.script_type.number'),
            self::YesNo => __('core.engine.scripting.enums.script_type.yes_no'),
            self::List => __('core.engine.scripting.enums.script_type.list'),
        };
    }

    /**
     * The type of a value as it stands in a script; none for a value of no type a script has.
     *
     * @param  mixed  $value
     * @return Option<self>
     */
    public static function ofValue(mixed $value): Option
    {
        $type = match (true) {
            is_string($value) => self::Text,
            is_int($value), is_float($value) => self::Number,
            is_bool($value) => self::YesNo,
            is_array($value) => self::List,
            default => null,
        };

        return Option::fromValue($type);
    }

    /**
     * The type of a PHP type a value class declares, such as string or int; none for one a script has no type for.
     *
     * @param  string  $declared
     * @return Option<self>
     */
    public static function ofDeclared(string $declared): Option
    {
        $type = match ($declared) {
            'string' => self::Text,
            'int', 'float' => self::Number,
            'bool' => self::YesNo,
            'array' => self::List,
            default => null,
        };

        return Option::fromValue($type);
    }
}
