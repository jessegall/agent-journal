<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Hand-drawn markup two components share, which belongs in one library part: the same part, the same part in another
 * style, the same part with an optional piece, or one long class list three components repeat. A component keeps its
 * hand-drawn pieces and long class lists; sharesOf judges them across components.
 *
 * @extends CodeValidator<array{path: string, pieces: list<array{tag: string, root: string,
 *     shape: list<string>, look: list<string>, drawn: int}>, looks: list<string>}>
 */
final readonly class SharedMarkupValidator extends CodeValidator
{
    public const string SAME = 'same part';

    public const string STYLED = 'same part in another style';

    public const string OPTIONAL = 'same part with an optional piece';

    public const string LOOK = 'same look';

    private const int LOOK_CLASS_MINIMUM = 5;

    private const int LOOK_FILE_MINIMUM = 3;

    /**
     * The share of classed elements two pieces must have in common to be the same part.
     */
    private const float SAME_LIKENESS = 0.85;

    /**
     * The share of element tags two pieces must have in common to have one shape.
     */
    private const float SHAPE_LIKENESS = 0.9;

    /**
     * The share of classes two pieces of one shape must still share to be one part in two styles, not two parts.
     */
    private const float STYLED_LOOK_MINIMUM = 0.35;

    /**
     * The share of the smaller piece the larger must hold, and the least the smaller may be of the larger.
     */
    private const float HELD_SHARE = 0.9;

    private const float HELD_SIZE_MINIMUM = 0.6;

    private const int DRAWN_ELEMENT_MINIMUM = 2;

    private const int PIECE_ELEMENT_LIMIT = 40;

    private const string TAG = '/<(\/?)([A-Za-z][\w.-]*)((?:[^>"\']|"[^"]*"|\'[^\']*\')*?)(\/?)>/s';

    private const string STATIC_CLASS = '/(?<![:\w-])class="([^"]*)"/';

    /**
     * Folders whose files are the library itself or generated, never judged.
     */
    private const array SKIPPED = ['/resources/js/components/', '/resources/js/layouts/', '/generated/', '/actions/', '/routes/'];

    private const array VOID = ['br', 'hr', 'img', 'input', 'meta', 'link', 'source', 'col', 'wbr', 'path', 'circle'];

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'shared-markup:1';
    }

    #[Override]
    public function fileNames(): array
    {
        return ['*.vue'];
    }

    #[Override]
    public function paths(): array
    {
        return [base_path('resources/js'), base_path('domain')];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);

        if (self::isSkipped($path)) {
            return [];
        }

        $template = self::templateOf($file->code);

        return [[
            'path' => $path,
            'pieces' => self::piecesOf($template),
            'looks' => self::longClassListsOf($template),
        ]];
    }

    #[Override]
    public function validate(array $facts): array
    {
        return self::sharesOf($facts);
    }

    #[Override]
    public function message(): string
    {
        return 'Move each shared piece into one @components part and use it in both places.';
    }

    /**
     * Each shared piece, as "kind: first.vue + second.vue: root element", paths from the project, sorted.
     *
     * @param  array<string, list<array{path: string, pieces: list<array{tag: string, root: string,
     *     shape: list<string>, look: list<string>, drawn: int}>, looks: list<string>}>>  $facts
     * @return list<string>
     */
    public static function sharesOf(array $facts): array
    {
        $components = array_merge([], ...array_values($facts));
        usort($components, fn (array $one, array $other) => $one['path'] <=> $other['path']);
        $pieces = [];
        $styles = [];

        foreach ($components as $component) {
            foreach ($component['pieces'] as $piece) {
                $pieces[] = ['path' => $component['path'], ...$piece];
            }

            foreach ($component['looks'] as $look) {
                $styles[$look][$component['path']] = true;
            }
        }

        $shared = [...self::sharedAmong($pieces), ...self::repeatedStyles($styles)];
        sort($shared);

        return array_values(array_unique($shared));
    }

    /**
     * Each element of the template whose piece holds enough hand-drawn markup to be a part: its root tag, its root
     * token, the tags of its elements, each class of its plain elements as tag.class, and how many are drawn by hand.
     *
     * @return list<array{tag: string, root: string, shape: list<string>, look: list<string>, drawn: int}>
     */
    private static function piecesOf(string $template): array
    {
        self::regexMatchAll(self::TAG, $template, $tags, PREG_SET_ORDER);
        $open = [];
        $pieces = [];

        foreach ($tags as $tag) {
            [, $closing, $name, $attributes, $selfClosing] = $tag;

            if ($closing === '') {
                $token = self::tokenOf($name, $attributes);
                $styles = self::isPlain($name) ? self::stylesOf($name, $attributes) : [];

                foreach (array_keys($open) as $location) {
                    $open[$location]['shape'][] = $name;
                    $open[$location]['look'] = [...$open[$location]['look'], ...$styles];
                    $open[$location]['drawn'] += $styles === [] ? 0 : 1;
                }

                if ($selfClosing === '' && ! in_array(strtolower($name), self::VOID, true) && $name !== 'template') {
                    $drawn = $styles === [] ? 0 : 1;
                    $open[] = ['tag' => $name, 'root' => $token, 'shape' => [$name], 'look' => $styles, 'drawn' => $drawn];
                }

                continue;
            }

            $piece = array_pop($open);

            if ($piece !== null && self::isPiece($piece)) {
                $pieces[] = $piece;
            }
        }

        return $pieces;
    }

    /**
     * @param  array{tag: string, root: string, shape: list<string>, look: list<string>, drawn: int}  $piece
     * @return bool
     */
    private static function isPiece(array $piece): bool
    {
        return $piece['drawn'] >= self::DRAWN_ELEMENT_MINIMUM && count($piece['shape']) <= self::PIECE_ELEMENT_LIMIT;
    }

    /**
     * Each static class of a plain element as tag.class, such as div.flex; none for an element without classes.
     *
     * @return list<string>
     */
    private static function stylesOf(string $name, string $attributes): array
    {
        return array_map(fn (string $class) => "{$name}.{$class}", self::classesOf($attributes));
    }

    private static function isPlain(string $name): bool
    {
        return $name === strtolower($name) && ! str_contains($name, '-');
    }

    /**
     * An element as its tag and its static classes in order, such as div.flex.gap-2.
     */
    private static function tokenOf(string $name, string $attributes): string
    {
        return $name.implode('', array_map(fn (string $class) => ".{$class}", self::classesOf($attributes)));
    }

    /**
     * @return list<string>
     */
    private static function classesOf(string $attributes): array
    {
        if (self::regexMatch(self::STATIC_CLASS, $attributes, $match) !== 1) {
            return [];
        }

        $classes = array_values(array_filter(self::regexSplit('/\s+/', trim($match[1]))));
        sort($classes);

        return $classes;
    }

    /**
     * Every pair of pieces from two files with the same root tag and the kind of sharing it shows, each pair of
     * files named once, by its widest shared piece.
     *
     * @param  list<array{path: string, tag: string, root: string, shape: list<string>, look: list<string>, drawn: int}>  $pieces
     * @return list<string>
     */
    private static function sharedAmong(array $pieces): array
    {
        $byTag = [];

        foreach ($pieces as $piece) {
            $byTag[$piece['tag']][] = $piece;
        }

        $found = [];

        foreach ($byTag as $sameTag) {
            $count = count($sameTag);

            for ($first = 0; $first < $count; $first++) {
                for ($second = $first + 1; $second < $count; $second++) {
                    $one = $sameTag[$first];
                    $other = $sameTag[$second];
                    $type = $one['path'] === $other['path'] ? null : self::typeOf($one, $other);

                    if ($type !== null) {
                        $paths = [$one['path'], $other['path']];
                        sort($paths);
                        $size = max(count($one['shape']), count($other['shape']));
                        $found[] = ['pair' => implode(' + ', $paths), 'size' => $size, 'line' => "{$type}: %s: {$one['root']}"];
                    }
                }
            }
        }

        usort($found, fn (array $one, array $other) => $other['size'] <=> $one['size']);
        $named = [];

        foreach ($found as $share) {
            $named[$share['pair']] ??= sprintf($share['line'], $share['pair']);
        }

        return array_values($named);
    }

    /**
     * @param  array{shape: list<string>, look: list<string>}  $one
     * @param  array{shape: list<string>, look: list<string>}  $other
     * @return string|null
     */
    private static function typeOf(array $one, array $other): string|null
    {
        $look = self::likeness($one['look'], $other['look']);
        $shape = self::likeness($one['shape'], $other['shape']);

        if ($look >= self::SAME_LIKENESS) {
            return self::SAME;
        }

        if ($shape >= self::SHAPE_LIKENESS && $look >= self::STYLED_LOOK_MINIMUM) {
            return self::STYLED;
        }

        return self::isHeld($one['look'], $other['look']) ? self::OPTIONAL : null;
    }

    /**
     * Every class list on one element long enough to be a part's whole look, as its token.
     *
     * @return list<string>
     */
    private static function longClassListsOf(string $template): array
    {
        self::regexMatchAll(self::TAG, $template, $tags, PREG_SET_ORDER);
        $styles = [];

        foreach ($tags as $tag) {
            if ($tag[1] === '' && count(self::classesOf($tag[3])) >= self::LOOK_CLASS_MINIMUM) {
                $styles[] = self::tokenOf($tag[2], $tag[3]);
            }
        }

        return $styles;
    }

    /**
     * Looks three files or more put on the same element.
     *
     * @param  array<string, array<string, true>>  $styles
     * @return list<string>
     */
    private static function repeatedStyles(array $styles): array
    {
        $shared = [];

        foreach ($styles as $look => $files) {
            if (count($files) >= self::LOOK_FILE_MINIMUM) {
                $paths = implode(' + ', array_keys($files));
                $shared[] = self::LOOK.": {$paths}: {$look}";
            }
        }

        return $shared;
    }

    /**
     * The share of tokens two pieces have in common, counting each token as often as it appears.
     *
     * @param  list<string>  $one
     * @param  list<string>  $other
     * @return float
     */
    private static function likeness(array $one, array $other): float
    {
        return self::commonCount($one, $other) / max(count($one), count($other), 1);
    }

    /**
     * Whether the larger piece holds nearly all of the smaller one, and the smaller is no mere fragment of it.
     *
     * @param  list<string>  $one
     * @param  list<string>  $other
     * @return bool
     */
    private static function isHeld(array $one, array $other): bool
    {
        $smaller = min(count($one), count($other));
        $larger = max(count($one), count($other), 1);

        return $smaller / $larger >= self::HELD_SIZE_MINIMUM
            && self::commonCount($one, $other) / max($smaller, 1) >= self::HELD_SHARE;
    }

    /**
     * @param  list<string>  $one
     * @param  list<string>  $other
     * @return int
     */
    private static function commonCount(array $one, array $other): int
    {
        $remainingCounts = array_count_values($other);
        $common = 0;

        foreach (array_count_values($one) as $token => $count) {
            $common += min($count, $remainingCounts[$token] ?? 0);
        }

        return $common;
    }

    private static function templateOf(string $source): string
    {
        $start = strpos($source, '<template');
        $end = strrpos($source, '</template>');

        return $start === false || $end === false ? '' : substr($source, $start, $end - $start);
    }

    private static function isSkipped(string $path): bool
    {
        foreach (self::SKIPPED as $folder) {
            if (str_contains("/{$path}", $folder)) {
                return true;
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * Hand-drawn markup that two components share is one library part. It fails on every place it finds.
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
                return [new FixtureCase('copies another style and library composition are notified apart', ['tests/Fixtures/SharedMarkup', 'tests/Fixtures/SharedMarkup/NoteCard.vue', 'tests/Fixtures/SharedMarkup/TaskCard.vue', 'tests/Fixtures/SharedMarkup/WarningCard.vue'], ['same part in another style: tests/Fixtures/SharedMarkup/NoteCard.vue + tests/Fixtures/SharedMarkup/WarningCard.vue: article.border.border-line.p-4.rounded-card', 'same part in another style: tests/Fixtures/SharedMarkup/TaskCard.vue + tests/Fixtures/SharedMarkup/WarningCard.vue: article.border.border-line.p-4.rounded-card', 'same part: tests/Fixtures/SharedMarkup/NoteCard.vue + tests/Fixtures/SharedMarkup/TaskCard.vue: article.border.border-line.p-4.rounded-card'])];
            }

            private const string EXTRACT_THEM = 'Move each shared piece into one @components part and use it in both places.';

            public function test_copies_another_style_and_library_composition_are_notified_apart(): void
            {
                $found = $this->sharesIn([base_path('tests/Fixtures/SharedMarkup')]);

                $card = 'article.border.border-line.p-4.rounded-card';
                $note = 'tests/Fixtures/SharedMarkup/NoteCard.vue';
                $task = 'tests/Fixtures/SharedMarkup/TaskCard.vue';
                $warning = 'tests/Fixtures/SharedMarkup/WarningCard.vue';

                $actual = array_map(self::shareOf(...), $found);
                $this->assertSame(
                    [
                        [SharedMarkupValidator::STYLED, [$note, $warning], $card],
                        [SharedMarkupValidator::STYLED, [$task, $warning], $card],
                        [SharedMarkupValidator::SAME, [$note, $task], $card],
                    ],
                    $actual,
                );
            }

            public function test_no_hand_drawn_markup_is_shared(): void
            {
                $this->assertSame([], $this->shares(), self::EXTRACT_THEM);
            }

            /**
             * @return list<string>
             */
            private function shares(): array
            {
                $root = base_path();
                $domains = DomainFileReader::pathsMatching($root.'/domain/*/resources/js');

                return $this->sharesIn([$root.'/resources/js', ...$domains]);
            }

            /**
             * The shared pieces of the components under the folders.
             *
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function sharesIn(array $folders): array
            {
                return SharedMarkupValidator::sharesOf(CodeValidatorRegistry::findingsByFile(SharedMarkupValidator::class, $folders));
            }

            /**
             * A finding's kind of share, the files that share the markup and the markup's root.
             *
             * @return array{string, list<string>, string}
             */
            private static function shareOf(string $finding): array
            {
                [$type, $pair, $root] = explode(': ', $finding, 3);

                return [$type, explode(' + ', $pair), $root];
            }
        };
    }
}
