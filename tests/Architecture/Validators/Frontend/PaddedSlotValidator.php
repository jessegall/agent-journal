<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A slot for content, or the place of a component a page names, inside an element with padding. The content then cannot
 * reach the edge, or line up with what is beside it. A button, a field, a note, a header bar and a footer bar hold a
 * label or a sentence, and are not judged. Each finding is the file, the line of the slot and the padding around it.
 *
 * @extends CodeValidator<string>
 */
final readonly class PaddedSlotValidator extends CodeValidator
{
    /**
     * The tag.
     */
    private const string TAG = '/<(\/?)([A-Za-z][\w.-]*)((?:[^>"\']|"[^"]*"|\'[^\']*\')*?)(\/?)>/s';

    /**
     * The classes.
     */
    private const string CLASSES = '/(?<![\w-]):?class="([^"]*)"/';

    /**
     * The padding.
     */
    private const string PADDING = '/(?<![\w-])p[xytblrse]?-(?!0(?![\w.]))(?:\d[\w.]*|\[(?!env\()[^\]\s]+\])/';

    /**
     * The content.
     */
    private const array CONTENT = [
        'slot',
        'component',
    ];

    /**
     * The elements that hold a label, a line of text or a bar's actions, never a page's content.
     */
    private const array LABELLED = [
        'a',
        'button',
        'dd',
        'footer',
        'h1',
        'h2',
        'h3',
        'h4',
        'header',
        'kbd',
        'label',
        'p',
        'span',
        'Button',
        'DialogDescription',
        'Link',
    ];

    /**
     * The roles of an element that holds rows of its own, never a page's content.
     */
    private const string LIST_ROLE = '/(?<![\w:-])role="(?:listbox|menu|radiogroup|tablist)"/';

    /**
     * The folders of the components that hold a label or a sentence, never a page's content.
     */
    private const string LABELLED_FOLDER = '~/components/(?:button|display|feedback|form|icon|menu|Text)/~';

    /**
     * The void.
     */
    private const array VOID = [
        'br',
        'hr',
        'img',
        'input',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'padded-slots:1';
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
        if (self::regexMatch(self::LABELLED_FOLDER, $file->path) === 1) {
            return [];
        }

        self::regexMatchAll(self::TAG, $file->code, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        $open = [];
        $findings = [];

        foreach ($tags as $tag) {
            [, [$closing], [$name], [$attributes], [$selfClosing]] = $tag;

            if ($closing !== '') {
                array_pop($open);

                continue;
            }

            $padding = in_array($name, self::CONTENT, true) ? self::paddingAround($open) : '';

            if ($padding !== '') {
                $line = substr_count(substr($file->code, 0, $tag[0][1]), "\n") + 1;

                $findings[] = substr($file->path, strlen(base_path()) + 1).":{$line}: {$padding}";
            }

            if ($selfClosing === '' && ! in_array($name, self::VOID, true)) {
                $open[] = [
                    'name' => $name,
                    'attributes' => $attributes,
                ];
            }
        }

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Take the padding off the element around the slot; what goes in the slot brings its own.';
    }

    /**
     * The padding classes of the elements around a slot, from the outside in; empty when one of them is a control or a
     * bar, which may have padding.
     *
     * @param  list<array{name: string, attributes: string}>  $elements
     * @return string
     */
    private static function paddingAround(array $elements): string
    {
        if (array_any($elements, self::isLabelled(...))) {
            return '';
        }

        self::regexMatchAll(self::CLASSES, implode(' ', array_column($elements, 'attributes')), $classes);
        self::regexMatchAll(self::PADDING, implode(' ', $classes[1]), $paddings);

        return implode(' ', $paddings[0]);
    }

    /**
     * Whether the element holds a label or rows of its own.
     *
     * @param  array{name: string, attributes: string}  $element
     * @return bool
     */
    private static function isLabelled(array $element): bool
    {
        return in_array($element['name'], self::LABELLED, true)
            || self::regexMatch(self::LIST_ROLE, $element['attributes']) === 1;
    }

    // ----------[ Tests ]----------

    /**
     * The rule's own tests.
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
                        'a slot and a named component in an element with padding are found',
                        [
                            'tests/Fixtures/PaddedSlots/PaddedPanel.vue',
                        ],
                        [
                            'tests/Fixtures/PaddedSlots/PaddedPanel.vue:3: p-4',
                            'tests/Fixtures/PaddedSlots/PaddedPanel.vue:6: px-4 pt-3',
                            'tests/Fixtures/PaddedSlots/PaddedPanel.vue:9: p-3',
                            'tests/Fixtures/PaddedSlots/PaddedPanel.vue:12: p-5',
                        ],
                    ),
                    new FixtureCase(
                        'a label, a bar, a menu and content with padding of its own are left',
                        [
                            'tests/Fixtures/PaddedSlots/PlainPanel.vue',
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
