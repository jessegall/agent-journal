<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;
use Tests\Architecture\Support\VueAttribute;
use Tests\Architecture\Support\VueElement;
use Tests\Architecture\Support\VueText;
use Tools\Refactoring\PHP\Support\Exceptions\MarkupLeft;

/**
 * Works out what a piece of a template takes from its file, so that it can stand in a component of its own.
 */
final class PieceDrafter
{
    /**
     * The emitted.
     */
    private const string EMITTED = '/^\$?emit\(\s*["\']([\w:-]+)["\']\s*(?:,\s*(.+))?\)$/s';

    /**
     * The called.
     */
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
        private readonly TemplateScope $template,
    ) {}

    /**
     * @param  TemplatePiece  $piece
     * @param  ScriptTypeReader  $types
     * @param  array<string, string>  $givenTypes  the types the list gives for names whose type the code does not write
     * @return PieceDraft
     *
     * @throws MarkupLeft
     */
    public static function draftOf(TemplatePiece $piece, ScriptTypeReader $types, array $givenTypes): PieceDraft
    {
        $script = new VueScript($piece->file, $types, $givenTypes);

        return new self($piece, $script, new TemplateScope($script, $types, $piece->file->path))->draft();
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
                ...$this->template->namesGivenBy($element, $this->scope),
            ];
        }

        foreach ($this->piece->elements() as $element) {
            array_push($this->innerNames, ...array_keys($this->template->namesGivenBy($element, $this->scope)));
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
     * @param  VueElement  $element
     *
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
     * @param  VueElement  $slot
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
     * @param  VueText  $text
     *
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
     * @param  VueText  $text
     * @return list<string>
     */
    private static function valuesIn(VueText $text): array
    {
        preg_match_all('/\{\{(.*?)\}\}/s', $text->text, $values);

        return $values[1];
    }

    /**
     * @param  VueAttribute  $attribute
     *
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
        throw_if(str_contains($attribute->value, '$slots'), MarkupLeft::because('it asks which slots its file was given'));

        match (true) {
            $attribute->isListener() => $this->readListener($attribute),
            $attribute->name === 'v-for' => $this->readCode((string) preg_replace(TemplateScope::ITEM, '$2', $attribute->value)),
            str_starts_with($attribute->name, 'v-model') => $this->readModel($attribute->value),
            default => $this->readCode($attribute->value),
        };
    }

    /**
     * @param  string  $code
     *
     * @throws MarkupLeft
     */
    private function readModel(string $code): void
    {
        $value = $this->script->valueOf($code);

        if (ScriptRole::Model->isNot($value?->role)) {
            throw MarkupLeft::because("it changes {$code}");
        }

        $this->models[$code] = $value->type ?? throw MarkupLeft::because("the type of {$code} is not written");
    }

    /**
     * @param  string  $code
     *
     * @throws MarkupLeft
     */
    private function readCode(string $code): void
    {
        foreach (array_diff(new ScriptExpression($code)->names(), $this->innerNames) as $name) {
            $this->readName($name);
        }
    }

    /**
     * @param  string  $name
     *
     * @throws MarkupLeft
     */
    private function readName(string $name): void
    {
        if (array_key_exists($name, $this->scope)) {
            $this->values[$name] = $this->scope[$name] ?? $this->script->givenTypeOf($name) ?? throw MarkupLeft::because("the type of {$name} is not written");

            return;
        }

        $value = $this->script->valueOf($name);

        if (ScriptRole::Import->is($value?->role)) {
            $this->imports[] = $name;

            return;
        }

        if (ScriptRole::Model->isNot($value?->role) && $this->movesAlong($name)) {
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
            $script = Str::remove($moved->code, $script);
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
                if ($attribute->isBound() && $attribute->value !== null) {
                    $code[] = $attribute->value;
                }
            }

            foreach ($element->children as $child) {
                if ($child instanceof VueText) {
                    $code[] = implode(';', self::valuesIn($child));
                }
            }
        }

        return new ScriptExpression(implode(";\n", $code))->names();
    }

    /**
     * @param  ScriptDeclaration  $declaration
     *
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

            throw_if(ScriptRole::Import->isNot($this->script->valueOf($name)?->role) && ! $this->movesAlong($name), MarkupLeft::because($name));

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
     * @param  VueAttribute  $attribute
     *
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
     * @param  string  $code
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
        $given = Option::fromArraysText($match, 2);

        throw_if(count($types) > 1, MarkupLeft::because("the event {$event} hands on more than one value"));

        foreach ($given as $code) {
            $this->readCode($code);
        }

        $handler = $types === [] ? "emit('{$event}')" : "emit('{$event}', \$event)";

        return new PieceListener($event, $types, self::emitting($event, $given), $handler);
    }

    /**
     * The listener that calls a function of its file; none when the function is imported and can be called in the component.
     *
     * @param  string  $code
     * @return PieceListener|null
     *
     * @throws MarkupLeft
     */
    private function calledIn(string $code): PieceListener|null
    {
        if (preg_match(self::CALLED, $code, $match) !== 1) {
            throw MarkupLeft::because("a listener does more than one call: {$code}");
        }

        $value = $this->script->valueOf($match[1]);

        if (ScriptRole::Action->isNot($value?->role)) {
            throw_if(ScriptRole::Import->isNot($value?->role), MarkupLeft::because("a listener does more than one call: {$code}"));

            $this->readCode($code);

            return null;
        }

        $name = $match[1];
        $eventArgument = $value->parameters === [] ? new None() : new Some('$event');
        $given = Option::fromArraysValue($match, 2)->orElse($eventArgument)->flatMap(Option::fromText(...));

        foreach ($given as $code) {
            $this->readCode($code);
        }

        $count = $given->map(self::argumentCountOf(...))->getOrElse(0);

        return new PieceListener($name, array_slice($value->parameters, 0, $count), self::emitting($name, $given), $name);
    }

    /**
     * The call that emits the event with what the listener is given; without a value when it is given none.
     *
     * @param  string  $event
     * @param  Option<string>  $given
     * @return string
     */
    private static function emitting(string $event, Option $given = new None()): string
    {
        foreach ($given as $code) {
            return "emit('{$event}', {$code})";
        }

        return "emit('{$event}')";
    }

    /**
     * How many arguments the code of a call's arguments holds.
     */
    private static function argumentCountOf(string $code): int
    {
        return count(ScriptText::split($code, ','));
    }
}
