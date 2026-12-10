<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Deprecated\Settings\Contracts\Setting;
use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\Stmt\Use_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Support\PageComponentLoadScan;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * What one file gives the dead code check: the types it declares, every class it names, the members it calls, the
 * public methods and functions it declares, its artisan signature, the event each listener listens to, its route names,
 * config keys, settings and component paths. DeadCode judges them across files and reads the non-PHP files beside them.
 *
 * @extends ArchitectureValidator<array{types: list<string>, names: list<string>, members: list<string>,
 *     declarations: list<array{int, string, string}>, isTypeScript: bool, artisan: array<string, string>,
 *     listeners: array<string, string>, routes: list<string>, config: list<string>, components: list<string>,
 *     settings: array<string, string>}>
 */
final readonly class DeadCodeValidator extends ArchitectureValidator
{
    public function key(): string
    {
        return 'dead-code:1';
    }

    public function collect(ParsedFile $file): array
    {
        $statements = $file->writtenStatements;
        $types = [];
        $declarations = [];
        $artisan = [];
        $listeners = [];
        $settings = [];
        $isTypeScript = false;
        $listenerFolder = str_contains($file->path, '/Listeners/');

        foreach (NodeIndex::findInstanceOf($statements, ClassLike::class) as $class) {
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
                $isSetting = self::declaresSetting($property);

                foreach ($property->props as $field) {
                    if ($isSetting) {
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
                    $listeners[self::fullNameOf($parameter)] = $type;
                }

                $isFrameworkMethod = in_array($name, ['handle', 'boot', 'register', 'rules'], true);

                if (! str_starts_with($name, '__') && ! $isFrameworkMethod) {
                    $declarations[] = [$method->getStartLine(), $type, $name];
                }
            }
        }

        foreach (NodeIndex::findInstanceOf($statements, Function_::class) as $function) {
            $declarations[] = [$function->getStartLine(), '', $function->name->toString()];
        }

        $members = self::membersIn($file->code);

        foreach (NodeIndex::findInstanceOf($statements, FuncCall::class) as $call) {
            if ($call->name instanceof Name) {
                $members[] = $call->name->getLast();
            }
        }

        $strings = NodeIndex::findInstanceOf($statements, String_::class);
        $componentPaths = array_filter($strings, PageComponentLoadScan::isComponentPath(...));

        return [[
            'types' => $types,
            'names' => self::namesIn($statements),
            'members' => array_values(array_unique($members)),
            'declarations' => $declarations,
            'isTypeScript' => $isTypeScript,
            'artisan' => $artisan,
            'listeners' => $listeners,
            'routes' => self::routes($file, $statements),
            'config' => self::config($file, $statements),
            'settings' => $settings,
            'components' => array_values(array_map(self::valueOf(...), $componentPaths)),
        ]];
    }

    /**
     * Every name one file calls, names or reads as a member (after ->, ::, ?->) or writes as a quoted word.
     *
     * @return list<string>
     */
    private static function membersIn(string $code): array
    {
        self::regexMatchAll('/(?:->|::|\?->)(\w+)|[\'"](\w+)[\'"]/', $code, $matches);
        $names = array_filter([...$matches[1], ...$matches[2]], self::isNotEmpty(...));

        return array_values(array_unique($names));
    }

    private static function isNotEmpty(string $name): bool
    {
        return $name !== '';
    }

    private static function valueOf(String_ $string): string
    {
        return $string->value;
    }

    private static function fullNameOf(Name $name): string
    {
        $resolved = $name->getAttribute('resolvedName');

        return $resolved instanceof Name ? $resolved->toString() : $name->toString();
    }

    private static function declaresSetting(Property $property): bool
    {
        if (! $property->isPublic() || ! $property->type instanceof Name) {
            return false;
        }

        $type = $property->type->getAttribute('resolvedName');

        return $type instanceof Name && ParsedFile::matchesType($type->toString(), Setting::class);
    }

    /**
     * Every class a file names: imports, types, attributes, ::class and static calls, by full name.
     *
     * @param  list<Node>  $statements
     * @return list<string>
     */
    private static function namesIn(array $statements): array
    {
        $names = array_map(self::fullNameOf(...), NodeIndex::findInstanceOf($statements, Name::class));
        array_push($names, ...self::docCommentNamesIn($statements));

        return array_values(array_unique($names));
    }

    /**
     * The classes doc comments name, such as list<Word>, resolved through the file's imports or its own namespace.
     *
     * @param  list<Node>  $statements
     * @return list<string>
     */
    private static function docCommentNamesIn(array $statements): array
    {
        $namespace = NodeIndex::findFirstInstanceOf($statements, Namespace_::class)?->name?->toString() ?? '';
        $imports = [];

        foreach (NodeIndex::findInstanceOf($statements, Use_::class) as $use) {
            foreach ($use->uses as $item) {
                $imports[$item->getAlias()->toString()] = $item->name->toString();
            }
        }

        $names = [];

        foreach (NodeIndex::find($statements, self::hasDocComment(...)) as $node) {
            self::regexMatchAll('/(?<![\\\\\w$])[A-Z]\w*/', $node->getDocComment()->getText(), $words);

            foreach ($words[0] as $word) {
                $names[] = $imports[$word] ?? "{$namespace}\\{$word}";
            }
        }

        return $names;
    }

    private static function hasDocComment(Node $node): bool
    {
        return $node->getDocComment() !== null;
    }

    /**
     * @param  list<Node>  $statements
     * @return list<string>
     */
    private static function routes(ParsedFile $file, array $statements): array
    {
        if (! str_contains($file->path, '/routes/')) {
            return [];
        }

        $names = [];
        $prefixes = [];
        $groups = [];
        $calls = [
            ...NodeIndex::findInstanceOf($statements, MethodCall::class),
            ...NodeIndex::findInstanceOf($statements, StaticCall::class),
        ];

        foreach ($calls as $call) {
            if (! self::calls($call, 'group')) {
                continue;
            }

            foreach ($call->getArgs() as $argument) {
                if ($argument->value instanceof Closure) {
                    $prefixes[] = [$argument->value, self::groupPrefix($call, $groups)];
                }
            }
        }

        foreach ($calls as $call) {
            $isGroupName = isset($groups[$call->getStartTokenPos()]);

            if (! $call instanceof MethodCall || ! self::calls($call, 'name') || $isGroupName) {
                continue;
            }

            $argument = $call->getArgs()[0]->value ?? null;

            if (! $argument instanceof String_) {
                continue;
            }

            $name = '';

            foreach ($prefixes as [$closure, $prefix]) {
                if (self::encloses($closure, $call)) {
                    $name .= $prefix;
                }
            }

            $names[] = $name.$argument->value;
        }

        return $names;
    }

    private static function encloses(Closure $closure, Node $call): bool
    {
        return $closure->getStartTokenPos() < $call->getStartTokenPos()
            && $call->getEndTokenPos() < $closure->getEndTokenPos();
    }

    private static function calls(MethodCall|StaticCall $call, string $method): bool
    {
        $isNamed = $call->name instanceof Identifier && $call->name->toString() === $method;

        return $isNamed && ! $call->isFirstClassCallable();
    }

    /**
     * @param  array<int, true>  $groups
     */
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
        $name = pathinfo($file->path, PATHINFO_FILENAME);

        foreach ($statements as $statement) {
            if (! $statement instanceof Return_ || ! $statement->expr instanceof Array_) {
                continue;
            }

            foreach ($statement->expr->items as $item) {
                if ($item->key instanceof String_) {
                    $keys[] = $name.'.'.$item->key->value;
                }
            }
        }

        return $keys;
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase {};
    }
}
