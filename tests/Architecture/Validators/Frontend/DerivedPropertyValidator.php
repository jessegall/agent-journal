<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DerivedProperty;
use Tests\Architecture\Support\VueElement;
use Tests\Architecture\Support\VueTemplateReader;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Frontend\DerivedPropertyMover;

/**
 * Finds a prop every use of a component works out from what the component is given too, so it can work it out itself.
 *
 * @phpstan-type ComponentUse array{child: string, derived: array<string, string>}
 *
 * @extends CodeValidator<ComponentUse>
 */
final readonly class DerivedPropertyValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'derived-properties:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/ComponentScript.php'),
            base_path('tests/Architecture/Support/DerivedProperty.php'),
            base_path('tests/Architecture/Support/ScriptSection.php'),
            base_path('tests/Architecture/Support/ScriptStatement.php'),
            base_path('tests/Architecture/Support/VueAttribute.php'),
            base_path('tests/Architecture/Support/VueElement.php'),
            base_path('tests/Architecture/Support/VueTemplateReader.php'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.vue',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('resources/js'),
            base_path('domain'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);
        $derived = [];

        foreach (DerivedProperty::in($file->code) as $property) {
            $sources = implode(' and ', $property->sources);

            $derived[$property->line][$property->property] = "{$path}:{$property->line}: {$property->child} can work out "
                ."{$property->property} from {$sources}";
        }

        $elements = VueTemplateReader::templateOf($file->code)?->withDescendants() ?? [];
        $components = array_filter($elements, static fn (VueElement $element): bool => $element->isComponent());

        return array_values(array_map(static fn (VueElement $element): array => [
            'child' => $element->tag,
            'derived' => $derived[$element->line] ?? [],
        ], $components));
    }

    /**
     * @param  array<string, list<ComponentUse>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $uses = [];

        foreach (array_merge([], ...array_values($facts)) as $use) {
            $uses[$use['child']][] = $use['derived'];
        }

        $findings = [];

        foreach ($uses as $derived) {
            $everywhere = array_intersect_key(...[...$derived, $derived[0]]);

            foreach (array_keys($everywhere) as $property) {
                array_push($findings, ...array_column($derived, $property));
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Let the component work the value out itself. Move it with php tools/refactor derived-properties --apply; where the '
            .'parent needs it too, both call one function of a shared module';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new DerivedPropertyMover();
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a value made of what the child gets too is found, one made of something else is fine',
                        [
                            'tests/Fixtures/DerivedProperties/NotePage.vue',
                        ],
                        [
                            'tests/Fixtures/DerivedProperties/NotePage.vue:20: NoteText can work out isLong from note',
                        ],
                    ),
                ];
            }
        };
    }
}
