<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

use App\Engine\Options\Option;
use Illuminate\Support\Str;
use Tests\Architecture\Support\VueAttribute;
use Tools\Refactoring\PHP\Support\Exceptions\MarkupLeft;
use Tools\Refactoring\PHP\Support\SourceEdit;

/**
 * A component drafted from its places, with a name for each value and slot: it writes its own file, and the tag each place uses it by.
 */
final readonly class ExtractedComponent
{
    /**
     * The names a prop never has: they mean another value on a component's tag, or in its code.
     */
    private const array RESERVED = [
        'class',
        'style',
        'key',
        'ref',
        'is',
        'default',
        'emit',
        'props',
    ];

    /**
     * @param  string  $name
     * @param  string  $path
     * @param  non-empty-list<MarkupOccurrence>  $occurrences
     * @param  ComponentDraft  $draft
     * @param  list<string>  $valueNames  the name of each value of the draft
     * @param  list<string>  $slotNames  the name of each slot of the draft
     */
    private function __construct(
        public string $name,
        public string $path,
        public array $occurrences,
        private ComponentDraft $draft,
        private array $valueNames,
        private array $slotNames,
    ) {}

    /**
     * @param  string  $path
     * @param  non-empty-list<MarkupOccurrence>  $occurrences
     * @param  ComponentDraft  $draft
     * @return self
     *
     * @throws MarkupLeft
     */
    public static function of(string $path, array $occurrences, ComponentDraft $draft): self
    {
        return new self(
            basename($path, '.vue'),
            $path,
            $occurrences,
            $draft,
            self::namesOfValues($draft),
            self::namesOfSlots($draft),
        );
    }

    /**
     * The code of the component's file.
     */
    public function code(): string
    {
        $first = $this->occurrences[0];
        $markup = $this->withNames($this->edited($first));
        $markup = SourceLayout::moved($markup, $first->indentAt($first->element->start), '    ');
        $markup = SourceLayout::withSlotsInLine($markup);
        $script = $this->script();

        return "<script setup lang=\"ts\">\n{$script}</script>\n\n<template>\n    {$markup}\n</template>\n";
    }

    /**
     * The tag that stands where the markup of one place stood.
     */
    public function usageAt(int $position): string
    {
        $occurrence = $this->occurrences[$position];
        $indent = $occurrence->indentAt($occurrence->element->start);
        $attributes = $this->draft->occurrenceAttributes[$position];

        foreach ($this->draft->values as $index => $value) {
            $given = $value->given[$position];

            if ($given !== null) {
                $attributes[] = $this->given($value, $given, $this->valueNames[$index]);
            }
        }

        usort($attributes, $this->compareAttributes(...));

        $written = array_map(static fn (VueAttribute $attribute): string => $attribute->written(), $attributes);

        return SourceLayout::element($this->name, $written, $this->contentAt($position, $indent), $indent);
    }

    /**
     * The components the component draws itself, by their tags.
     *
     * @return list<string>
     */
    public function innerComponents(): array
    {
        preg_match_all('/<([A-Z]\w*)/', $this->edited($this->occurrences[0]), $tags);

        return array_values(array_unique($tags[1]));
    }

    /**
     * What the component is given and takes in, for the list of a run.
     */
    public function summary(): string
    {
        $properties = [];

        foreach ($this->draft->values as $index => $value) {
            $name = $this->valueNames[$index];

            $properties[] = $value->isEvent() ? "@{$name}" : $name;
        }

        $slots = array_map(static fn (string $slot): string => "#{$slot}", $this->slotNames);

        return implode(', ', [...$properties, ...$slots]);
    }

    /**
     * The order of two attributes of a tag: directives, classes and style, props, marks, then listeners.
     */
    private function compareAttributes(VueAttribute $one, VueAttribute $other): int
    {
        $rank = static fn (VueAttribute $attribute): int => match (true) {
            $attribute->isDirective() || $attribute->plainName() === 'key' => 0,
            in_array($attribute->plainName(), ['class', 'style'], true) => 1,
            $attribute->isListener() => 4,
            str_starts_with($attribute->plainName(), 'data-') => 3,
            default => 2,
        };

        return $rank($one) <=> $rank($other);
    }

    /**
     * The value as an attribute of the component's tag.
     */
    private function given(ComponentValue $value, VueAttribute $given, string $name): VueAttribute
    {
        $isBound = $given->isBound() || $given->isListener();

        $kebab = Str::kebab($name);

        $written = match (true) {
            $value->isEvent() => "@{$kebab}",
            $isBound => ":{$kebab}",
            default => $kebab,
        };

        return new VueAttribute($written, $given->value, 0, 0);
    }

    /**
     * What a place puts in the slots, the default one last.
     *
     * @param  int  $position
     * @param  string  $indent
     * @return list<string>
     */
    private function contentAt(int $position, string $indent): array
    {
        $occurrence = $this->occurrences[$position];
        $named = [];
        $default = [];

        foreach ($this->draft->slots as $index => $slot) {
            [$start, $end] = $slot->ranges[$position];
            $name = $this->slotNames[$index];
            $source = $occurrence->source($start, $end);
            $isDefault = $name === 'default';
            $depth = $isDefault ? SourceLayout::deeper($indent) : SourceLayout::deeper(SourceLayout::deeper($indent));

            if (Option::fromValue($source)->isEmpty()) {
                continue;
            }

            $content = SourceLayout::moved($source, $occurrence->indentAt($start), $depth);

            if ($isDefault) {
                $default[] = $content;
            } else {
                $named[] = SourceLayout::element('template', ["#{$name}"], [$content], SourceLayout::deeper($indent));
            }
        }

        return [
            ...$named,
            ...$default,
        ];
    }

    /**
     * The markup of the first place with every change of the draft, its names still marks.
     */
    private function edited(MarkupOccurrence $first): string
    {
        $edits = $this->draft->edits;

        usort($edits, static fn (SourceEdit $one, SourceEdit $other): int => [
            $other->start,
            $other->end,
        ] <=> [
            $one->start,
            $one->end,
        ]);

        $offset = $first->element->start;
        $markup = $first->source($offset, $first->element->end);

        foreach ($edits as $edit) {
            $markup = $edit->appliedTo($markup, $offset);
        }

        return $markup;
    }

    /**
     * The markup with the name of each value and the tag of each slot in place of its mark.
     */
    private function withNames(string $markup): string
    {
        foreach ($this->valueNames as $index => $name) {
            $markup = str_replace(ComponentDraft::markOf('value', $index), $name, $markup);
        }

        foreach ($this->slotNames as $index => $name) {
            $slot = $name === 'default' ? '<slot />' : "<slot name=\"{$name}\" />";
            $markup = str_replace(ComponentDraft::markOf('slot', $index), $slot, $markup);
        }

        return $markup;
    }

    /**
     * The component's imports, what it is in a sentence, its props and its events.
     */
    private function script(): string
    {
        $first = $this->occurrences[0]->file;
        $imports = [];

        foreach ($this->innerComponents() as $tag) {
            $import = $first->importOf($tag);

            if ($import !== null) {
                $target = $first->targetOf($import->specifier);
                $specifier = $target === null ? $import->specifier : VueFile::specifierOf($target, $this->path);

                $imports[] = $import->statementOf($tag, $specifier);
            }
        }

        sort($imports);

        $sections = $imports === [] ? [] : [implode("\n", $imports)."\n\n"];

        $sections[] = "/**\n * {$this->sentence()}\n */\n";
        $sections[] = $this->declarations();

        return implode($sections);
    }

    /**
     * What the component is and what it shows, in one sentence.
     */
    private function sentence(): string
    {
        $words = strtolower(Str::headline($this->name));
        $article = self::articleOf($words);
        $shown = [];

        foreach ($this->draft->values as $index => $value) {
            $name = strtolower(Str::headline($this->valueNames[$index]));

            if ($value->role === ComponentValue::PROPERTY && ! str_ends_with($words, $name)) {
                $shown[] = "its {$name}";
            }
        }

        foreach ($this->slotNames as $name) {
            $shown[] = $name === 'default' ? 'the content it is given' : "the {$name} it is given";
        }

        foreach ($shown === [] ? $this->innerComponents() : [] as $component) {
            $drawn = strtolower(Str::headline($component));

            $shown[] = self::articleOf($drawn)." {$drawn}";
        }

        $pieces = [
            ucfirst($article),
            $words,
        ];

        if ($shown !== []) {
            $pieces[] = 'with';
            $pieces[] = self::listed($shown);
        }

        return implode(' ', $pieces).'.';
    }

    /**
     * @param  string  $words
     * @return string
     */
    private static function articleOf(string $words): string
    {
        if (preg_match('/^[aeiou]/', $words) === 1) {
            return 'an';
        }

        return 'a';
    }

    /**
     * @param  non-empty-list<string>  $words
     * @return string
     */
    private static function listed(array $words): string
    {
        $last = array_pop($words);

        if ($words === []) {
            return $last;
        }

        return implode(', ', $words)." and {$last}";
    }

    /**
     * @return string
     */
    private function declarations(): string
    {
        $properties = [];
        $events = [];

        foreach ($this->draft->values as $index => $value) {
            $name = $this->valueNames[$index];

            if ($value->isEvent()) {
                $events[] = "{$name}: [event: {$value->type}]";
            } else {
                $field = $value->isOptional() ? "{$name}?" : $name;

                $properties[] = "{$field}: {$value->type}";
            }
        }

        $lines = [];

        if ($properties !== []) {
            $lines[] = 'defineProps<'.self::typeOf($properties).">();\n";
        }

        if ($events !== []) {
            $lines[] = 'const emit = defineEmits<'.self::typeOf($events).">();\n";
        }

        return implode($lines);
    }

    /**
     * An object type with those fields, on one line when it is short.
     *
     * @param  list<string>  $fields
     * @return string
     */
    private static function typeOf(array $fields): string
    {
        $line = '{ '.implode('; ', $fields).' }';

        if (strlen($line) <= 100) {
            return $line;
        }

        return "{\n    ".implode(";\n    ", $fields).";\n}";
    }

    /**
     * @param  ComponentDraft  $draft
     * @return list<string>
     *
     * @throws MarkupLeft
     */
    private static function namesOfValues(ComponentDraft $draft): array
    {
        $chosen = [];

        foreach ($draft->values as $value) {
            $isFree = static fn (string $name): bool => ! in_array($name, [...$chosen, ...self::RESERVED], true);

            $chosen[] = array_find($value->names, $isFree)
                ?? throw MarkupLeft::because("two of its values would both be called {$value->names[0]}");
        }

        return $chosen;
    }

    /**
     * @param  ComponentDraft  $draft
     * @return list<string>
     *
     * @throws MarkupLeft
     */
    private static function namesOfSlots(ComponentDraft $draft): array
    {
        if (count($draft->slots) === 1) {
            return [
                'default',
            ];
        }

        $names = array_map(static fn (ComponentSlot $slot): string => $slot->name ?? 'default', $draft->slots);

        if (count(array_unique($names)) !== count($names)) {
            throw MarkupLeft::because('two slots would have the same name');
        }

        return $names;
    }
}
