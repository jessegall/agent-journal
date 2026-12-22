<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Stmt\Class_;

/**
 * Finds the items of a class's $attributes whose default is null, which Option::NONE says for an Option column.
 */
final class NullAttributeReader
{
    /**
     * The property that holds a model's column defaults.
     */
    private const string ATTRIBUTES = 'attributes';

    /**
     * Each item of the class's $attributes that holds null.
     *
     * @param  Class_  $class
     * @return list<ArrayItem>
     */
    public static function itemsOf(Class_ $class): array
    {
        $items = [];

        foreach ($class->getProperties() as $property) {
            foreach ($property->props as $declared) {
                $isAttributes = $declared->name->toString() === self::ATTRIBUTES
                    && $declared->default instanceof Array_;

                if ($isAttributes) {
                    array_push($items, ...self::nullItemsOf($declared->default));
                }
            }
        }

        return $items;
    }

    /**
     * The items of the array whose value is null.
     *
     * @param  Array_  $array
     * @return list<ArrayItem>
     */
    private static function nullItemsOf(Array_ $array): array
    {
        $items = [];

        foreach ($array->items as $item) {
            if ($item->value instanceof ConstFetch && $item->value->name->toLowerString() === 'null') {
                $items[] = $item;
            }
        }

        return $items;
    }
}
