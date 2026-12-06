<?php

declare(strict_types=1);

use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * @implements FileScan<array{types: list<string>, names: list<string>, members: list<string>,
 *     declarations: list<array{int, string, string}>, isTypeScript: bool, artisan: array<string, string>,
 *     listeners: array<string, string>, routes: list<string>, config: list<string>}>
 */
final readonly class DeadCodeFileScan implements FileScan
{
    public function key(): string
    {
        return 'dead-code-'.sha1_file(__DIR__.'/dead-code.php');
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $statements = toolTree($file->path, $file->code);
        $types = [];
        $declarations = [];
        $artisan = [];
        $listeners = [];
        $isTypeScript = false;
        $listenerFolder = str_contains($file->path, '/Listeners/');

        foreach ($finder->findInstanceOf($statements, ClassLike::class) as $class) {
            $type = $class->namespacedName?->toString();

            if ($type === null) {
                continue;
            }

            $types[] = $type;

            foreach ($class->attrGroups as $group) {
                foreach ($group->attrs as $attribute) {
                    $isTypeScript = $isTypeScript || $attribute->name->getLast() === 'TypeScript';
                }
            }

            foreach ($class->getProperties() as $property) {
                foreach ($property->props as $field) {
                    if ($field->name->toString() === 'signature' && $field->default instanceof String_) {
                        $signature = strtok(trim($field->default->value), " \t\n\r");

                        if ($signature !== false) {
                            $artisan[$type] = $signature;
                        }
                    }
                }
            }

            foreach ($class->getMethods() as $method) {
                if (! $method->isPublic()) {
                    continue;
                }

                $name = $method->name->toString();
                $parameter = $method->params[0]->type ?? null;

                if ($listenerFolder && $name === 'handle' && $parameter instanceof Name) {
                    $resolved = $parameter->getAttribute('resolvedName');
                    $event = $resolved instanceof Name ? $resolved->toString() : $parameter->toString();
                    $listeners[$event] = $type;
                }

                if (! str_starts_with($name, '__') && ! in_array($name, ['handle', 'boot', 'register', 'rules'], true)) {
                    $declarations[] = [$method->getStartLine(), $type, $name];
                }
            }
        }

        foreach ($finder->findInstanceOf($statements, Function_::class) as $function) {
            $declarations[] = [$function->getStartLine(), '', $function->name->toString()];
        }

        $members = namedMembersIn($file->path, $file->code, $statements);

        foreach ($finder->findInstanceOf($statements, Node\Expr\FuncCall::class) as $call) {
            if ($call->name instanceof Name) {
                $members[] = $call->name->getLast();
            }
        }

        return [[
            'types' => $types,
            'names' => namesIn($statements, $finder),
            'members' => array_values(array_unique($members)),
            'declarations' => $declarations,
            'isTypeScript' => $isTypeScript,
            'artisan' => $artisan,
            'listeners' => $listeners,
            'routes' => self::routes($file, $statements, $finder),
            'config' => self::config($file, $statements),
        ]];
    }

    /**
     * @param  list<Node>  $statements
     * @return list<string>
     */
    private static function routes(ParsedFile $file, array $statements, NodeFinder $finder): array
    {
        if (! str_contains($file->path, '/routes/')) {
            return [];
        }

        $names = [];

        foreach ($finder->findInstanceOf($statements, MethodCall::class) as $call) {
            if (! $call->name instanceof Identifier || $call->name->toString() !== 'name' || $call->isFirstClassCallable()) {
                continue;
            }

            $argument = $call->getArgs()[0]->value ?? null;

            if ($argument instanceof String_ && ! str_ends_with($argument->value, '.')) {
                $names[] = $argument->value;
            }
        }

        return $names;
    }

    /**
     * @param  list<Node>  $statements
     * @return list<string>
     */
    private static function config(ParsedFile $file, array $statements): array
    {
        if (! str_contains($file->path, '/config/')) {
            return [];
        }

        $keys = [];

        foreach ($statements as $statement) {
            if (! $statement instanceof Return_ || ! $statement->expr instanceof Array_) {
                continue;
            }

            foreach ($statement->expr->items as $item) {
                if ($item->key instanceof String_) {
                    $keys[] = pathinfo($file->path, PATHINFO_FILENAME).'.'.$item->key->value;
                }
            }
        }

        return $keys;
    }
}
