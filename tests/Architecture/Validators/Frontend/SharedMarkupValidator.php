<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\AlikeMarkupFinder;
use Tests\Architecture\Support\MarkupGroup;
use Tests\Architecture\Support\MarkupPiece;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Frontend\ComponentExtractor;

/**
 * Markup that stands in more than one place of the Vue templates, in two files or twice in one, and so belongs in one
 * component: an element with at least one other in it, alike in four of every five of its styling classes. Each group is one
 * finding with all its places.
 *
 * @phpstan-import-type FileMarkup from AlikeMarkupFinder
 *
 * @extends CodeValidator<FileMarkup>
 */
final readonly class SharedMarkupValidator extends CodeValidator
{
    /**
     * The look.
     */
    private const string LOOK = 'same look';

    /**
     * The look class minimum.
     */
    private const int LOOK_CLASS_MINIMUM = 5;

    /**
     * The look file minimum.
     */
    private const int LOOK_FILE_MINIMUM = 3;

    /**
     * The parts of a path of code a generator writes.
     */
    private const array GENERATED = [
        '/generated/',
        '/actions/',
        '/routes/',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'shared-markup:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/AlikeMarkupFinder.php'),
            base_path('tests/Architecture/Support/MarkupPiece.php'),
            base_path('tests/Architecture/Support/StyleClassReader.php'),
            base_path('tests/Architecture/Support/VueAttribute.php'),
            base_path('tests/Architecture/Support/VueElement.php'),
            base_path('tests/Architecture/Support/VueTemplateReader.php'),
            base_path('tests/Architecture/Support/VueText.php'),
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
        if (array_any(self::GENERATED, static fn (string $folder): bool => str_contains($file->path, $folder))) {
            return [];
        }

        $path = substr($file->path, strlen(base_path()) + 1);

        return [
            AlikeMarkupFinder::markupOf($path, $file->code),
        ];
    }

    /**
     * Each group as "how it is alike: file:line + file:line: root element", the largest first, then each repeated class list.
     *
     * @param  array<string, list<FileMarkup>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $files = array_merge([], ...array_values($facts));

        return [
            ...array_map(self::findingOf(...), AlikeMarkupFinder::groupsOf($files)),
            ...self::repeatedClassLists($files),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Draw each shared piece with one component. See what php tools/refactor extract-components makes of them and which it '
            .'leaves, give better names with --list=<file>, then run it with --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ComponentExtractor();
    }

    /**
     * @param  MarkupGroup  $group
     * @return string
     */
    private static function findingOf(MarkupGroup $group): string
    {
        $locations = array_map(static fn (MarkupPiece $piece): string => $piece->location(), $group->pieces);

        return "{$group->likeness->value}: ".implode(' + ', $locations).": {$group->root()}";
    }

    /**
     * Each long class list that elements with nothing in them have in three files or more.
     *
     * @param  list<FileMarkup>  $files
     * @return list<string>
     */
    private static function repeatedClassLists(array $files): array
    {
        $locationsByClasses = [];

        foreach ($files as $file) {
            foreach ($file['elements'] as $element) {
                if ($element['size'] === 1 && count($element['fixed']) >= self::LOOK_CLASS_MINIMUM) {
                    $classes = implode('.', [$element['tag'], ...$element['fixed']]);

                    $locationsByClasses[$classes][$file['path']] ??= "{$file['path']}:{$element['line']}";
                }
            }
        }

        $findings = [];

        foreach ($locationsByClasses as $classes => $locations) {
            if (count($locations) >= self::LOOK_FILE_MINIMUM) {
                sort($locations);

                $findings[] = self::LOOK.': '.implode(' + ', $locations).": {$classes}";
            }
        }

        sort($findings);

        return $findings;
    }

    // ----------[ Tests ]----------

    /**
     * Copies are found by their classes and their elements, twice in one file too, and what the tool extracts is no longer
     * found.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * The extracted.
             */
            private const string EXTRACTED = 'tests/Fixtures/RefactorTools/ExtractComponents/OneFile/domain/Scripts/resources/js/components';

            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'copies are one group, a copy in another style is tied to them, and components beside each other are no copy',
                        [
                            'tests/Fixtures/SharedMarkup/NoteCard.vue',
                            'tests/Fixtures/SharedMarkup/TaskCard.vue',
                            'tests/Fixtures/SharedMarkup/Toolbar.vue',
                            'tests/Fixtures/SharedMarkup/WarningCard.vue',
                        ],
                        [
                            'same part: tests/Fixtures/SharedMarkup/NoteCard.vue:6 + tests/Fixtures/SharedMarkup/TaskCard.vue:6: article.border.border-line.p-4.rounded-card',
                            'same part in another style: tests/Fixtures/SharedMarkup/NoteCard.vue:6 + tests/Fixtures/SharedMarkup/WarningCard.vue:6: article.border.border-line.p-4.rounded-card',
                        ],
                    ),
                    new FixtureCase(
                        'the panel beside a chat and the one beside the script editor are one part, and so are two lines of one file',
                        [
                            'tests/Fixtures/SharedMarkup/Panels',
                        ],
                        [
                            'same part in another style: tests/Fixtures/SharedMarkup/Panels/ChatPageLayout.vue:130 + tests/Fixtures/SharedMarkup/Panels/ScriptReader.vue:326: BesidePanel',
                            'same part: tests/Fixtures/SharedMarkup/Panels/ScriptReader.vue:268 + tests/Fixtures/SharedMarkup/Panels/ScriptReader.vue:280: div.border-b.border-line.flex.flex-none.gap-3.items-center.px-4.py-2.text-small.text-text-2',
                        ],
                    ),
                    new FixtureCase(
                        'what the tool extracted is no longer found',
                        [
                            self::EXTRACTED.'/feedback/after',
                            self::EXTRACTED.'/reader/after',
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
