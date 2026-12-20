<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Domains\Concerns\ComparesSelf;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;

/**
 * What ::from() gives a value of a Data class that was left out, when the value has no default of its own: none for an
 * Option, an empty list for a list and false for a switch.
 */
enum LeftOutValue
{
    use ComparesSelf;
    case None;
    case EmptyList;
    case Off;

    /**
     * The None classes of the engine and the library.
     */
    private const array NONE_CLASSES = ['App\Engine\Options\None', 'PhpOption\None'];

    /**
     * What the constructor value gets when it is left out; null for one that has to be given.
     */
    public static function ofParameter(Param $parameter): self|null
    {
        $type = $parameter->type;

        if ($type instanceof Identifier) {
            return match ($type->toLowerString()) {
                'array' => self::EmptyList,
                'bool' => self::Off,
                default => null,
            };
        }

        if (! $type instanceof Name) {
            return null;
        }

        return match (self::classNamed($type)) {
            'App\Engine\Options\Option' => self::None,
            'Illuminate\Support\Collection' => self::EmptyList,
            default => null,
        };
    }

    /**
     * The empty value the expression writes; null for any other value.
     */
    public static function writtenBy(Expr $value): self|null
    {
        $isNone = ($value instanceof New_ || $value instanceof StaticCall)
            && $value->class instanceof Name
            && in_array(self::classNamed($value->class), self::NONE_CLASSES, true);

        return match (true) {
            $isNone => self::None,
            $value instanceof Array_ && $value->items === [] => self::EmptyList,
            $value instanceof ConstFetch && $value->name->toLowerString() === 'false' => self::Off,
            default => null,
        };
    }

    /**
     * Whether the value given for the parameter is what it gets when it is left out, null for an Option included.
     */
    public static function isGivenFor(Param $parameter, Expr $value): bool
    {
        $empty = self::ofParameter($parameter);

        if ($empty === null) {
            return false;
        }

        $isNull = $value instanceof ConstFetch && $value->name->toLowerString() === 'null';
        $written = $isNull && $empty === self::None ? self::None : self::writtenBy($value);
        $default = $parameter->default;

        return $written === $empty && ($default === null || self::writtenBy($default) === $empty);
    }

    /**
     * The full name of the class the name stands for.
     */
    private static function classNamed(Name $name): string
    {
        return $name->getAttribute('resolvedName', $name)->toString();
    }
}
