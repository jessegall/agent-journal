<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Steps;

use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\ExtensionRoot;
use Illuminate\Support\Str;
use Override;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorStep;
use Tools\Refactoring\PHP\Support\Vue\VueFile;
use Tools\Refactoring\PHP\Support\Vue\VueImport;

/**
 * Points each import of a moved class's screen type, or of the limits of its fields, at the generated module of the
 * domain it moved to.
 */
final readonly class MoveTypeImportsStep implements RefactorStep
{
    /**
     * Where the generated module of each domain is imported from.
     */
    private const string MODULES = '@generated/types/';

    /**
     * @param  array<string, string>  $moves  old full class name to new full class name
     * @param  array<string, string>  $namespaces
     */
    public function __construct(private array $moves, private array $namespaces = []) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function __invoke(CodebaseTree $tree): void
    {
        $targets = $this->targets();

        if ($targets === []) {
            return;
        }

        foreach ($tree->frontendFiles() as $file) {
            $code = $file->committedCode();
            $rewritten = self::rewritten(new VueFile($file->path, $code), $targets);

            if ($rewritten !== $code) {
                $file->rewriteText($rewritten);
            }
        }
    }

    /**
     * The module and name each type that changes modules goes to, by its old module and name.
     *
     * @return array<string, array<string, array{string, string}>>
     */
    private function targets(): array
    {
        $targets = [];

        foreach ($this->moves as $old => $new) {
            $from = $this->moduleOf($old, array_keys($this->namespaces));
            $to = $this->moduleOf($new, array_values($this->namespaces));

            if ($from === $to) {
                continue;
            }

            $oldName = ClassNameText::shortName($old);
            $newName = ClassNameText::shortName($new);

            $targets[$from][$oldName] = [$to, $newName];
            $targets[$from][self::limitsOf($oldName)] = [$to, self::limitsOf($newName)];
        }

        return $targets;
    }

    /**
     * The name of the constant with the limits of a Data's fields.
     */
    private static function limitsOf(string $name): string
    {
        return Str::camel(Str::beforeLast($name, 'Data')).'Limits';
    }

    /**
     * The generated module of the class: core for the app's, the domain's name for a domain's, and both names for a
     * domain of an extension of several.
     *
     * @param  string  $class
     * @param  list<string>  $namespaces
     * @return string
     */
    private function moduleOf(string $class, array $namespaces): string
    {
        [$first, $second, $third] = [...explode('\\', $class), '', ''];

        if ($first === 'App') {
            return 'core';
        }

        if ($first === 'Domain' || $first === 'Extension') {
            return strtolower($second === 'Core' ? $third : $second);
        }

        $namespace = array_find($namespaces, static fn (string $prefix): bool => str_starts_with($class, $prefix));
        $root = ExtensionRoot::of($namespace ?? $first);

        return strtolower(DomainFolder::nameIn($root, $class));
    }

    /**
     * The file's code with the imports of moved types pointed at their new modules.
     *
     * @param  VueFile  $file
     * @param  array<string, array<string, array{string, string}>>  $targets
     * @return string
     */
    private static function rewritten(VueFile $file, array $targets): string
    {
        $code = $file->code;

        foreach (array_reverse($file->imports()) as $import) {
            $module = Str::after($import->specifier, self::MODULES);

            if (str_starts_with($import->specifier, self::MODULES) && isset($targets[$module])) {
                $statements = self::statementsOf($import, $targets[$module]);

                $code = substr_replace($code, $statements, $import->start, $import->end - $import->start);
            }
        }

        return $code;
    }

    /**
     * The import written as one statement for each module its names come from now.
     *
     * @param  VueImport  $import
     * @param  array<string, array{string, string}>  $moved
     * @return string
     */
    private static function statementsOf(VueImport $import, array $moved): string
    {
        $names = [];

        foreach ($import->named as $written) {
            $name = Str::before(Str::chopStart($written, 'type '), ' as ');
            [$module, $newName] = $moved[$name] ?? [Str::after($import->specifier, self::MODULES), $name];
            $isAliased = str_contains($written, ' as ');
            $renamed = $name === $newName || $isAliased ? $newName : "{$newName} as {$name}";

            $names[$module][] = str_replace($name, $renamed, $written);
        }

        $statements = '';
        $type = $import->isType ? 'type ' : '';

        foreach ($names as $module => $given) {
            $list = implode(', ', $given);
            $from = self::MODULES.$module;

            $statements .= "import {$type}{ {$list} } from \"{$from}\";\n";
        }

        return $statements;
    }
}
