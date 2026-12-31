<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use App\Http\Layouts\Settings\SettingsPageLayout;
use App\Http\Pages\Contracts\DomainSettingsBlock;
use Override;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\StyleClassReader;
use Tests\Architecture\Support\VueElement;
use Tests\Architecture\Support\VueTemplateReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a line, a side padding or a heading that a settings page draws itself, so none differs from the others. A page's
 * Vue files are those its settings page or settings block names, and those they import beside them. Each fact is
 * "class", "names", "imports" or "draws" with what it is about.
 *
 * @extends CodeValidator<string>
 */
final readonly class SettingsPageLookValidator extends CodeValidator
{
    private const string PAGE = 'resources/js/pages/settings/Index.vue';

    /**
     * The library, which holds the pieces a settings page is made of.
     */
    private const string LIBRARY = 'resources/js/components/';

    private const string RELATIVE_IMPORT = '~from\s+["\'](\.{1,2}/[^"\']+\.vue)["\']~';

    /**
     * What lays a page out. A control and a mark in a line of text, such as a button or an image, may have a look.
     */
    private const array LAID_OUT = [
        'article', 'aside', 'component', 'dd', 'div', 'dl', 'dt', 'fieldset', 'figure', 'footer', 'form', 'header', 'li',
        'main', 'nav', 'ol', 'p', 'section', 'table', 'tr', 'ul', 'Form', 'Link',
    ];

    private const array HEADINGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'];

    private const string LINE = '/^(?:border(?:-[tby])?|divide-y)(?:-(?:[1-9]\d*|\[.+\]))?$/';

    private const string SIDE_ROOM = '/^(?:p[xlrse]?-(?!0$|0\.0)|-m[xlrse]?-)/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'settings-page-look:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/StyleClassReader.php'),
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
        return ['*.php', '*.vue'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [base_path('app/Http'), base_path('resources/js'), base_path('domain')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);

        return str_ends_with($path, '.vue') ? self::vueFactsOf($path, $file->code) : self::classFactsOf($path, $file);
    }

    /**
     * What each Vue file of a settings page draws itself.
     *
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $byType = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            [$type, $subject, $value] = explode("\t", $fact);
            $byType[$type][$subject][] = $value;
        }

        $files = self::filesOfPages($byType['names'] ?? [], $byType['class'] ?? [], $byType['imports'] ?? []);
        $drawn = array_intersect_key($byType['draws'] ?? [], $files);
        $findings = array_merge([], ...array_values($drawn));

        sort($findings);

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A settings page draws no line, side padding or heading of its own: use the pieces of '
            .'resources/js/components/settings, such as SettingsSection, SettingsItem and SettingsContent.';
    }

    /**
     * The Vue files of all settings pages, as the keys: what they name, and what that imports beside itself.
     *
     * @param  array<string, list<string>>  $named  the Vue files each class names
     * @param  array<string, list<string>>  $bases  what each class extends and implements
     * @param  array<string, list<string>>  $imports  the Vue files each Vue file imports beside itself
     * @return array<string, true>
     */
    private static function filesOfPages(array $named, array $bases, array $imports): array
    {
        $isPage = static fn (string $class): bool => self::isSettingsPage($class, $bases);
        $pages = array_filter($named, $isPage, ARRAY_FILTER_USE_KEY);
        $waiting = [self::PAGE, ...array_merge([], ...array_values($pages))];
        $files = [];

        while (($file = array_pop($waiting)) !== null) {
            if (isset($files[$file]) || str_starts_with($file, self::LIBRARY)) {
                continue;
            }

            $files[$file] = true;
            $waiting = [...$waiting, ...($imports[$file] ?? [])];
        }

        return $files;
    }

    /**
     * Whether the class is a settings page or a block on one, itself or through a class it extends.
     *
     * @param  string  $class
     * @param  array<string, list<string>>  $bases
     * @return bool
     */
    private static function isSettingsPage(string $class, array $bases): bool
    {
        if (in_array($class, [SettingsPageLayout::class, DomainSettingsBlock::class], true)) {
            return true;
        }

        return array_any($bases[$class] ?? [], static fn (string $base): bool => self::isSettingsPage($base, $bases));
    }

    /**
     * What the classes of the file extend and implement, and the Vue files they name.
     *
     * @param  string  $path
     * @param  ParsedFile  $file
     * @return list<string>
     */
    private static function classFactsOf(string $path, ParsedFile $file): array
    {
        if (! str_contains($file->code, 'PageLayout') && ! str_contains($file->code, 'DomainSettingsBlock')) {
            return [];
        }

        $owner = str_starts_with($path, 'app/') ? '' : strstr($path, '/src/', true).'/';
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            foreach (array_filter([$class->extends, ...$class->implements]) as $base) {
                $facts[] = "class\t{$name}\t{$base->toString()}";
            }

            foreach (NodeIndex::findInstanceOf($class->stmts, StaticCall::class) as $call) {
                $component = self::componentNamedIn($call);

                if ($component !== null) {
                    $facts[] = "names\t{$name}\t{$owner}resources/js/{$component}.vue";
                }
            }
        }

        return $facts;
    }

    /**
     * The path in PageComponentData::ofPage(…, 'path'); null for any other call.
     */
    private static function componentNamedIn(StaticCall $call): string|null
    {
        if (! $call->class instanceof Name || $call->class->getLast() !== 'PageComponentData' || $call->isFirstClassCallable()) {
            return null;
        }

        $path = $call->getArgs()[1]->value ?? null;

        return $path instanceof String_ ? $path->value : null;
    }

    /**
     * The Vue files a Vue file imports beside itself, and what it draws.
     *
     * @param  string  $path
     * @param  string  $code
     * @return list<string>
     */
    private static function vueFactsOf(string $path, string $code): array
    {
        self::regexMatchAll(self::RELATIVE_IMPORT, $code, $imports);

        $facts = array_map(
            static fn (string $import): string => "imports\t{$path}\t".self::besideIt($path, $import),
            $imports[1],
        );

        $template = VueTemplateReader::templateOf($code);

        foreach ($template === null ? [] : self::elementsOnPage($template) as $element) {
            foreach (self::drawnBy($element) as $drawn) {
                $facts[] = "draws\t{$path}\t{$path}:{$element->line}: {$drawn}";
            }
        }

        return $facts;
    }

    /**
     * The path of a file imported relative to another.
     */
    private static function besideIt(string $path, string $import): string
    {
        $folders = explode('/', dirname($path));

        foreach (explode('/', $import) as $step) {
            match ($step) {
                '.' => null,
                '..' => array_pop($folders),
                default => $folders[] = $step,
            };
        }

        return implode('/', $folders);
    }

    /**
     * The element and what stands in it, without what stands in a dialog over the page.
     *
     * @param  VueElement  $element
     * @return list<VueElement>
     */
    private static function elementsOnPage(VueElement $element): array
    {
        if (str_ends_with($element->tag, 'Dialog')) {
            return [];
        }

        return [$element, ...array_merge([], ...array_map(self::elementsOnPage(...), $element->elements()))];
    }

    /**
     * The heading the element is, and the classes that give it a line or room at its sides.
     *
     * @param  VueElement  $element
     * @return list<string>
     */
    private static function drawnBy(VueElement $element): array
    {
        if (in_array($element->tag, self::HEADINGS, true)) {
            return ["<{$element->tag}>"];
        }

        if (! in_array($element->tag, self::LAID_OUT, true) && ! str_starts_with($element->tag, 'Settings')) {
            return [];
        }

        return array_values(array_filter(StyleClassReader::classesOf($element), self::isOwnLook(...)));
    }

    /**
     * Whether the class gives a line or room at the sides, whatever its conditions.
     */
    private static function isOwnLook(string $class): bool
    {
        $name = self::regexReplace('/^(?:(?:\[[^\]]*\]|[^:\[\]])+:)+/', '', $class);

        return self::regexMatch(self::LINE, $name) === 1 || self::regexMatch(self::SIDE_ROOM, $name) === 1;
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
                $folder = 'tests/Fixtures/SettingsPageLook/resources/js/components';

                return [
                    new FixtureCase(
                        'a line, side padding and a heading of its own are found on a page, a block and what they import',
                        ['tests/Fixtures/SettingsPageLook'],
                        [
                            "{$folder}/Boats.vue:10: px-6",
                            "{$folder}/Boats.vue:11: <h3>",
                            "{$folder}/BoatsBlock.vue:2: divide-y",
                            "{$folder}/parts/Boat.vue:2: hover:border-b",
                            "{$folder}/parts/Boat.vue:2: pl-4",
                        ],
                    ),
                ];
            }
        };
    }
}
