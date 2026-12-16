<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

use Tests\Architecture\Support\VueAttribute;
use Tests\Architecture\Support\VueElement;

/**
 * Reads the comparisons with null and undefined in the conditions of a template. One on a number or a boolean is left out, as 0 and
 * false are values.
 */
final readonly class NullComparisonReader
{
    /**
     * The comparison.
     */
    private const string COMPARISON = '/(?<![\w$.)\]])((?:[A-Za-z_$][\w$]*)(?:(?:\?\.|!?\.)\w+)*) ([!=])== (?:null|undefined)\b/';

    /**
     * The conditions.
     */
    private const array CONDITIONS = [
        'v-if',
        'v-else-if',
    ];

    /**
     * The counted.
     */
    private const array COUNTED = [
        'number',
        'boolean',
        'bigint',
        'true',
        'false',
    ];

    public function __construct(private ScriptTypeReader $types) {}

    /**
     * @param  VueFile  $file
     * @return list<NullComparison>
     */
    public function comparisonsIn(VueFile $file): array
    {
        $template = $file->template();

        if ($template === null) {
            return [];
        }

        $script = new VueScript($file, $this->types);

        return $this->comparisonsUnder($template, $file, $script, new TemplateScope($script, $this->types, $file->path), []);
    }

    /**
     * @param  VueElement  $element
     * @param  VueFile  $file
     * @param  VueScript  $script
     * @param  TemplateScope  $template
     * @param  array<string, ScriptType|null>  $scope
     * @return list<NullComparison>
     */
    private function comparisonsUnder(VueElement $element, VueFile $file, VueScript $script, TemplateScope $template, array $scope): array
    {
        $found = [];

        foreach ($element->attributes as $attribute) {
            if (in_array($attribute->name, self::CONDITIONS, true)) {
                array_push($found, ...self::comparisonsOf($attribute, $element, $file, $script, $scope));
            }
        }

        $inner = [
            ...$scope,
            ...$template->namesGivenBy($element, $scope),
        ];

        foreach ($element->elements() as $child) {
            array_push($found, ...$this->comparisonsUnder($child, $file, $script, $template, $inner));
        }

        return $found;
    }

    /**
     * @param  VueAttribute  $attribute
     * @param  VueElement  $element
     * @param  VueFile  $file
     * @param  VueScript  $script
     * @param  array<string, ScriptType|null>  $scope
     * @return list<NullComparison>
     */
    private static function comparisonsOf(VueAttribute $attribute, VueElement $element, VueFile $file, VueScript $script, array $scope): array
    {
        $condition = (string) $attribute->value;
        $start = (int) strpos($file->code, $condition, $attribute->start + strlen($attribute->name));
        $found = [];

        preg_match_all(self::COMPARISON, $condition, $comparisons, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        foreach ($comparisons as [$written, $value, $operator]) {
            $type = $script->typeOf($value[0], array_filter($scope));

            if ($type !== null && self::isCounted($type)) {
                continue;
            }

            $short = $operator[0] === '!' ? $value[0] : "!{$value[0]}";

            $found[] = new NullComparison($start + $written[1], $element->line, $written[0], $type === null ? null : $short);
        }

        return $found;
    }

    /**
     * @param  ScriptType  $type
     * @return bool
     */
    private static function isCounted(ScriptType $type): bool
    {
        return array_intersect(ScriptText::split($type->present()->written, '|'), self::COUNTED) !== [];
    }
}
