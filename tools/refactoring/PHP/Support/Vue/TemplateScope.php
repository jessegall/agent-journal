<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

use Tests\Architecture\Support\VueElement;

/**
 * Says which names an element of a template gives what stands in it.
 */
final readonly class TemplateScope
{
    /**
     * The item.
     */
    public const string ITEM = '/^\s*(.+?)\s+(?:in|of)\s+(.+)$/s';

    public function __construct(
        private VueScript $script,
        private ScriptTypeReader $types,
        private string $path,
    ) {}

    /**
     * The names an element gives what stands in it: the item of a list, or what a slot hands on, whose type nobody writes.
     *
     * @param  VueElement  $element
     * @param  array<string, ScriptType|null>  $scope  the names the elements around it give
     * @return array<string, ScriptType|null>
     */
    public function namesGivenBy(VueElement $element, array $scope): array
    {
        $names = [];

        foreach ($element->attributes as $attribute) {
            $isSlot = str_starts_with($attribute->name, '#') || str_starts_with($attribute->name, 'v-slot');

            if ($isSlot) {
                $names = [...$names, ...array_fill_keys(self::namesIn((string) $attribute->value), null)];
            }

            if ($attribute->name === 'v-for' && preg_match(self::ITEM, (string) $attribute->value, $match) === 1) {
                $itemNames = self::namesIn($match[1]);
                $isTakenApart = str_contains($match[1], '{');

                // The names an item is taken apart into have no type here: the list gives that of the whole item.
                $names = [
                    ...$names,
                    ...($isTakenApart
                        ? array_fill_keys($itemNames, null)
                        : $this->itemNames($itemNames, $match[2], $scope)),
                ];
            }
        }

        return $names;
    }

    /**
     * The type of the item, then that of its place in the list.
     *
     * @param  list<string>  $names
     * @param  string  $list
     * @param  array<string, ScriptType|null>  $scope
     * @return array<string, ScriptType|null>
     */
    private function itemNames(array $names, string $list, array $scope): array
    {
        $type = $this->script->typeOf($list, array_filter($scope));
        $position = new ScriptType('number', $this->path);

        return array_combine($names, array_slice([
            $type === null ? null : $this->types->itemOf($type),
            $position,
            $position,
        ], 0, count($names)));
    }

    /**
     * @param  string  $code
     * @return list<string>
     */
    private static function namesIn(string $code): array
    {
        preg_match_all('/[A-Za-z_$][\w$]*/', $code, $names);

        return $names[0];
    }
}
