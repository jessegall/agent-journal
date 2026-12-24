<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Domains\Contracts\DomainApi;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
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
 * Each public method of a domain's Api is one of two things: a general find, which takes filters with a format or an
 * id, or an action, which dispatches one command and asks nothing else. Each fault is "line<TAB>Api::method".
 *
 * @extends CodeValidator<string>
 */
final readonly class ApiMethodValidator extends CodeValidator
{
    /**
     * What stays although it is neither, each with its reason.
     */
    private const array EXCEPTIONS = [
        'ChatApi::mark' => 'Does nothing when the run works in no chat.',
        'InboxesApi::send' => 'Finds or makes the inbox, then picks one of two commands.',
        'SecretsApi::valueOf' => 'Opens a secret; a find gives only closed ones.',
    ];

    /**
     * What still has to move to a filter, a fact of the record, a format or its caller. Take a line out once its method
     * is gone. Never add one.
     */
    private const array LEFT_TO_MOVE = [
        'AgentsApi::findAgentStarts',
        'AgentsApi::findSubagentMessages',
        'AgentsApi::findWaitingTurnDeliveries',
        'AgentsApi::isAway',
        'AgentsApi::isWorkOver',
        'AgentsApi::messagesOfTurn',
        'AgentsApi::nativeGiversOf',
        'AgentsApi::newestUsableAccountId',
        'AgentsApi::previousAssignment',
        'AgentsApi::statusIn',
        'AgentsApi::subagentActivityOf',
        'AgentsApi::subagentProgressOf',
        'AgentsApi::subagentStandingsUnder',
        'AgentsApi::subagentsAtWorkUnder',
        'AgentsApi::subagentToolCallOf',
        'AutomationApi::allowancesOf',
        'AutomationApi::runIsWaiting',
        'ChatApi::insertedTextNames',
        'ChatApi::visibleChats',
        'InboxesApi::causeOf',
        'InboxesApi::findMemberIds',
        'InboxesApi::messageHeaders',
        'InboxesApi::sharedBy',
        'ProfilesApi::grantedValues',
        'ProfilesApi::journalDispatchRefusal',
        'ProjectsApi::checkoutSourceOf',
        'ProjectsApi::findNames',
        'ProjectsApi::importDestinationOf',
        'SecretsApi::findOwned',
    ];

    /**
     * The property an Api dispatches its commands through.
     */
    private const string BUS = 'commands';

    /**
     * The static reads of a model, which an action leaves to the handler of its command.
     */
    private const array MODEL_READS = ['query', 'queryUnder', 'findById'];

    private const string FIRST_OR_EXISTS = '/^(?:findFirst\w*|exists|\w+Exists)$/';

    private const string BY_ID = '/^find\w*ById$/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'api-method:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (self::isApi($class)) {
                array_push($faults, ...self::faultsOf($class));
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
        return 'A method of an Api is a general find or dispatches one command of its domain, and nothing in between. '
            .'Does a caller need fewer records? Add a filter. Less of each? Give findMany a format, such as new Ids(). '
            .'Only a yes or no? Ask exists. One fact? Put it on the record. A combination? That is the work of the '
            .'caller. See section 3 of the guidelines.';
    }

    /**
     * The methods of the Api that are neither, and the lines of the two lists whose method is gone.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function faultsOf(Class_ $class): array
    {
        $api = $class->name?->toString() ?? '';
        $listed = [...array_keys(self::EXCEPTIONS), ...self::LEFT_TO_MOVE];
        $offered = [];
        $faults = [];

        foreach ($class->getMethods() as $method) {
            if (! $method->isPublic() || $method->isMagic()) {
                continue;
            }

            $name = "{$api}::{$method->name->toString()}";
            $offered[] = $name;

            $isAllowed = in_array($name, $listed, true)
                || self::isFind($class, $method)
                || self::isAction($class, $method);

            if (! $isAllowed) {
                $faults[] = "{$method->getStartLine()}\t{$name}";
            }
        }

        foreach (array_diff($listed, $offered) as $gone) {
            if (str_starts_with($gone, "{$api}::")) {
                $faults[] = "{$class->getStartLine()}\t{$gone} is gone, so its line goes too";
            }
        }

        return $faults;
    }

    /**
     * Whether the class is the Api of a domain, by itself or through its own contract.
     */
    private static function isApi(Class_ $class): bool
    {
        return ParsedFile::extendsType((string) $class->namespacedName, DomainApi::class) || array_any(
            $class->implements,
            static fn (Name $contract): bool => $contract->toString() === DomainApi::class,
        );
    }

    /**
     * Whether the method finds records in one of the general ways, and asks no other object.
     */
    private static function isFind(Class_ $class, ClassMethod $method): bool
    {
        return self::hasFindShape($method) && self::callsOnParts(self::codeOf($class, $method)) === [];
    }

    /**
     * Whether the name and what it takes are those of a general find: filters with a format, filters for the first or
     * for yes or no, or an id.
     */
    private static function hasFindShape(ClassMethod $method): bool
    {
        $name = $method->name->toString();
        $types = array_map(self::typeOf(...), $method->params);
        $takesFilters = str_ends_with($types[0] ?? '', 'Filters');

        return match (count($types)) {
            1 => $takesFilters
                ? self::regexMatch(self::FIRST_OR_EXISTS, $name) === 1
                : in_array($types[0], ['string', 'array'], true) && self::regexMatch(self::BY_ID, $name) === 1,
            2 => $takesFilters && $types[1] === 'ResultFormat' && str_starts_with($name, 'find'),
            default => false,
        };
    }

    /**
     * Whether the method dispatches exactly one command, and reads nothing and asks nobody before it.
     */
    private static function isAction(Class_ $class, ClassMethod $method): bool
    {
        $code = self::codeOf($class, $method);
        $calls = self::callsOnParts($code);

        return $calls === [self::BUS.'->dispatch'] && NodeIndex::findFirst($code, self::isModelRead(...)) === null;
    }

    /**
     * What the method calls on the objects the Api holds, each as "property->method".
     *
     * @param  list<Node>  $code
     * @return list<string>
     */
    private static function callsOnParts(array $code): array
    {
        $calls = [];

        foreach (NodeIndex::findInstanceOf($code, MethodCall::class) as $call) {
            if (
                $call->var instanceof PropertyFetch && self::isThis($call->var->var)
                && $call->var->name instanceof Identifier && $call->name instanceof Identifier
            ) {
                $calls[] = "{$call->var->name->toString()}->{$call->name->toString()}";
            }
        }

        return $calls;
    }

    /**
     * The statements of the method, with those of each private method of the class it calls.
     *
     * @param  Class_  $class
     * @param  ClassMethod  $method
     * @return list<Node>
     */
    private static function codeOf(Class_ $class, ClassMethod $method): array
    {
        $code = array_values($method->stmts ?? []);

        foreach (NodeIndex::findInstanceOf($code, MethodCall::class) as $call) {
            $name = $call->name instanceof Identifier && self::isThis($call->var) ? $call->name->toString() : '';
            $called = $name === '' ? null : $class->getMethod($name);

            if ($called !== null && $called->isPrivate() && $called !== $method) {
                array_push($code, ...self::codeOf($class, $called));
            }
        }

        return $code;
    }

    /**
     * Whether the node reads a model through one of its static methods.
     */
    private static function isModelRead(Node $node): bool
    {
        return $node instanceof StaticCall && $node->name instanceof Identifier
            && in_array($node->name->toString(), self::MODEL_READS, true);
    }

    /**
     * The short name of the type of the parameter; nothing for one with several.
     */
    private static function typeOf(Param $parameter): string
    {
        return match (true) {
            $parameter->type instanceof Name => $parameter->type->getLast(),
            $parameter->type instanceof Identifier => $parameter->type->toString(),
            default => 'several',
        };
    }

    /**
     * Whether the node is the object itself.
     */
    private static function isThis(Node $node): bool
    {
        return $node instanceof Variable && $node->name === 'this';
    }

    // ----------[ Tests ]----------

    /**
     * The question of one caller, a find that gives less than a record, another object that is asked, two commands and
     * a read before a command are found; the general finds and the actions are not.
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
                return [
                    new FixtureCase(
                        'every way around a general find and a single command is found',
                        ['tests/Fixtures/ApiMethods'],
                        [
                            "55\tLampsApi::findRoomIds",
                            "60\tLampsApi::findNames",
                            "65\tLampsApi::sharedBy",
                            "70\tLampsApi::lightAll",
                            "76\tLampsApi::lightNearest",
                        ],
                    ),
                ];
            }
        };
    }
}
