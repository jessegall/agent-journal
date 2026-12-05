<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Symfony\Component\Finder\Finder;

/**
 * The places a Vue template outside the kit draws a control of its own where the library has one: a raw form or
 * dialog element, or a role the kit's components already carry.
 */
final readonly class LibraryReuse
{
    /**
     * Each raw element and the library component to use in its place.
     */
    public const array ELEMENTS = [
        'button' => 'Button or IconButton',
        'input' => 'Input or Field',
        'textarea' => 'Textarea',
        'select' => 'ListBox or SegmentedControl',
        'dialog' => 'Dialog',
    ];

    /**
     * Each role and the library component that already carries it.
     */
    public const array ROLES = [
        'dialog' => 'Dialog',
        'alertdialog' => 'ConfirmAction',
        'menu' => 'Menu',
        'menuitem' => 'MenuItem',
        'menuitemcheckbox' => 'MenuItem',
        'menuitemradio' => 'MenuItem',
        'tab' => 'Tabs',
        'tablist' => 'Tabs',
        'tabpanel' => 'TabPanel',
        'listbox' => 'ListBox',
        'option' => 'ListBox',
        'switch' => 'Toggle',
        'radiogroup' => 'SegmentedControl',
        'radio' => 'SegmentedControl',
        'tooltip' => 'Tooltip',
        'meter' => 'Meter',
        'progressbar' => 'Meter',
    ];

    /**
     * An anchored floating surface drawn by hand, positioned and lifted the way the kit's Popover and Menu are, which
     * then lacks their outside press, Escape and focus return.
     */
    public const string FLOATING = 'floating';

    private const string FLOATING_CLASSES = '/\babsolute\b.*\bshadow-(?:pop|\(--shadow-pop\))|\bshadow-(?:pop|\(--shadow-pop\)).*\babsolute\b/';

    /**
     * Generated frontend folders.
     */
    private const array SKIPPED = ['/generated/', '/actions/', '/routes/'];

    private const string TAGS = <<<'PATTERN'
        ~<!--.*?-->(*SKIP)(*F)|<[a-zA-Z][\w.-]*(?:[^<>"']|"[^"]*"|'[^']*')*>~s
        PATTERN;

    private const string ROLE = <<<'PATTERN'
        ~
        "[^"]*"(*SKIP)(*F) | '[^']*'(*SKIP)(*F)
        | (?<=\s) (?|
            role \s*=\s* (?| "([^"]*)" | '([^']*)' | ([^\s"'>/]+) )
            | (?:v-bind)?:role \s*=\s* (?| "'([^']*)'" | '"([^"]*)"' )
        )
        ~ix
        PATTERN;

    /**
     * Every offending element under the folders, as `path:element` keyed by `path:line:element`, paths from the root.
     *
     * @param  list<string>  $folders
     * @return array<string, string>
     */
    public static function in(string $root, array $folders): array
    {
        $found = [];

        foreach ($folders as $folder) {
            if (! is_dir($folder)) {
                continue;
            }

            foreach (Finder::create()->files()->in($folder)->name('*.vue') as $file) {
                $path = substr($file->getRealPath(), strlen(rtrim($root, '/')) + 1);

                if (self::isSkipped($path)) {
                    continue;
                }

                $found += self::offendersIn($path, (string) file_get_contents($file->getRealPath()));
            }
        }

        ksort($found);

        return $found;
    }

    /**
     * The component the library offers in place of an offending `element` or `role=name`.
     */
    public static function componentFor(string $element): string
    {
        if (str_starts_with($element, 'role=')) {
            return self::ROLES[substr($element, 5)];
        }

        if ($element === self::FLOATING) {
            return 'Popover or Menu';
        }

        return self::ELEMENTS[$element];
    }

    /**
     * @return array<string, string>
     */
    private static function offendersIn(string $path, string $source): array
    {
        $template = self::templateOf($source);
        $found = self::roleOffenders($path, $template['text'], $template['firstLine']);
        $elements = '/<('.implode('|', array_keys(self::ELEMENTS)).')(?=[\s>\/]|$)/';

        foreach (explode("\n", $template['text']) as $index => $line) {
            $number = $template['firstLine'] + $index;

            preg_match_all($elements, $line, $elementMatches);

            foreach ($elementMatches[1] as $element) {
                $found["{$path}:{$number}:{$element}"] = "{$path}:{$element}";
            }

            if (preg_match(self::FLOATING_CLASSES, $line) === 1) {
                $found["{$path}:{$number}:".self::FLOATING] = "{$path}:".self::FLOATING;
            }
        }

        return $found;
    }

    /**
     * @return array<string, string>
     */
    private static function roleOffenders(string $path, string $template, int $firstLine): array
    {
        preg_match_all(self::TAGS, $template, $tags, PREG_OFFSET_CAPTURE);
        $found = [];

        foreach ($tags[0] as [$tag, $tagOffset]) {
            preg_match_all(self::ROLE, $tag, $attributes, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

            foreach ($attributes as $attribute) {
                $offset = $tagOffset + $attribute[0][1];
                $line = $firstLine + substr_count($template, "\n", 0, $offset);
                $roles = preg_split('/\s+/', trim($attribute[1][0])) ?: [];

                foreach ($roles as $role) {
                    if (! isset(self::ROLES[$role])) {
                        continue;
                    }

                    $found["{$path}:{$line}:role={$role}"] = "{$path}:role={$role}";
                }
            }
        }

        return $found;
    }

    /**
     * The file's outer template and the line it starts on; a file without one has no template text.
     *
     * @return array{text: string, firstLine: int}
     */
    private static function templateOf(string $source): array
    {
        $start = strpos($source, '<template');
        $end = strrpos($source, '</template>');

        if ($start === false || $end === false) {
            return ['text' => '', 'firstLine' => 1];
        }

        return [
            'text' => substr($source, $start, $end - $start),
            'firstLine' => substr_count(substr($source, 0, $start), "\n") + 1,
        ];
    }

    private static function isSkipped(string $path): bool
    {
        if (str_starts_with($path, 'resources/js/components/')) {
            return true;
        }

        foreach (self::SKIPPED as $folder) {
            if (str_contains("/{$path}", $folder)) {
                return true;
            }
        }

        return false;
    }
}
