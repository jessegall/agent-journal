<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Frontend;

use App\Engine\Options\Option;
use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\VueElement;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Exceptions\ArgumentMissing;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\SourceEdit;
use Tools\Refactoring\PHP\Support\Vue\VueFile;
use Tools\Refactoring\PHP\Support\Vue\VueFileRewriter;
use Tools\Refactoring\PHP\Support\Vue\VueTree;

/**
 * Replaces each use of a component with many looks by the component of its look: `split-component <Component> <prop>
 * <value>=<path>... default=<path>`, with the paths from the project's folder. A use whose look is worked out is left.
 */
final class ComponentSplitter extends RefactorTool implements ArgumentReceiver
{
    /**
     * The default.
     */
    private const string DEFAULT = 'default';

    // ----------[ Steps ]----------

    /**
     * @param  string  $component  the component with many looks
     * @param  string  $property  the prop that chooses the look
     * @param  array<string, string>  $paths  the file of the component of each look, and of the one without a choice
     */
    public function __construct(
        private readonly string $component,
        private readonly string $property,
        private readonly array $paths,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $paths = [];

        foreach (array_slice($arguments, 2) as $argument) {
            [$value, $path] = explode('=', $argument, 2);

            $paths[$value] = $path;
        }

        $componentMissing = ArgumentMissing::at(1, 'the component with many looks');
        $propertyMissing = ArgumentMissing::at(2, 'the prop that chooses the look');
        $component = Option::fromArraysValue($arguments, 0)->getOrThrow($componentMissing);
        $property = Option::fromArraysValue($arguments, 1)->getOrThrow($propertyMissing);

        return new self($component, $property, $paths);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->replaceUses(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function replaceUses(CodebaseTree $tree): void
    {
        $files = VueTree::of($tree);

        foreach ($files->paths() as $path) {
            $file = new VueFile($path, $files->codeOf($path));

            if ($file->importOf($this->component) !== null) {
                $this->replaceUsesIn($file, $files);
            }
        }
    }

    /**
     * @param  VueFile  $file
     * @param  VueTree  $files
     * @return void
     */
    private function replaceUsesIn(VueFile $file, VueTree $files): void
    {
        $edits = [];
        $paths = [];

        foreach ($file->template()?->withDescendants() ?? [] as $element) {
            if ($element->tag !== $this->component) {
                continue;
            }

            $path = $this->pathFor($element);

            if ($path === null) {
                echo "left, its {$this->property} is worked out or has no component: {$file->path}:{$element->line}\n";

                continue;
            }

            $paths[$path] = $path;

            array_push($edits, ...$this->editsOf($element, $file->code, basename($path, '.vue')));
        }

        if ($edits !== []) {
            $files->write($file->path, VueFileRewriter::rewritten($file, $edits, array_values($paths), [$this->component]));
        }
    }

    /**
     * The file of the component for the look the element names; none when it has none.
     */
    private function pathFor(VueElement $element): string|null
    {
        if ($element->attribute(":{$this->property}") !== null) {
            return null;
        }

        return $this->paths[$element->attribute($this->property)->value ?? self::DEFAULT] ?? null;
    }

    /**
     * The changes that give the element its new tag and take away the prop.
     *
     * @param  VueElement  $element
     * @param  string  $code
     * @param  string  $name
     * @return list<SourceEdit>
     */
    private function editsOf(VueElement $element, string $code, string $name): array
    {
        $length = strlen($element->tag);
        $edits = [SourceEdit::between($element->start + 1, $element->start + 1 + $length, $name)];
        $look = $element->attribute($this->property);

        if ($look !== null) {
            $before = substr($code, 0, $look->start);

            $edits[] = SourceEdit::removing(strlen(rtrim($before)), $look->end);
        }

        if ($element->openEnd !== $element->end) {
            $edits[] = SourceEdit::between($element->closeStart + 2, $element->closeStart + 2 + $length, $name);
        }

        return $edits;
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
                        'Each use gets the component of its look, one without a look the usual one, and a look worked out is left.',
                        new ComponentSplitter('Mark', 'tone', [
                            'good' => 'resources/js/components/feedback/GoodMark.vue',
                            'default' => 'resources/js/components/feedback/QuietMark.vue',
                        ]),
                        [
                            'tests/Fixtures/RefactorTools/SplitComponent/resources/js/components/list/MarkList.vue',
                        ],
                    ),
                ];
            }
        };
    }
}
