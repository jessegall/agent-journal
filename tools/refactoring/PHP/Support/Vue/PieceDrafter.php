<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

use Tests\Architecture\Support\VueAttribute;
use Tests\Architecture\Support\VueElement;
use Tests\Architecture\Support\VueText;
use Tools\Refactoring\PHP\Support\Exceptions\MarkupLeft;

/**
 * Works out what a piece of a template takes from its file, so that it can stand in a component of its own.
 */
final class PieceDrafter
{
    private const string ITEM = '/^\s*(.+?)\s+(?:in|of)\s+(.+)$/s';

    private const string EMITTED = '/^\$?emit\(\s*["\']([\w:-]+)["\']\s*(?:,\s*(.+))?\)$/s';

    private const string CALLED = '/^(\w+)(?:\((.*)\))?$/s';

    /**
     * @var array<string, ScriptType|null> the types of the names the template around the piece gives
     */
    private array $scope = [];

    /**
     * @var list<string> the names the piece gives itself
     */
    private array $innerNames = [];

    /**
     * @var list<string>
     */
    private array $imports = [];

    /**
     * @var array<string, ScriptType>
     */
    private array $values = [];

    /**
     * @var array<string, ScriptType>
     */
    private array $models = [];

    /**
     * @var array<int, PieceListener>
     */
    private array $listeners = [];

    /**
     * @var list<string>
     */
    private array $slots = [];

    /**
     * @var array<string, ScriptDeclaration>
     */
    private array $declarations = [];

    /**
     * @var list<string>
     */
    private array $typeNames = [];

    private function __construct(
        private readonly TemplatePiece $piece,
        private readonly VueScript $script,
        private readonly ScriptTypeReader $types,
    ) {}

    /**
     * @param  array<string, string>  $givenTypes  the types the list gives for names whose type the code does not write
     * @return PieceDraft
     *
     * @throws MarkupLeft
     */
    public static function draftOf(TemplatePiece $piece, ScriptTypeReader $types, array $givenTypes): PieceDraft
    {
        return new self($piece, new VueScript($piece->file, $types, $givenTypes), $types)->draft();
    }

    /**
     * @return PieceDraft
     *
     * @throws MarkupLeft
     */
    private function draft(): PieceDraft
    {
        foreach ($this->piece->around as $element) {
            $this->scope = [
                ...$this->scope,
                ...$this->namesGivenBy($element),
            ];
        }

        foreach ($this->piece->elements() as $element) {
            array_push($this->innerNames, ...array_keys($this->namesGivenBy($element)));
        }

        foreach ($this->piece->elements() as $element) {
            $this->readElement($element);
        }

        $values = array_diff_key($this->values, $this->models);

        foreach ($values as $name => $type) {
            $values[$name] = $this->typeAsRead($name, $type);
        }

        $this->assertMovedWhole();

        return new PieceDraft(
            $this->piece,
            array_values(array_unique($this->imports)),
            $values,
            $this->models,
            $this->listeners,
            $this->slots,
            array_reverse($this->declarations),
            array_values(array_unique($this->typeNames)),
        );
    }

    /**
     * The names an element gives what stands in it: the item of a list, or what a slot hands on, whose type nobody writes.
     *
     * @return array<string, ScriptType|null>
     */
    private function namesGivenBy(VueElement $element): array
    {
        $names = [];

        foreach ($element->attributes as $attribute) {
            $isSlot = str_starts_with($attribute->name, '#') || str_starts_with($attribute->name, 'v-slot');

            if ($isSlot) {
                $names = [
                    ...$names,
                    ...array_fill_keys(self::namesIn((string) $attribute->value), null),
                ];
            }

            if ($attribute->name === 'v-for' && preg_match(self::ITEM, (string) $attribute->value, $match) === 1) {
                $names = [
                    ...$names,
                    ...$this->itemNames(self::namesIn($match[1]), $match[2]),
                ];
            }
        }

        return $names;
    }

    /**
     * The type of the item, then that of its place in the list.
     *
     * @param  list<string>  $names
     * @return array<string, ScriptType|null>
     */
    private function itemNames(array $names, string $list): array
    {
        $type = $this->script->typeOf($list, array_filter($this->scope));
        $position = new ScriptType('number', $this->piece->file->path);

        return array_combine($names, array_slice([
            $type === null ? null : $this->types->itemOf($type),
            $position,
            $position,
        ], 0, count($names)));
    }

    /**
     * @return list<string>
     */
    private static function namesIn(string $code): array
    {
        preg_match_all('/[A-Za-z_$][\w$]*/', $code, $names);

        return $names[0];
    }

