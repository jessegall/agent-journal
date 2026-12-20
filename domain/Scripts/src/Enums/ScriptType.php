<?php

declare(strict_types=1);

namespace Domain\Scripts\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\Option;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedParameter;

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
     * The type of each PHP type a script has one for.
     */
    private const array DECLARED = [
        'string' => self::Text,
        'int' => self::Number,
        'float' => self::Number,
        'bool' => self::YesNo,
        'array' => self::List,
    ];

    /**
     * The name of the type a writer of a script reads, such as yes or no.
     */
    public function label(): string
    {
        return match ($this) {
            self::Text => __('scripts.enums.script_type.text'),
            self::Number => __('scripts.enums.script_type.number'),
            self::YesNo => __('scripts.enums.script_type.yes_no'),
            self::List => __('scripts.enums.script_type.list'),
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
        return self::ofDeclared(get_debug_type($value));
    }

    /**
     * The type of a PHP type a value class declares, such as string or int; none for one a script has no type for.
     *
     * @param  string  $declared
     * @return Option<self>
     */
    public static function ofDeclared(string $declared): Option
    {
        return Option::fromArraysValue(self::DECLARED, $declared);
    }

    /**
     * The type the parameter of a values class declares; none for one a script has no type for.
     *
     * @param  ReflectedParameter  $parameter
     * @return Option<self>
     */
    public static function ofParameter(ReflectedParameter $parameter): Option
    {
        $named = $parameter->type()->filter(static fn (DeclaredType $type): bool => $type->isNamed());

        return $named->flatMap(static fn (DeclaredType $type): Option => self::ofDeclared($type->name()));
    }
}
