<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\PasswordRequired;
use App\Http\Actions\Contracts\PageCommandDispatcher;
use App\Http\Contracts\RequiresPassword;
use App\Http\Screens\Attributes\PageRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Laravel\Mcp;
use Override;
use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a mark for the password in a place where nothing asks for it, and a marked command that is sent past the two
 * places that do.
 *
 * @extends CodeValidator<array{fact: string, name: string, line: int}>
 */
final readonly class PasswordMarkValidator extends CodeValidator
{
    /**
     * The fact of a class that is marked.
     */
    private const string MARKED = 'marked';

    /**
     * The fact of a marked command a page runs by its name.
     */
    private const string PAGE_COMMAND = 'page-command';

    /**
     * The fact of a method with a mark, which only counts on a class.
     */
    private const string MARKED_METHOD = 'marked-method';

    /**
     * The fact of the form request an endpoint checks: the first one it takes.
     */
    private const string ENDPOINT = 'endpoint';

    /**
     * The fact of a class another one extends, as "class<TAB>parent".
     */
    private const string EXTENDS = 'extends';

    /**
     * The fact of a command that is made and not handed to the dispatcher of pages.
     */
    private const string SENT = 'sent';

    /**
     * The words of the finding on such a command when it is marked.
     */
    private const string PASSED_BY = ' is sent without the password';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'password-marks:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->namespacedName !== null) {
                $facts = [
                    ...$facts,
                    ...self::marksOf($class),
                    ...self::endpointsOf($class),
                    ...self::commandsSentBy($class),
                ];
            }
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $asking = [...self::namesIn($all, self::PAGE_COMMAND), ...self::formsAskedFor($all)];
        $marked = self::namesIn($all, self::MARKED);
        $faults = [];

        foreach ($facts as $path => $ofFile) {
            $file = Str::after($path, base_path().'/');

            foreach ($ofFile as ['fact' => $fact, 'name' => $name, 'line' => $line]) {
                $fault = match (true) {
                    $fact === self::MARKED_METHOD => 'a mark on a method does nothing',
                    $fact === self::MARKED && ! in_array($name, $asking, true) => 'nothing asks for the password here',
                    $fact === self::SENT && in_array($name, $marked, true) => class_basename($name).self::PASSED_BY,
                    default => null,
                };

                if ($fault !== null) {
                    $faults[] = "{$file}:{$line}\t{$fault}";
                }
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'The password is only asked for a form request that is the first one of its endpoint, and for a #[PageCommand]. '
            .'Move the mark there, or give the route RequirePassword::named(…). A marked command is sent by its action address or by '
            .'PageCommandDispatcher; a controller that uses the bus marks its form request in place of the command.';
    }

    // ----------[ Internals ]----------

    /**
     * What the class says of the password, and which class it extends.
     *
     * @param  Class_  $class
     * @return list<array{fact: string, name: string, line: int}>
     */
    private static function marksOf(Class_ $class): array
    {
        $name = (string) $class->namespacedName;
        $facts = [];

        $isNamed = array_any(
            $class->implements,
            static fn (Name $contract): bool => $contract->toString() === RequiresPassword::class,
        );

        if ($isNamed || self::attributesIn($class->attrGroups, PasswordRequired::class) !== []) {
            $facts[] = self::fact(self::MARKED, $name, $class);

            if (self::attributesIn($class->attrGroups, PageCommand::class) !== []) {
                $facts[] = self::fact(self::PAGE_COMMAND, $name, $class);
            }
        }

        foreach ($class->getMethods() as $method) {
            if (self::attributesIn($method->attrGroups, PasswordRequired::class) !== []) {
                $facts[] = self::fact(self::MARKED_METHOD, $name, $method);
            }
        }

        if ($class->extends !== null) {
            $facts[] = self::fact(self::EXTENDS, "{$name}\t{$class->extends->toString()}", $class);
        }

        return $facts;
    }

    /**
     * The form request a page names, and the first one each public method takes.
     *
     * @param  Class_  $class
     * @return list<array{fact: string, name: string, line: int}>
     */
    private static function endpointsOf(Class_ $class): array
    {
        $facts = [];

        foreach (self::attributesIn($class->attrGroups, PageRequest::class) as $page) {
            foreach (NodeIndex::findInstanceOf($page->args, ClassConstFetch::class) as $named) {
                if ($named->class instanceof Name) {
                    $facts[] = self::fact(self::ENDPOINT, $named->class->toString(), $page);
                }
            }
        }

        foreach ($class->getMethods() as $method) {
            $taken = $method->isPublic() ? array_find($method->params, self::isFormRequest(...)) : null;

            if ($taken?->type instanceof Name) {
                $facts[] = self::fact(self::ENDPOINT, $taken->type->toString(), $taken);
            }
        }

        return $facts;
    }

    /**
     * Whether the parameter takes a form request, by the name every one of them has.
     */
    private static function isFormRequest(Param $parameter): bool
    {
        return $parameter->type instanceof Name
            && str_ends_with($parameter->type->toString(), 'Request')
            && ! in_array($parameter->type->toString(), [Request::class, Mcp\Request::class], true);
    }

    /**
     * The commands the class makes and does not hand to the dispatcher of pages, which asks for the password itself.
     *
     * @param  Class_  $class
     * @return list<array{fact: string, name: string, line: int}>
     */
    private static function commandsSentBy(Class_ $class): array
    {
        $facts = [];
        $asked = self::handedToPageDispatcher($class);

        foreach (NodeIndex::findInstanceOf($class, New_::class) as $made) {
            $isCommand = $made->class instanceof Name && str_ends_with($made->class->toString(), 'Command');

            if ($isCommand && ! in_array($made, $asked, true)) {
                $facts[] = self::fact(self::SENT, $made->class->toString(), $made);
            }
        }

        return $facts;
    }

    /**
     * What the class makes in a call on the dispatcher of pages.
     *
     * @param  Class_  $class
     * @return list<New_>
     */
    private static function handedToPageDispatcher(Class_ $class): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($class, Param::class) as $parameter) {
            $type = $parameter->type instanceof Name ? $parameter->type->toString() : '';

            if ($type === PageCommandDispatcher::class && $parameter->var instanceof Variable) {
                $names[] = $parameter->var->name;
            }
        }

        $made = [];

        foreach (NodeIndex::findInstanceOf($class, MethodCall::class) as $call) {
            $receiver = $call->var instanceof PropertyFetch || $call->var instanceof Variable ? $call->var->name : null;
            $name = $receiver instanceof Identifier ? $receiver->toString() : $receiver;

            if (in_array($name, $names, true)) {
                $made = [...$made, ...NodeIndex::findInstanceOf($call->args, New_::class)];
            }
        }

        return $made;
    }

    /**
     * The form requests of the endpoints, with every class they extend: a mark on a base counts for them.
     *
     * @param  list<array{fact: string, name: string, line: int}>  $facts
     * @return list<string>
     */
    private static function formsAskedFor(array $facts): array
    {
        $parents = [];

        foreach (self::namesIn($facts, self::EXTENDS) as $pair) {
            [$class, $parent] = explode("\t", $pair);

            $parents[$class] = $parent;
        }

        $asked = [];

        foreach (self::namesIn($facts, self::ENDPOINT) as $form) {
            for ($class = $form; $class !== null && ! isset($asked[$class]); $class = $parents[$class] ?? null) {
                $asked[$class] = true;
            }
        }

        return array_keys($asked);
    }

    /**
     * The attributes of the class among the groups.
     *
     * @param  array<Node\AttributeGroup>  $groups
     * @param  class-string  $attribute
     * @return list<Attribute>
     */
    private static function attributesIn(array $groups, string $attribute): array
    {
        return array_values(array_filter(
            NodeIndex::findInstanceOf($groups, Attribute::class),
            static fn (Attribute $found): bool => $found->name->toString() === $attribute,
        ));
    }

    /**
     * The names of the facts of one type.
     *
     * @param  list<array{fact: string, name: string, line: int}>  $facts
     * @param  string  $type
     * @return list<string>
     */
    private static function namesIn(array $facts, string $type): array
    {
        $ofType = array_filter($facts, static fn (array $fact): bool => $fact['fact'] === $type);

        return array_values(array_unique(array_column($ofType, 'name')));
    }

    /**
     * @param  string  $fact
     * @param  string  $name
     * @param  Node  $node
     * @return array{fact: string, name: string, line: int}
     */
    private static function fact(string $fact, string $name, Node $node): array
    {
        return [
            'fact' => $fact,
            'name' => $name,
            'line' => $node->getStartLine(),
        ];
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                $folder = 'tests/Fixtures/PasswordMarks';
                $unasked = 'nothing asks for the password here';

                return [
                    new FixtureCase(
                        'a mark where nothing asks for the password is found',
                        ["{$folder}/MarkedPlaces.php"],
                        [
                            "{$folder}/MarkedPlaces.php:14\t{$unasked}",
                            "{$folder}/MarkedPlaces.php:22\ta mark on a method does nothing",
                            "{$folder}/MarkedPlaces.php:26\t{$unasked}",
                            "{$folder}/MarkedPlaces.php:29\t{$unasked}",
                        ],
                    ),
                    new FixtureCase(
                        'a marked command a controller, a tool, a handler or a job sends itself is found',
                        ["{$folder}/SentCommands.php"],
                        [
                            "{$folder}/SentCommands.php:25\tClearShelfCommand is sent without the password",
                            "{$folder}/SentCommands.php:33\tClearShelfCommand is sent without the password",
                            "{$folder}/SentCommands.php:41\tClearShelfCommand is sent without the password",
                            "{$folder}/SentCommands.php:49\tClearShelfCommand is sent without the password",
                        ],
                    ),
                    new FixtureCase(
                        'a mark on the first form request, on one it extends or on a page command counts',
                        ["{$folder}/RightPlaces.php"],
                        [],
                    ),
                ];
            }
        };
    }
}