    /**
     * @throws MarkupLeft
     */
    private function readElement(VueElement $element): void
    {
        if ($element->tag === 'slot') {
            $this->slots[] = self::plainSlot($element);

            return;
        }

        if ($element->isComponent()) {
            $this->imports[] = $element->tag;
        }

        foreach ($element->attributes as $attribute) {
            $this->readAttribute($attribute);
        }

        foreach ($element->children as $child) {
            if ($child instanceof VueText) {
                $this->readText($child);
            }
        }
    }

    /**
     * The name of a slot that hands nothing on and shows nothing of its own.
     *
     * @return string
     *
     * @throws MarkupLeft
     */
    private static function plainSlot(VueElement $slot): string
    {
        $isPlain = $slot->content() === [] && array_all(
            $slot->attributes,
            static fn (VueAttribute $attribute): bool => $attribute->name === 'name',
        );

        throw_if(! $isPlain, MarkupLeft::because('it holds a slot that hands values on'));

        return $slot->attribute('name')->value ?? 'default';
    }

    /**
     * @throws MarkupLeft
     */
    private function readText(VueText $text): void
    {
        foreach (self::valuesIn($text) as $value) {
            $this->readCode($value);
        }
    }

    /**
     * The code of each value the text shows.
     *
     * @return list<string>
     */
    private static function valuesIn(VueText $text): array
    {
        preg_match_all('/\{\{(.*?)\}\}/s', $text->text, $values);

        return $values[1];
    }

    /**
     * @throws MarkupLeft
     */
    private function readAttribute(VueAttribute $attribute): void
    {
        $isSlot = str_starts_with($attribute->name, '#') || str_starts_with($attribute->name, 'v-slot');

        throw_if(in_array($attribute->name, [
            'ref',
            ':ref',
        ], true), MarkupLeft::because('the script of its file holds one of its elements'));

        if (! $attribute->isBound() || $isSlot || $attribute->value === null) {
            return;
        }

        throw_if(str_contains($attribute->value, '$attrs'), MarkupLeft::because('it takes the attributes of its file'));

        match (true) {
            $attribute->isListener() => $this->readListener($attribute),
            $attribute->name === 'v-for' => $this->readCode((string) preg_replace(self::ITEM, '$2', $attribute->value)),
            str_starts_with($attribute->name, 'v-model') => $this->readModel($attribute->value),
            default => $this->readCode($attribute->value),
        };
    }

    /**
     * @throws MarkupLeft
     */
    private function readModel(string $code): void
    {
        $value = $this->script->valueOf($code);

        if ($value?->role !== ScriptRole::Model) {
            throw MarkupLeft::because("it changes {$code}");
        }

        $this->models[$code] = $value->type ?? throw MarkupLeft::because("the type of {$code} is not written");
    }

    /**
     * @throws MarkupLeft
     */
    private function readCode(string $code): void
    {
        foreach (array_diff(new ScriptExpression($code)->names(), $this->innerNames) as $name) {
            $this->readName($name);
        }
    }

    /**
     * @throws MarkupLeft
     */
    private function readName(string $name): void
    {
        if (array_key_exists($name, $this->scope)) {
            $this->values[$name] = $this->scope[$name] ?? $this->script->givenTypeOf($name) ?? throw MarkupLeft::because("the type of {$name} is not written");

            return;
        }

        $value = $this->script->valueOf($name);

        if ($value?->role === ScriptRole::Import) {
            $this->imports[] = $name;

            return;
        }

        if ($value?->role !== ScriptRole::Model && $this->movesAlong($name)) {
            return;
        }

        $this->values[$name] = $value->type ?? throw MarkupLeft::because("{$name} cannot move, and its type is not written");
    }

    /**
     * Whether the constant or function moves with the piece, as nothing else uses it and all it needs can be given too.
     */
    private function movesAlong(string $name): bool
    {
        if (isset($this->declarations[$name])) {
            return true;
        }

        $declaration = $this->script->declarationOf($name);

        if ($declaration === null || ! $this->isOnlyHere($declaration)) {
            return false;
        }

        $before = [
            $this->imports,
            $this->values,
            $this->declarations,
            $this->typeNames,
        ];

        $this->declarations[$name] = $declaration;

        try {
            $this->readDeclaration($declaration);
        } catch (MarkupLeft) {
            [$this->imports, $this->values, $this->declarations, $this->typeNames] = $before;

            return false;
        }

        return true;
    }

    /**
     * Whether only the piece and what moves with it use the declaration.
     */
    private function isOnlyHere(ScriptDeclaration $declaration): bool
    {
        $script = substr($this->piece->file->code, 0, (int) strpos($this->piece->file->code, '</script>'));

        foreach ([
            ...$this->declarations,
            $declaration,
        ] as $moved) {
            $script = str_replace($moved->code, '', $script);
        }

        return ! in_array($declaration->name, new ScriptExpression($script)->names(), true)
            && ! in_array($declaration->name, $this->namesOutside(), true);
    }

