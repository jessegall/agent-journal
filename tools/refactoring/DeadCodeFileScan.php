<?php

declare(strict_types=1);

use App\Settings\Contracts\Setting;
use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeFinder;
use Tests\Architecture\Support\PageComponentLoadScan;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * @implements FileScan<array{types: list<string>, names: list<string>, members: list<string>,
 *     declarations: list<array{int, string, string}>, isTypeScript: bool, artisan: array<string, string>,
 *     listeners: array<string, string>, routes: list<string>, config: list<string>, components: list<string>,
 *     settings: array<string, string>}>
 */
final readonly class DeadCodeFileScan implements FileScan
{
    public function key(): string
    {
        return 'dead-code-'.sha1_file(__FILE__).'-'.sha1_file(__DIR__.'/dead-code.php');
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $statements = toolTree($file->path, $file->code);
        $types = [];
        $declarations = [];
        $artisan = [];
        $listeners = [];
        $settings = [];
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
                $settingField = self::declaresSetting($property);

                foreach ($property->props as $field) {
                    if ($settingField) {
                        $name = $field->name->toString();
                        $settings[sprintf('%s::$%s', $type, $name)] = $name;
                    }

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

                if (! str_starts_with($name, '__') && ! in_array($name, [
                    'handle',
                    'boot',
                    'register',
                    'rules',
                ], true)) {
                    $declarations[] = [
                        $method->getStartLine(),
                        $type,
                        $name,
                    ];
                }
            }
        }

        foreach ($finder->findInstanceOf($statements, Function_::class) as $function) {
            $declarations[] = [
                $function->getStartLine(),
                '',
                $function->name->toString(),
            ];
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
            'settings' => $settings,
            'components' => array_values(array_map(
                fn (String_ $path) => $path->value,
                array_filter($finder->findInstanceOf($statements, String_::class), PageComponentLoadScan::isComponentPath(...)),
            )),
        ]];
    }

    private static function declaresSetting(Node\Stmt\Property $property): bool
    {
        if (! $property->isPublic() || ! $property->type instanceof Name) {
            return false;
        }

        $type = $property->type->getAttribute('resolvedName');

        return $type instanceof Name && is_a($type->toString(), Setting::class, true);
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
        $prefixes = [];
        $groups = [];
        $calls = [
            ...$finder->findInstanceOf($statements, MethodCall::class),
            ...$finder->findInstanceOf($statements, StaticCall::class),
        ];

        foreach ($calls as $call) {
            if (! self::calls($call, 'group')) {
                continue;
            }

            foreach ($call->getArgs() as $argument) {
                if ($argument->value instanceof Closure) {
                    $prefixes[] = [
                        $argument->value,
                        self::groupPrefix($call, $groups),
                    ];
                }
            }
        }

        foreach ($calls as $call) {
            if (! $call instanceof MethodCall || ! self::calls($call, 'name') || isset($groups[$call->getStartTokenPos()])) {
                continue;
            }

            $argument = $call->getArgs()[0]->value ?? null;

            if (! $argument instanceof String_) {
                continue;
            }

            $name = '';

            foreach ($prefixes as [$closure, $prefix]) {
                if ($closure->getStartTokenPos() < $call->getStartTokenPos() && $call->getEndTokenPos() < $closure->getEndTokenPos()) {
                    $name .= $prefix;
                }
            }

            $names[] = $name.$argument->value;
        }

        return $names;
    }

    private static function calls(MethodCall|StaticCall $call, string $method): bool
    {
        return $call->name instanceof Identifier && $call->name->toString() === $method && ! $call->isFirstClassCallable();
    }

    /** @param array<int, true> $groups */
    private static function groupPrefix(MethodCall|StaticCall $call, array &$groups): string
    {
        $attributes = $call->getArgs()[0]->value ?? null;

        if ($attributes instanceof Array_) {
            foreach ($attributes->items as $item) {
                if ($item->key instanceof String_ && $item->key->value === 'as' && $item->value instanceof String_) {
                    return $item->value->value;
                }
            }
        }

        while ($call instanceof MethodCall || $call instanceof StaticCall) {
            if (self::calls($call, 'name')) {
                $groups[$call->getStartTokenPos()] = true;
                $prefix = $call->getArgs()[0]->value ?? null;

                if ($prefix instanceof String_) {
                    return $prefix->value;
                }
            }

            if ($call instanceof StaticCall) {
                break;
            }

            $call = $call->var;
        }

        return '';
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
