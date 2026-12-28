<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Domains\Contracts\DomainApi;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\Stmt\Use_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Support\DeadCode;
use Tests\Architecture\Validators\Pages\PageComponentLoadScan;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * What one file gives the dead code check: the types it declares, every class it names, the members it calls, the
 * methods it calls on an object, the public methods and functions it declares, the contracts of an Api, its artisan
 * signature, the event each listener listens to, its route names, config keys, settings and component paths. DeadCode
 * judges them across files and reads the non-PHP files beside them.
 *
 * @phpstan-type DeadCodeFacts array{types: list<string>, names: list<string>, members: list<string>,
 *     objectCalls: list<string>, declarations: list<array{int, string, string}>, apis: list<string>,
 *     isTypeScript: bool, artisan: array<string, string>, listeners: array<string, string>, routes: list<string>,
 *     config: list<string>, components: list<string>, settings: array<string, string>}
 *
 * @extends CodeValidator<DeadCodeFacts>
 */
final readonly class DeadCodeValidator extends CodeValidator
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'dead-code:2';
    }

    /**
     * All that starts the application, and the configuration of packages the project's own overrides.
     *
     * @return list<string>
     */
    #[Override]
    public function alsoReads(): array
    {
        return DeadCode::filesRead(base_path());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $statements = $file->writtenStatements;
        $types = [];
        $apis = [];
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

            if ($class instanceof Interface_ && array_any($class->extends, self::isDomainApi(...))) {
                $apis[] = $type;
            }

            // The contract of an Api declares its methods, so they are judged there and not in the class behind it.
            $isDomainApi = $class instanceof Class_ && array_any($class->implements, self::isDomainApi(...));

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
                    $listeners[self::fullNameOf($parameter)] = $type;
                }

                $isFrameworkMethod = in_array($name, ['handle', 'boot', 'register', 'rules'], true);

                if (! str_starts_with($name, '__') && ! $isFrameworkMethod && ! $isDomainApi) {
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

        return [
            [
                'types' => $types,
                'names' => self::namesIn($statements),
                'members' => array_values(array_unique($members)),
                'objectCalls' => self::objectCallsIn($statements),
                'declarations' => $declarations,
                'apis' => $apis,
                'isTypeScript' => $isTypeScript,
                'artisan' => $artisan,
                'listeners' => $listeners,
                'routes' => self::routes($file, $statements),
                'config' => self::config($file, $statements),
                'settings' => $settings,
                'components' => array_values(array_map(self::valueOf(...), $componentPaths)),
            ],
        ];
    }

    /**
     * Every name one file calls, names or reads as a member (after ->, ::, ?->) or writes as a quoted word.
     *
     * @param  string  $code
     * @return list<string>
     */
    private static function membersIn(string $code): array
    {
        self::regexMatchAll('/(?:->|::|\?->)(\w+)|[\'"](\w+)[\'"]/', $code, $matches);

        $names = array_filter([...$matches[1], ...$matches[2]], self::isNotEmpty(...));

        return array_values(array_unique($names));
    }

    /**
     * The name of every method one file calls on an object.
     *
     * @param  list<Node>  $statements
     * @return list<string>
     */
    private static function objectCallsIn(array $statements): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($statements, MethodCall::class) as $call) {
            if ($call->name instanceof Identifier) {
                $names[] = $call->name->toString();
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * @param  string  $name
     * @return bool
     */
    private static function isNotEmpty(string $name): bool
    {
        return $name !== '';
    }

    /**
     * @param  String_  $string
     * @return string
     */
    private static function valueOf(String_ $string): string
    {
        return $string->value;
    }

    /**
     * @param  Name  $name
     * @return string
     */
    private static function fullNameOf(Name $name): string
    {
        $resolved = $name->getAttribute('resolvedName');

        if ($resolved instanceof Name) {
            return $resolved->toString();
        }

        return $name->toString();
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

        array_push($names, ...self::documentCommentNamesIn($statements));

        return array_values(array_unique($names));
    }

    /**
     * The classes doc comments name, such as list<Word>, resolved through the file's imports or its own namespace.
     *
     * @param  list<Node>  $statements
     * @return list<string>
     */
    private static function documentCommentNamesIn(array $statements): array
    {
        $namespace = NodeIndex::findFirstInstanceOf($statements, Namespace_::class)?->name?->toString() ?? '';
        $imports = [];

        foreach (NodeIndex::findInstanceOf($statements, Use_::class) as $use) {
            foreach ($use->uses as $item) {
                $imports[$item->getAlias()->toString()] = $item->name->toString();
            }
        }

        $names = [];

        foreach (NodeIndex::find($statements, self::hasDocumentComment(...)) as $node) {
            self::regexMatchAll('/(?<![\\\\\w$])[A-Z]\w*/', $node->getDocComment()->getText(), $words);

            foreach ($words[0] as $word) {
                $names[] = $imports[$word] ?? "{$namespace}\\{$word}";
            }
        }

        return $names;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function hasDocumentComment(Node $node): bool
    {
        return $node->getDocComment() !== null;
    }

    /**
     * @param  ParsedFile  $file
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

    /**
     * @param  Closure  $closure
     * @param  Node  $call
     * @return bool
     */
    private static function encloses(Closure $closure, Node $call): bool
    {
        return $closure->getStartTokenPos() < $call->getStartTokenPos()
            && $call->getEndTokenPos() < $closure->getEndTokenPos();
    }

    /**
     * @param  MethodCall|StaticCall  $call
     * @param  string  $method
     * @return bool
     */
    private static function calls(MethodCall|StaticCall $call, string $method): bool
    {
        $isNamed = $call->name instanceof Identifier && $call->name->toString() === $method;

        return $isNamed && ! $call->isPartialFunctionApplication();
    }

    /**
     * @param  MethodCall|StaticCall  $call
     * @param  array<int, true>  $groups
     * @return string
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
     * @param  ParsedFile  $file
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

    /**
     * Whether the interface is the engine's contract of a domain's Api, or one that extends it.
     */
    private static function isDomainApi(Name $interface): bool
    {
        return ParsedFile::matchesType(self::fullNameOf($interface), DomainApi::class);
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: which public methods count as declared, and which of an Api's
     * have a caller.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            #[TimeLimit(seconds: 60, reason: 'It follows every name of the project from what the framework reaches.')]
            public function test_the_running_project_reaches_every_class_command_and_frontend_file(): void
            {
                $findings = DeadCode::of(base_path());

                $this->assertNoResults(array_keys($findings['classes']), 'Delete it: ');
                $this->assertNoResults(array_keys($findings['commands']), 'Give it a way in, or delete it: ');
                $this->assertNoResults($findings['frontend'], 'Delete it, or use it: ');
            }

            #[TimeLimit(seconds: 60, reason: 'It reads every file of the project.')]
            public function test_another_domain_calls_every_method_of_an_api(): void
            {
                $unused = DeadCode::unusedApiMethodsIn(base_path());

                $this->assertNoResults($unused, 'Nobody outside its domain calls it, so delete it: ');
            }

            public function test_a_method_of_an_api_lives_by_another_domain_or_the_example_extension_alone(): void
            {
                $contract = base_path('tests/Fixtures/DeadCode/domain/Lamps/src/Contracts/LampsApi.php');

                $this->assertSame(
                    ["{$contract}:17:LampsApi::create", "{$contract}:21:LampsApi::repair"],
                    DeadCode::unusedApiMethodsIn(base_path('tests/Fixtures/DeadCode')),
                );
            }

            public function test_a_method_of_a_domain_api_is_never_declared_as_dead_and_other_methods_are(): void
            {
                $fixture = ParsedFile::fromPath(base_path('tests/Fixtures/DeadCode/ApiMethods.php'));
                $facts = new DeadCodeValidator()->collect($fixture);
                $declared = array_column($facts[0]['declarations'], 2);

                $this->assertContains('shout', $declared);
                $this->assertNotContains('noteOf', $declared);
            }
        };
    }
}
