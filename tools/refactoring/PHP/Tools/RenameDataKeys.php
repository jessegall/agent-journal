<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TakesArguments;

/**
 * Renames the array keys that fill a Data class through Class::from([...]), collect or validateAndCreate, after its
 * properties were renamed: the tree says which array feeds which class, so a key of another class stays. Given as
 * lines `property Full\Class\Name old new`, from a --list file or as arguments.
 */
final class RenameDataKeys extends RefactorTool implements TakesArguments
{
    /**
     * The methods that fill a Data class from an array.
     */
    private const array FILLING_METHODS = ['from', 'collect', 'validateAndCreate', 'optional'];

    // ----------[ Steps ]----------

    /**
     * @param  array<string, array<string, string>>  $renames  class => old key => new key
     */
    public function __construct(private readonly array $renames) {}

    public static function fromArguments(array $arguments): static
    {
        $words = [];

        foreach ($arguments as $argument) {
            array_push($words, ...array_values(array_filter(preg_split('/\s+/', trim($argument)) ?: [])));
        }

        $renames = [];

        foreach (array_chunk($words, 4) as $chunk) {
            if (count($chunk) === 4 && $chunk[0] === 'property') {
                $renames[ltrim($chunk[1], '\\')][$chunk[2]] = $chunk[3];
            }
        }

        return new self($renames);
    }

    protected function steps(): array
    {
        return [$this->renameKeys(...)];
    }

    private function renameKeys(CodebaseTree $tree): void
    {
        $words = array_map(ClassNameText::shortName(...), array_keys($this->renames));
        $isFilling = static fn (StaticCall $call): bool => $call->name instanceof Identifier
            && in_array($call->name->toString(), self::FILLING_METHODS, true);

        foreach ($tree->nodesOf(StaticCall::class, $words, $isFilling) as [$file, $call]) {
            $class = self::calledClass($call);
            $isRenamed = $class !== null && isset($this->renames[$class]) && ! $call->isFirstClassCallable()
                && ! str_contains($file->path, '/migrations/');

            if (! $isRenamed) {
                continue;
            }

            foreach ($call->getArgs() as $argument) {
                if ($this->renameIn($argument->value, $this->renames[$class])) {
                    $file->markChanged();
                }
            }
        }
    }

    private static function calledClass(StaticCall $call): string|null
    {
        if (! $call->class instanceof Node\Name) {
            return null;
        }

        if (! in_array($call->class->toLowerString(), ['self', 'static'], true)) {
            return CodebaseTree::resolvedNameOf($call->class);
        }

        $node = $call->getAttribute('parent');

        while ($node instanceof Node && ! $node instanceof ClassLike) {
            $node = $node->getAttribute('parent');
        }

        return $node instanceof ClassLike ? $node->namespacedName?->toString() : null;
    }

    /**
     * Renames the keys of an array literal, also one wrapped in a call such as array_filter([...]) or a list of such
     * arrays; answers whether it renamed any.
     *
     * @param  array<string, string>  $renamed
     */
    private function renameIn(Expr $value, array $renamed): bool
    {
        if ($value instanceof FuncCall) {
            $changes = array_map(fn (Arg $argument) => $this->renameIn($argument->value, $renamed), $value->getArgs());

            return in_array(true, $changes, true);
        }

        if (! $value instanceof Array_) {
            return false;
        }

        $isChanged = false;

        foreach ($value->items as $item) {
            if ($item->key instanceof String_ && isset($renamed[$item->key->value])) {
                $item->key = new String_($renamed[$item->key->value], ['kind' => $item->key->getAttribute('kind')]);
                $isChanged = true;
            } elseif ($item->key === null && $item->value instanceof Array_) {
                $isChanged = $this->renameIn($item->value, $renamed) || $isChanged;
            }
        }

        return $isChanged;
    }
}
