<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Frontend;

use App\Engine\Options\Option;
use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\VueAttribute;
use Tests\Architecture\Support\VueElement;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\SourceEdit;
use Tools\Refactoring\PHP\Support\Vue\VueFile;
use Tools\Refactoring\PHP\Support\Vue\VueTree;

/**
 * Moves each condition and loop of a template from the element it stands on to a template around that element. What a
 * Transition shows keeps its condition, as a Transition needs the element itself.
 */
final class TemplateConditionWriter extends RefactorTool
{
    /**
     * The attributes that say whether, or how many times, an element is drawn.
     */
    private const array CONDITIONS = ['v-if', 'v-else-if', 'v-else', 'v-for'];

    /**
     * The components that need the element they show directly inside them.
     */
    private const array TRANSITIONS = ['Transition', 'TransitionGroup'];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->wrapElements(...)];
    }

    /**
     * Wraps the elements of every component.
     */
    private function wrapElements(CodebaseTree $tree): void
    {
        $files = VueTree::of($tree);

        foreach ($files->paths() as $path) {
            $code = $files->codeOf($path);

            foreach (Option::fromValue(new VueFile($path, $code)->template()) as $template) {
                $edits = self::editsInside($template);

                foreach (array_reverse($edits) as $edit) {
                    $code = $edit->appliedTo($code);
                }

                if ($edits !== []) {
                    $files->write($path, $code);
                }
            }
        }
    }

    /**
     * The edits of every element inside this one, in the order of the file.
     *
     * @param  VueElement  $parent
     * @return list<SourceEdit>
     */
    private static function editsInside(VueElement $parent): array
    {
        $edits = [];

        foreach ($parent->elements() as $element) {
            $moved = self::movedOf($element, $parent);
            $inside = self::editsInside($element);

            array_push($edits, ...($moved === [] ? $inside : self::wrappedWith($element, $moved, $inside)));
        }

        return $edits;
    }

    /**
     * The attributes that move to the template: the condition or loop, and the key of a loop.
     *
     * @param  VueElement  $element
     * @param  VueElement  $parent
     * @return list<VueAttribute>
     */
    private static function movedOf(VueElement $element, VueElement $parent): array
    {
        if ($element->isTemplate() || in_array($parent->tag, self::TRANSITIONS, true)) {
            return [];
        }

        $names = $element->attribute('v-for') === null ? self::CONDITIONS : [...self::CONDITIONS, ':key'];

        $moved = array_filter(
            $element->attributes,
            static fn (VueAttribute $attribute): bool => in_array($attribute->name, $names, true),
        );

        return array_values($moved);
    }

    /**
     * The edits that put the element in a template with the attributes.
     *
     * @param  VueElement  $element
     * @param  list<VueAttribute>  $moved
     * @param  list<SourceEdit>  $inside  the edits of what stands in the element
     * @return list<SourceEdit>
     */
    private static function wrappedWith(VueElement $element, array $moved, array $inside): array
    {
        $written = array_map(static fn (VueAttribute $attribute): string => $attribute->written(), $moved);
        $opening = SourceEdit::inserting($element->start, '<template '.implode(' ', $written).'>');
        $closing = SourceEdit::inserting($element->end, '</template>');

        $removals = array_map(
            static fn (VueAttribute $attribute): SourceEdit => SourceEdit::removing($attribute->start - 1, $attribute->end),
            $moved,
        );

        return [$opening, ...$removals, ...$inside, $closing];
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'A condition, its other case and a loop with its key move to a template; one in a Transition stays.',
                        new TemplateConditionWriter(),
                        ['tests/Fixtures/RefactorTools/TemplateConditions/resources/js/components/list/NoteLines.vue'],
                    ),
                ];
            }
        };
    }
}
