<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

use App\Engine\Options\Option;
use Illuminate\Support\Str;
use Tools\Refactoring\PHP\Support\Exceptions\MarkupLeft;

/**
 * The component a piece of a template moves to: its file, and the tag that stands where the piece stood.
 */
final readonly class PieceComponent
{
    public string $name;

    /**
     * @param  string  $path  its file, from the project's folder
     * @param  PieceDraft  $draft
     * @param  string  $sentence  what it draws
     * @param  ScriptTypeReader  $types
     */
    public function __construct(
        public string $path,
        public PieceDraft $draft,
        private string $sentence,
        private ScriptTypeReader $types,
    ) {
        $this->name = basename($path, '.vue');
    }

    /**
     * @return string
     *
     * @throws MarkupLeft
     */
    public function code(): string
    {
        $script = array_filter([
            $this->imports(),
            "/**\n * {$this->sentence}\n */\n".$this->declarations(),
            ...array_map(
                static fn (ScriptDeclaration $declaration): string => "{$declaration->comment}{$declaration->code}\n",
                array_values($this->draft->declarations),
            ),
        ]);

        return "<script setup lang=\"ts\">\n".implode("\n", $script)."</script>\n\n<template>\n{$this->markup()}\n</template>\n";
    }

    /**
     * The tag with what the piece used.
     */
    public function usage(): string
    {
        $attributes = [];

        foreach (array_keys($this->draft->models) as $name) {
            $attributes[] = 'v-model:'.Str::kebab($name)."=\"{$name}\"";
        }

        foreach (array_keys($this->draft->values) as $name) {
            $attributes[] = ':'.Str::kebab($name)."=\"{$name}\"";
        }

        foreach ($this->draft->events() as $event => $listener) {
            $attributes[] = '@'.Str::kebab($event)."=\"{$listener->handler}\"";
        }

        return SourceLayout::element($this->name, $attributes, $this->slots(), $this->indent());
    }

    /**
     * The slots of its file, each handed on.
     *
     * @return list<string>
     */
    private function slots(): array
    {
        return array_map(
            static fn (string $name): string => $name === 'default'
                ? '<slot />'
                : "<template #{$name}><slot name=\"{$name}\" /></template>",
            $this->draft->slots,
        );
    }

    /**
     * What it is given and hands back, for the list of a run.
     */
    public function summary(): string
    {
        $models = array_map(static fn (string $name): string => "v-model:{$name}", array_keys($this->draft->models));
        $events = array_map(static fn (string $name): string => "@{$name}", array_keys($this->draft->events()));

        return implode(', ', [...array_keys($this->draft->values), ...$models, ...$events]);
    }

    /**
     * The piece with each listener emitting its event.
     */
    private function markup(): string
    {
        $piece = $this->draft->piece;
        $markup = $piece->source();

        foreach (array_reverse($piece->elements()) as $element) {
            foreach (array_reverse($element->attributes) as $attribute) {
                $listener = $this->draft->listeners[$attribute->start] ?? null;

                if ($listener !== null) {
                    $start = $attribute->start - $piece->start();
                    $markup = substr_replace($markup, "{$attribute->name}=\"{$listener->written}\"", $start, $attribute->end - $attribute->start);
                }
            }
        }

        return '    '.SourceLayout::moved($markup, $this->indent(), '    ');
    }

    /**
     * @return string
     */
    private function indent(): string
    {
        $before = substr($this->draft->piece->file->code, 0, $this->draft->piece->start());
        $line = substr($before, (int) strrpos($before, "\n") + 1);

        return str_repeat(' ', strspn($line, ' '));
    }

    /**
     * The imports of what the piece uses, then those of the types it is given.
     *
     * @return string
     *
     * @throws MarkupLeft
     */
    private function imports(): string
    {
        $file = $this->draft->piece->file;
        $statements = [];

        foreach ($this->draft->imports as $name) {
            $import = $file->importOf($name);

            if ($import !== null) {
                $statements[] = $import->statementOf($name, $this->specifierOf($file->targetOf($import->specifier) ?? $import->specifier));
            }
        }

        foreach ($this->typeNames() as $path => $names) {
            $statements[] = 'import type { '.implode(', ', $names)." } from \"{$this->specifierOf($path)}\";";
        }

        return implode(array_map(static fn (string $statement): string => "{$statement}\n", $statements));
    }

    /**
     * The types its declarations name, by the file that declares them.
     *
     * @return array<string, non-empty-list<string>>
     *
     * @throws MarkupLeft
     */
    private function typeNames(): array
    {
        $types = [
            ...array_values($this->draft->values),
            ...array_values($this->draft->models),
            ...array_merge(...array_map(static fn (PieceListener $listener): array => $listener->types, array_values($this->draft->events())), ...[
                [],
            ]),
        ];

        $file = $this->draft->piece->file;
        $names = [];

        foreach ($this->draft->types as $name) {
            $types[] = new ScriptType($name, $file->path);
        }

        foreach ($types as $type) {
            foreach ($type->names() as $name) {
                $path = $this->types->pathOf($name, $type->path);

                if ($path !== null) {
                    $names[$path][$name] = $name;
                }

                throw_if($path === $file->path, MarkupLeft::because("{$name} is a type of its own file"));
            }
        }

        ksort($names);

        return array_map(array_values(?), $names);
    }

    /**
     * @param  string  $path
     * @return string
     */
    private function specifierOf(string $path): string
    {
        if (str_contains($path, 'resources/js/')) {
            return VueFile::specifierOf($path, $this->path);
        }

        return $path;
    }

    /**
     * Its props, the values it changes and its events.
     */
    private function declarations(): string
    {
        $codePieces = [];

        if ($this->draft->values !== []) {
            $usesAll = array_any(
                $this->draft->declarations,
                static fn (ScriptDeclaration $declaration): bool => $declaration->properties() !== [],
            );

            $fields = implode('; ', array_map(self::field(...), array_keys($this->draft->values), $this->draft->values));
            $propsCall = "defineProps<{ {$fields} }>();\n";

            $codePieces[] = $usesAll ? "const props = {$propsCall}" : $propsCall;
        }

        foreach ($this->draft->models as $name => $type) {
            $codePieces[] = "const {$name} = defineModel<{$type->written}>(\"{$name}\", { required: true });\n";
        }

        $code = implode($codePieces);

        $events = [];

        foreach ($this->draft->events() as $event => $listener) {
            $handedOn = array_map(static fn (ScriptType $type): string => $type->written, $listener->types);

            $events[] = (preg_match('/^\w+$/', $event) === 1 ? $event : "\"{$event}\"").': ['.implode(', ', $handedOn).']';
        }

        if ($events === []) {
            return $code;
        }

        return $code.'const emit = defineEmits<{ '.implode('; ', $events)." }>();\n";
    }

    /**
     * A prop, which may be left out when its type has undefined.
     */
    private static function field(string $name, ScriptType $type): string
    {
        $members = ScriptText::split($type->written, '|');

        if (! in_array('undefined', $members, true)) {
            return "{$name}: {$type->written}";
        }

        $defined = array_filter($members, self::isDefinedType(...));

        return "{$name}?: ".implode(' | ', $defined);
    }

    /**
     * Whether a member of a union type is a type a value has, and not undefined or empty.
     */
    private static function isDefinedType(string $member): bool
    {
        return $member !== 'undefined' && Option::fromValue($member)->isDefined();
    }
}
