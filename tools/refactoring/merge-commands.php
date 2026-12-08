<?php

declare(strict_types=1);

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\UnionType;
use PhpParser\Node\UseItem;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\RefactoringTool;
use Tools\Refactoring\SourceEdit;

/**
 * Moves every caller of a retired command onto its replacement through the list's argument templates, and lists the
 * rest for a hand fix. Usage: php tools/refactoring/merge-commands.php --list=<file> [--apply] <paths>; a list line
 * reads `Old\Command | New\Command | {name}, Switch::On | Extra\Import`, where {name} or {n} is an old argument.
 */

require __DIR__.'/../../vendor/autoload.php';

final class CommandMergeFixer extends RefactoringTool
{
    /**
     * @param  array<string, array{replacement: string, template: string, imports: list<string>}>  $merges
     */
    public function __construct(private readonly array $merges) {}

    /**
     * The merges of the list file, by the old command's full name.
     *
     * @return array<string, array{replacement: string, template: string, imports: list<string>}>
     */
    public static function mergesIn(string $listFile): array
    {
        $merges = [];

        foreach (file($listFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $fields = array_map(trim(...), explode('|', $line));
            $imports = array_values(array_filter(array_map(trim(...), explode(',', $fields[3] ?? ''))));
            $merges[$fields[0]] = [
                'replacement' => $fields[1],
                'template' => $fields[2],
                'imports' => $imports,
            ];
        }

        return $merges;
    }

    protected function editsOf(ParsedFile $file): array
    {
        if ($this->isRetiredCommandFile($file)) {
            $this->leaveForHand($file, 'belongs to a retired command: remove it');

            return [];
        }

        $edits = [];
        $replaced = [];
        $usedMerges = [];

        foreach (new NodeFinder()->find($file->statements, $this->isRetiredName(...)) as $name) {
            $merge = $this->merges[$name->toString()];
            $use = $this->useOf($name);
            $isMoved = in_array($use, $replaced, true);
            $edit = $isMoved ? null : $this->callerEdit($file, $use, $merge);

            if ($edit === null && ! $isMoved) {
                $this->leaveForHand($file, "uses {$name->toString()} on line {$name->getStartLine()}");

                continue;
            }

            if ($edit !== null) {
                $edits[] = $edit;
                $replaced[] = $use;
            }

            $usedMerges[$name->toString()] = $merge;
        }

        $imports = [];

        foreach ($usedMerges as $retired => $merge) {
            if ($retired !== $merge['replacement']) {
                $edits = [
                    ...$edits,
                    ...$this->unusedImportEdits($file, $retired, $replaced),
                ];
                $edits = [
                    ...$edits,
                    ...$this->commentNameEdits($file, $retired, $merge['replacement']),
                ];
            }
            $imports = [
                ...$imports,
                $merge['replacement'],
                ...$merge['imports'],
            ];
        }

        foreach (array_unique($imports) as $class) {
            $edits = [
                ...$edits,
                ...$this->importEdits($file, $class),
            ];
        }

        return $edits;
    }

    /**
     * Whether the file is one of a retired command's own: it shares the command's namespace.
     */
    private function isRetiredCommandFile(ParsedFile $file): bool
    {
        $namespace = new NodeFinder()->findFirstInstanceOf($file->statements, Namespace_::class);
        $fileNamespace = $namespace?->name?->toString();

        foreach ($this->merges as $retired => $merge) {
            if ($retired === $merge['replacement']) {
                continue;
            }

            if (substr($retired, 0, (int) strrpos($retired, '\\')) === $fileNamespace) {
                return true;
            }
        }

        return false;
    }

    private function isRetiredName(Node $node): bool
    {
        return $node instanceof Name
            && ! $node->getAttribute('parent') instanceof UseItem
            && isset($this->merges[$node->toString()]);
    }

    /**
     * The node a use of the name changes as a whole: a union type, the name itself where it is a type, or its parent.
     */
    private function useOf(Name $name): Node
    {
        $parent = $name->getAttribute('parent');
        $isType = $parent instanceof ClassMethod
            || $parent instanceof Param
            || $parent instanceof Property
            || $parent instanceof NullableType;

        if ($parent instanceof UnionType) {
            return $parent;
        }

        if ($isType) {
            return $name;
        }

        return $parent;
    }

    /**
     * The edit that moves one use of a retired command onto its replacement, none for a use the script cannot move.
     *
     * @param  array{replacement: string, template: string, imports: list<string>}  $merge
     */
    private function callerEdit(ParsedFile $file, Node $use, array $merge): SourceEdit|null
    {
        $shortName = self::shortName($merge['replacement']);

        if ($use instanceof UnionType) {
            return $this->unionEdit($file, $use);
        }

        if ($use instanceof Name) {
            return SourceEdit::replacing($use, $shortName);
        }

        if ($use instanceof ClassConstFetch && $use->name instanceof Identifier && $use->name->toString() === 'class') {
            return SourceEdit::replacing($use, "{$shortName}::class");
        }

        if (! $use instanceof New_ || ! $this->hasPlainArguments($use)) {
            return null;
        }

        $values = $this->argumentValues($file, $use);
        preg_match_all('/\{\w+\}/', $merge['template'], $placeholders);

        if (array_diff($placeholders[0], array_keys($values)) !== []) {
            return null;
        }

        $mapped = strtr($merge['template'], $values);

        return SourceEdit::replacing($use, "new {$shortName}({$mapped})");
    }

    /**
     * The union with each retired command written as its replacement, each type once.
     */
    private function unionEdit(ParsedFile $file, UnionType $union): SourceEdit
    {
        $types = array_map(fn (Node $type) => $type instanceof Name && isset($this->merges[$type->toString()])
            ? self::shortName($this->merges[$type->toString()]['replacement'])
            : $this->codeOf($file, $type), $union->types);

        return SourceEdit::replacing($union, implode('|', array_values(array_unique($types))));
    }

    /**
     * The edits that write the replacement's short name for the retired one in the file's doc comments.
     *
     * @return list<SourceEdit>
     */
    private function commentNameEdits(ParsedFile $file, string $retired, string $replacement): array
    {
        $edits = [];
        $pattern = '/\\b'.preg_quote(self::shortName($retired), '/').'\\b/';

        preg_match_all('#/\*\*.*?\*/#s', $file->code, $comments, PREG_OFFSET_CAPTURE);

        foreach ($comments[0] as [$comment, $commentStart]) {
            preg_match_all($pattern, $comment, $names, PREG_OFFSET_CAPTURE);

            foreach ($names[0] as [$name, $offset]) {
                $start = $commentStart + $offset;
                $edits[] = SourceEdit::between($start, $start + strlen($name), self::shortName($replacement));
            }
        }

        return $edits;
    }

    private static function shortName(string $class): string
    {
        return substr($class, (int) strrpos($class, '\\') + 1);
    }

    /**
     * The call's arguments by placeholder: {n} is its n-th argument, {name} the argument the old command's
     * constructor names so, given by place or by name.
     *
     * @return array<string, string>
     */
    private function argumentValues(ParsedFile $file, New_ $call): array
    {
        $parameters = $this->parameterNamesOf($call);
        $values = [];

        foreach ($this->defaultsOf($call) as $name => $default) {
            $values['{'.$name.'}'] = $default;
        }

        foreach ($call->getArgs() as $index => $argument) {
            $code = $this->codeOf($file, $argument->value);
            $name = $argument->name?->toString() ?? $parameters[$index] ?? (string) $index;
            $values['{'.$index.'}'] = $code;
            $values['{'.$name.'}'] = $code;
        }

        return $values;
    }

    /**
     * The old command's constructor parameter names, in order.
     *
     * @return list<string>
     */
    private function parameterNamesOf(New_ $call): array
    {
        $class = $call->class instanceof Name ? $call->class->toString() : '';
        $constructor = class_exists($class) ? new ReflectionClass($class)->getConstructor() : null;

        return array_map(
            static fn (ReflectionParameter $parameter) => $parameter->getName(),
            $constructor?->getParameters() ?? [],
        );
    }

    /**
     * The old command's optional parameters with their defaults written as code, for a call that leaves one out.
     *
     * @return array<string, string>
     */
    private function defaultsOf(New_ $call): array
    {
        $class = $call->class instanceof Name ? $call->class->toString() : '';
        $constructor = class_exists($class) ? new ReflectionClass($class)->getConstructor() : null;
        $defaults = [];

        foreach ($constructor?->getParameters() ?? [] as $parameter) {
            if ($parameter->isDefaultValueAvailable()) {
                $default = $parameter->getDefaultValue();
                $defaults[$parameter->getName()] = $default === null ? 'null' : var_export($default, true);
            }
        }

        return $defaults;
    }

    private function hasPlainArguments(New_ $call): bool
    {
        foreach ($call->args as $argument) {
            if (! $argument instanceof Arg || $argument->unpack) {
                return false;
            }
        }

        return true;
    }

    private function codeOf(ParsedFile $file, Node $node): string
    {
        $length = $node->getEndFilePos() - $node->getStartFilePos() + 1;

        return substr($file->code, $node->getStartFilePos(), $length);
    }
}

$listOption = array_values(array_filter($argv, static fn (string $argument) => str_starts_with($argument, '--list=')));
$listFile = substr($listOption[0] ?? throw new InvalidArgumentException('Name the merges with --list=<file>.'), 7);

exit(new CommandMergeFixer(CommandMergeFixer::mergesIn($listFile))->run($argv));
