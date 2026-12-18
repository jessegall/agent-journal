<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

use App\Engine\Options\Option;
use App\Engine\Parsing\MatchRemover;

/**
 * Says what each name of a Vue file's script stands for, with its type as far as the script writes it.
 */
final readonly class VueScript
{
    /**
     * The written types.
     */
    private const array WRITTEN_TYPES = [
        '/^(?:true|false)$/' => 'boolean',
        '/^["\'`]/' => 'string',
        '/^\d/' => 'number',
    ];

    /**
     * @param  VueFile  $file
     * @param  ScriptTypeReader  $types
     * @param  array<string, string>  $givenTypes  the types the list gives for names whose type the code does not write
     */
    public function __construct(
        private VueFile $file,
        private ScriptTypeReader $types,
        private array $givenTypes = [],
    ) {}

    /**
     * The type the list gives for the name.
     */
    public function givenTypeOf(string $name): ScriptType|null
    {
        if (isset($this->givenTypes[$name])) {
            return $this->type($this->givenTypes[$name]);
        }

        return null;
    }

    /**
     * What the name stands for; none when the script does not say it in a way that can be moved.
     */
    public function valueOf(string $name): ScriptValue|null
    {
        if ($this->file->importOf($name) !== null) {
            return new ScriptValue(ScriptRole::Import);
        }

        $propertyType = $this->properties()[$name] ?? null;

        if ($propertyType !== null) {
            return new ScriptValue(ScriptRole::Value, $propertyType);
        }

        $givenType = $this->givenTypeOf($name);

        return $this->function($name)
            ?? $this->constant($name)
            ?? ($givenType === null ? null : new ScriptValue(ScriptRole::Value, $givenType));
    }

    /**
     * What an event of the file hands on, by its name; none when the file emits no such event.
     *
     * @param  string  $name
     * @return list<ScriptType>|null
     */
    public function eventOf(string $name): array|null
    {
        $written = $this->typeArgumentOf('defineEmits');
        $event = $written === null ? null : $this->types->fieldOf($written, $name);

        if ($event === null) {
            return null;
        }

        return $this->parametersIn((string) ScriptText::within($event->written, 0));
    }

    /**
     * The type of a prop of the file; none when it has no such prop.
     */
    public function propertyOf(string $name): ScriptType|null
    {
        return $this->properties()[$name] ?? null;
    }

    /**
     * The type of a path of fields that starts at a name, such as `reader.sections`; none when a part of it cannot be read.
     *
     * @param  string  $path
     * @param  array<string, ScriptType>  $scope  the types of the names the template gives itself
     * @return ScriptType|null
     */
    public function typeOf(string $path, array $scope = []): ScriptType|null
    {
        if (preg_match('/^[A-Za-z_$][\w$]*(?:(?:\?\.|!?\.)\w+)*!?$/', $path) !== 1) {
            return null;
        }

        $names = preg_split('/\?\.|!?\.|!$/', $path, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $first = (string) array_shift($names);
        $type = $first === 'props' ? $this->typeArgumentOf('defineProps') : $scope[$first] ?? $this->valueOf($first)?->type;

        foreach ($names as $name) {
            $type = $type === null ? null : $this->types->fieldOf($type, $name);
        }

        return $type;
    }

    /**
     * The statement that declares a constant or a function of the script; none for a name declared in another way.
     */
    public function declarationOf(string $name): ScriptDeclaration|null
    {
        $pattern = "~^((?://[^\\n]*\\n)*|/\\*\\*(?:(?!\\*/).)*\\*/\\n)(?=(?:const {$name}\\b|(?:async )?function {$name}\\())~ms";

        if (preg_match($pattern, $this->file->code, $match, PREG_OFFSET_CAPTURE) !== 1) {
            return null;
        }

        $start = $match[0][1] + strlen($match[0][0]);
        $rest = substr($this->file->code, $start);
        $end = preg_match('/^(?:\}|const [^\n]*;|[)\]}][^\n]*;)$/m', $rest, $last, PREG_OFFSET_CAPTURE);

        if ($end !== 1) {
            return null;
        }

        $code = substr($rest, 0, $last[0][1] + strlen($last[0][0]));

        return new ScriptDeclaration($name, $code, $match[1][0], $match[0][1], $start + strlen($code));
    }

    /**
     * The props of the file; one with a default is always there.
     *
     * @return array<string, ScriptType>
     */
    private function properties(): array
    {
        $type = $this->typeArgumentOf('defineProps');
        $fields = $type === null ? [] : $this->types->fieldsOf($type);
        $hasDefaults = preg_match('/withDefaults\(/', $this->file->code, $match, PREG_OFFSET_CAPTURE) === 1;

        if (! $hasDefaults) {
            return $fields;
        }

        $arguments = ScriptText::split((string) ScriptText::within($this->file->code, $match[0][1] + strlen('withDefaults')), ',');

        $defaults = Option::fromArraysValue($arguments, 1)->map(self::defaultsIn(...))->getOrElse([]);

        foreach ($defaults as $default) {
            $name = trim(explode(':', $default)[0]);

            if (isset($fields[$name])) {
                $fields[$name] = $fields[$name]->present();
            }
        }

        return $fields;
    }

    /**
     * The values withDefaults gives, one per field, from the code of its second argument.
     *
     * @param  string  $argument
     * @return list<string>
     */
    private static function defaultsIn(string $argument): array
    {
        return ScriptText::split(trim($argument, '{} '), ',');
    }

    /**
     * The type a macro of Vue is given between its angle brackets.
     */
    private function typeArgumentOf(string $macro): ScriptType|null
    {
        $isFound = preg_match("/\\b{$macro}(?=<)/", $this->file->code, $match, PREG_OFFSET_CAPTURE) === 1;

        if (! $isFound) {
            return null;
        }

        return $this->type((string) ScriptText::within($this->file->code, $match[0][1] + strlen($macro)));
    }

    /**
     * @param  string  $name
     * @return ScriptValue|null
     */
    private function function(string $name): ScriptValue|null
    {
        $isFound = preg_match("/^(?:async )?function {$name}(?=\\()/m", $this->file->code, $match, PREG_OFFSET_CAPTURE) === 1;

        if (! $isFound) {
            return null;
        }

        $parameters = (string) ScriptText::within($this->file->code, $match[0][1] + strlen($match[0][0]));

        return new ScriptValue(ScriptRole::Action, parameters: $this->parametersIn($parameters));
    }

    /**
     * What a constant of the script holds: a reference a template can change, a value worked out from others, or the function that emits
     * its events.
     */
    private function constant(string $name): ScriptValue|null
    {
        if (preg_match("/^(?:const|let) {$name} = (\\w*)(.*)/ms", $this->file->code, $match) !== 1) {
            return null;
        }

        $written = str_starts_with($match[2], '<') ? $this->type((string) ScriptText::within($match[2], 0)) : null;
        $type = $this->givenTypeOf($name) ?? $written;

        return match ($match[1]) {
            'defineEmits' => new ScriptValue(ScriptRole::Emitter),
            'ref', 'shallowRef', 'defineModel' => new ScriptValue(ScriptRole::Model, $type ?? $this->writtenType($match[2])),
            'computed' => new ScriptValue(ScriptRole::Value, $type ?? $this->returnedType($match[2])),
            default => $type === null ? null : new ScriptValue(ScriptRole::Value, $type),
        };
    }

    /**
     * The type of the plain value a reference starts with.
     */
    private function writtenType(string $code): ScriptType|null
    {
        $value = trim((string) ScriptText::within($code, 0));
        $type = array_find(self::WRITTEN_TYPES, static fn (string $type, string $pattern): bool => preg_match($pattern, $value) === 1);

        if ($type === null) {
            return null;
        }

        return $this->type($type);
    }

    /**
     * The type of what the function of a computed value returns: the one it declares, that of the field it reads, or a yes or no.
     */
    private function returnedType(string $code): ScriptType|null
    {
        $function = trim((string) ScriptText::within($code, 0), " \n,");

        if (preg_match('/^\(\): (.+?) =>/s', $function, $declared) === 1) {
            return $this->type($declared[1]);
        }

        $returned = trim(MatchRemover::remove('/^\(\) =>\s*/', $function));
        $path = MatchRemover::remove('/\.value\b/', $returned);

        if ($this->isQuestion($returned)) {
            return $this->type('boolean');
        }

        return $this->typeOf($path);
    }

    /**
     * Whether the code compares or denies, and so is true or false.
     */
    private function isQuestion(string $code): bool
    {
        do {
            $outer = $code;
            $code = MatchRemover::remove('/\([^()]*\)|\{[^{}]*\}/', $outer);
        } while ($code !== $outer);

        return ! str_contains($code, ' ? ') && preg_match('/^!|[=!]==|\s[<>]=?\s/', $code) === 1;
    }

    /**
     * @param  string  $code
     * @return list<ScriptType>
     */
    private function parametersIn(string $code): array
    {
        $parameters = [];

        foreach (array_filter(ScriptText::split($code, ',')) as $parameter) {
            $parameters[] = $this->type($parameter);
        }

        return $parameters;
    }

    /**
     * @param  string  $written
     * @return ScriptType
     */
    private function type(string $written): ScriptType
    {
        return new ScriptType(trim($written), $this->file->path);
    }
}