    /**
     * The names the template uses around the piece.
     *
     * @return list<string>
     */
    private function namesOutside(): array
    {
        $code = [];

        foreach ($this->piece->file->template()?->withDescendants() ?? [] as $element) {
            if ($this->piece->holds($element)) {
                continue;
            }

            foreach ($element->attributes as $attribute) {
                $code[] = $attribute->isBound() ? (string) $attribute->value : '';
            }

            foreach ($element->children as $child) {
                $code[] = $child instanceof VueText ? implode(';', self::valuesIn($child)) : '';
            }
        }

        return new ScriptExpression(implode(";\n", $code))->names();
    }

    /**
     * @throws MarkupLeft
     */
    private function readDeclaration(ScriptDeclaration $declaration): void
    {
        foreach ($declaration->properties() as $property) {
            $this->values[$property] = $this->script->propertyOf($property) ?? throw MarkupLeft::because("{$property} is no prop");
        }

        foreach (array_diff($declaration->names(), ['props']) as $name) {
            $isType = array_any(
                $this->piece->file->imports(),
                static fn (VueImport $import): bool => $import->isType && $import->gives($name),
            );

            if ($isType) {
                $this->typeNames[] = $name;

                continue;
            }

            throw_if($this->script->valueOf($name)?->role !== ScriptRole::Import && ! $this->movesAlong($name), MarkupLeft::because($name));

            if (! isset($this->declarations[$name])) {
                $this->imports[] = $name;
            }
        }
    }

    /**
     * Refuses a piece that holds one slot twice.
     *
     * @throws MarkupLeft
     */
    private function assertMovedWhole(): void
    {
        throw_if(count(array_unique($this->slots)) !== count($this->slots), MarkupLeft::because('it holds one slot twice'));
    }

    /**
     * The type a value has in the piece: without null and undefined where the piece reads its fields and never asks whether it is there.
     */
    private function typeAsRead(string $name, ScriptType $type): ScriptType
    {
        $code = $this->piece->source();
        $isChecked = preg_match('/(?<![\w$.-])'.preg_quote($name, '/').'(?:\?\.|\s*(?:[!=]==|&&|\|\||\?\?|"))/', $code) === 1;

        if (new ScriptExpression($code)->reads($name) && ! $isChecked) {
            return $type->present();
        }

        return $type;
    }

    /**
     * @throws MarkupLeft
     */
    private function readListener(VueAttribute $attribute): void
    {
        $code = trim((string) $attribute->value);

        if (preg_match('/^(\w+) = (.+)$/s', $code, $change) === 1) {
            $this->readModel($change[1]);
            $this->readCode($change[2]);

            return;
        }

        $listener = $this->emittedIn($code) ?? $this->calledIn($code);

        if ($listener !== null) {
            $this->listeners[$attribute->start] = $listener;
        }
    }

    /**
     * The listener that hands an event of its file on; none when the code emits nothing.
     *
     * @return PieceListener|null
     *
     * @throws MarkupLeft
     */
    private function emittedIn(string $code): PieceListener|null
    {
        if (preg_match(self::EMITTED, $code, $match) !== 1) {
            return null;
        }

        $event = $match[1];
        $types = $this->script->eventOf($event) ?? throw MarkupLeft::because("the event {$event} is not declared");
        $given = $match[2] ?? '';

        throw_if(count($types) > 1, MarkupLeft::because("the event {$event} hands on more than one value"));

        $this->readCode($given);

        $handedOn = $types === [] ? '' : ', $event';

        return new PieceListener($event, $types, self::emitting($event, $given), "emit('{$event}'{$handedOn})");
    }

    /**
     * The listener that calls a function of its file; none when the function is imported and can be called in the component.
     *
     * @return PieceListener|null
     *
     * @throws MarkupLeft
     */
    private function calledIn(string $code): PieceListener|null
    {
        $isCall = preg_match(self::CALLED, $code, $match) === 1;
        $value = $isCall ? $this->script->valueOf($match[1]) : null;

        if ($value?->role !== ScriptRole::Action) {
            throw_if($value?->role !== ScriptRole::Import, MarkupLeft::because("a listener does more than one call: {$code}"));

            $this->readCode($code);

            return null;
        }

        $name = $match[1];
        $given = $match[2] ?? ($value->parameters === [] ? '' : '$event');

        $this->readCode($given);

        $count = $given === '' ? 0 : count(ScriptText::split($given, ','));

        return new PieceListener($name, array_slice($value->parameters, 0, $count), self::emitting($name, $given), $name);
    }

    private static function emitting(string $event, string $given): string
    {
        if ($given === '') {
            return "emit('{$event}')";
        }

        return "emit('{$event}', {$given})";
    }
}
