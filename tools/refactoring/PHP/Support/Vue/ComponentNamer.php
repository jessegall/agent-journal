<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

use Illuminate\Support\Str;
use Tests\Architecture\Support\VueElement;
use Tools\Refactoring\PHP\Support\Exceptions\MarkupLeft;

/**
 * Suggests what an extracted component is called and which folder of components it belongs in, from what it draws, the
 * components in it, the attributes that mark it and the files it stood in.
 */
final readonly class ComponentNamer
{
    /**
     * Words in a file's name that do not say what a piece of it is for.
     */
    private const array GENERAL_WORDS = [
        'Page',
        'Layout',
        'Panel',
        'Reader',
        'Dialog',
        'Menu',
        'Index',
        'Show',
        'List',
        'Item',
        'View',
        'Data',
        'Start',
        'App',
        'Add',
        'Component',
    ];

    /**
     * What a component is by what it draws: each word with the folder of its components.
     */
    private const array FOLDERS = [
        'Notice' => 'feedback',
        'Summary' => 'feedback',
        'LoadingText' => 'feedback',
        'LoadingBox' => 'feedback',
        'Form' => 'form',
        'Header' => 'layout',
        'Footer' => 'layout',
        'Item' => 'list',
        'List' => 'list',
        'MenuItem' => 'menu',
        'Actions' => 'button',
        'TitledText' => 'display',
        'LabelledText' => 'display',
        'Card' => 'display',
        'Frame' => 'display',
        'Box' => 'layout',
    ];

    /**
     * The words that say enough on their own, without what the component is of.
     */
    private const array COMPLETE = [
        'LoadingText',
        'LoadingBox',
        'TitledText',
        'LabelledText',
    ];

    /**
     * @param  non-empty-list<MarkupOccurrence>  $occurrences
     * @param  ComponentDraft  $draft
     */
    public function __construct(
        private array $occurrences,
        private ComponentDraft $draft,
    ) {}

    /**
     * A free name for the component.
     *
     * @param  list<string>  $taken
     * @return string
     *
     * @throws MarkupLeft
     */
    public function name(array $taken): string
    {
        $type = $this->type();
        $subject = $type === 'Frame' ? $this->innerTags()[0] : $this->subject();
        $named = str_ends_with($subject, $type) ? $subject : $subject.$type;
        $isCompleteAlone = in_array($type, self::COMPLETE, true);

        if ($named === $type && ! $isCompleteAlone) {
            throw MarkupLeft::because('nothing around it suggests a name, so give it one with --list');
        }

        $names = [$named];

        if ($isCompleteAlone) {
            array_unshift($names, $type);
        }

        return array_find($names, static fn (string $name): bool => ! in_array($name, $taken, true))
            ?? throw MarkupLeft::because("{$names[0]} is taken, so give it another name with --list");
    }

    /**
     * The folder of components it belongs in, such as button or feedback.
     */
    public function folder(): string
    {
        return self::FOLDERS[$this->type()];
    }

    /**
     * The word for what the component draws.
     */
    private function type(): string
    {
        $root = $this->occurrences[0]->element;
        $tags = $this->innerTags();
        $role = $root->attribute('role')?->value;
        $names = array_map(static fn (ComponentValue $value): string => $value->names[0], $this->draft->values);
        $hasTitle = in_array('title', $names, true);
        $hasText = array_intersect($names, ['text', 'title', 'label']) !== [];

        return match (true) {
            in_array('Spinner', $tags, true) => $hasText ? 'LoadingText' : 'LoadingBox',
            $role === 'status' || $role === 'alert' => 'Notice',
            $root->tag === 'form' => 'Form',
            $root->tag === 'header' => 'Header',
            $root->tag === 'footer' => 'Footer',
            $root->tag === 'li' => 'Item',
            in_array($root->tag, ['ul', 'ol', 'dl'], true) => 'List',
            $root->tag === 'MenuItem' => 'MenuItem',
            $root->tag === 'article' => 'Card',
            array_diff($tags, [
                'Button',
                'IconButton',
                'Icon',
            ]) === [] && array_intersect($tags, [
                'Button',
                'IconButton',
            ]) !== [] => 'Actions',
            count($tags) === 1 && preg_match('/^[A-Z]/', $tags[0]) === 1 => 'Frame',
            in_array('label', $names, true) => 'LabelledText',
            $hasTitle && array_intersect($tags, ['h1', 'h2', 'h3', 'h4']) !== [] => 'Summary',
            $hasTitle => 'TitledText',
            default => 'Box',
        };
    }

    /**
     * The tags of the elements inside the piece, templates left out.
     *
     * @return list<string>
     */
    private function innerTags(): array
    {
        $inside = array_slice($this->occurrences[0]->element->withDescendants(), 1);
        $drawn = array_filter($inside, static fn (VueElement $element): bool => ! $element->isTemplate());

        return array_values(array_map(static fn (VueElement $element): string => $element->tag, $drawn));
    }

    /**
     * The word for what the component is of: what its components have in common, what the marks of its places share, or what the
     * files it stood in share; empty when they share nothing.
     */
    private function subject(): string
    {
        $tags = [];
        $marks = [];
        $files = [];

        foreach ($this->occurrences as $occurrence) {
            $words = [];

            foreach ($occurrence->element->withDescendants() as $element) {
                $tags[] = $element->isComponent() ? Str::ucsplit($element->tag)[0] : null;
            }

            foreach ($occurrence->element->attributes as $attribute) {
                $isMark = str_starts_with($attribute->plainName(), 'data-');

                $words = [
                    ...$words,
                    ...($isMark ? explode('-', substr($attribute->plainName(), 5)) : []),
                ];
            }

            $marks[] = array_map(ucfirst(...), $words);

            $files[] = array_diff(Str::ucsplit($occurrence->file->name()), self::GENERAL_WORDS);
        }

        $tagCounts = array_count_values(array_filter($tags));
        $repeated = array_keys($tagCounts, max([0, ...$tagCounts]), true);
        $isRepeated = count($repeated) === 1 && $tagCounts[$repeated[0]] >= 2 * count($this->occurrences);

        return match (true) {
            $isRepeated => $repeated[0],
            self::shared($marks) !== [] => self::shared($marks)[0],
            default => implode('', self::shared($files)),
        };
    }

    /**
     * The words every list has.
     *
     * @param  list<array<int, string>>  $lists
     * @return list<string>
     */
    private static function shared(array $lists): array
    {
        return array_values(array_intersect(...[...$lists, $lists[0]]));
    }
}
