<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Options\Option;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\Reflector;
use Domain\Core\Agents\Contracts\AgentPlace;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Throwable;

/**
 * A domain that makes an object of another domain, through new or a static maker such as create, from or builder, and
 * a domain API method that takes a Data of its own domain in place of plain values. Each fault is
 * "line<TAB>Domain makes Other's Class" or "line<TAB>Api::method takes its own Data".
 *
 * @extends CodeValidator<string>
 */
final readonly class ForeignCreationValidator extends CodeValidator
{
    /**
     * The domain a class belongs to, as its first group: Domain\<Name> or Domain\Core\<Name>, also inside a fixture's
     * namespace.
     */
    private const string DOMAIN_NAMESPACE = '/(?:^|\\\\)Domain\\\\(?:Core\\\\)?([A-Z][A-Za-z]*)(?:\\\\|$)/';

    /**
     * The names a static method that makes an object starts with.
     */
    private const array CREATION_PREFIXES = ['create', 'from', 'make', 'builder', 'of', 'new'];

    /**
     * The folders of a domain that hold its value classes.
     */
    private const string VALUE_FOLDERS = '/\\\\(?:Data|Dto)\\\\/';

    /**
     * The name read for a static call whose method is worked out at run time.
     */
    private const string UNKNOWN_METHOD = 'unknown';

    /**
     * The class every state extends; a state may yield another domain's command, and so make its Data.
     */
    private const string STATE_CLASS = 'ActorState';

    /**
     * The method a page prop's resolver fills the prop in.
     */
    private const string RESOLVE_METHOD = 'resolve';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'foreign-maker:4';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (self::regexMatch('#/domain/(?:Core/)?\w+/tests/#', $file->path) === 1) {
            return [];
        }

        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            $className = $class->namespacedName?->toString() ?? '';
            $domain = self::domainOf($className);

            if ($domain === '') {
                continue;
            }

            $isState = $class instanceof Class_ && $class->extends?->getLast() === self::STATE_CLASS;

            foreach (self::makingsIn($class) as $making) {
                $fault = self::makingFault($file, $class, $domain, $making, $isState);

                if ($fault !== null) {
                    $faults[] = $fault;
                }
            }

            if (str_ends_with($className, 'Api')) {
                array_push($faults, ...self::dataParameterFaults($class, $domain));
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
        return 'A domain receives and uses the objects of a domain it requires, but never makes one: ask that domain\'s API, '
            .'which takes plain values (strings, numbers, enums, ids) and builds its own Data inside. Turn an API\'s Data '
            .'parameter into its values with php tools/refactor api-plain-values --apply.';
    }

    /**
     * Where the class makes an object: each new, and each call of a static method of a class.
     *
     * @param  ClassLike  $class
     * @return list<New_|StaticCall>
     */
    private static function makingsIn(ClassLike $class): array
    {
        return [
            ...NodeIndex::findInstanceOf($class, New_::class),
            ...NodeIndex::findInstanceOf($class, StaticCall::class),
        ];
    }

    /**
     * The fault of a making of another domain's object; none for its own, the engine's, a message the foreign message
     * rule judges, an enum, the filters and the format a find takes, the place an agent starts at, a static call that
     * makes nothing, the Data of a command a state yields, the prop a resolver fills for another domain's component and
     * a value of the contract the class fills in.
     */
    private static function makingFault(
        ParsedFile $file,
        ClassLike $class,
        string $domain,
        New_|StaticCall $making,
        bool $isState,
    ): string|null {
        $made = $making->class instanceof Name ? DomainDependencyReader::fullNameOf($making->class) : '';
        $madeDomain = self::domainOf($made);

        $isForeign = $madeDomain !== '' && $madeDomain !== $domain;
        $isCreation = $making instanceof New_
            || (self::isCreationCall($making) && self::returnsDomainObject($file, $made, $making));

        $isValue = self::regexMatch(self::VALUE_FOLDERS, $made) === 1;
        $isStateValue = $isValue && $isState;
        $isContractValue = $isValue && self::fillsContractOf($class, $madeDomain);
        $isResolvedProperty = self::isResolvedProperty($making, $made);

        if (
            ! $isForeign
            || ! $isCreation
            || $isStateValue
            || $isContractValue
            || $isResolvedProperty
            || self::isFindArgument($made)
            || Reflector::matchesType($made, AgentPlace::class)
            || self::isMessageOrEnum($file, $made)
        ) {
            return null;
        }

        return "{$making->getStartLine()}\t{$domain} makes {$madeDomain}'s ".class_basename($made);
    }

    /**
     * Whether the class says which records a find of the other domain gives, or in which form.
     */
    private static function isFindArgument(string $made): bool
    {
        return Reflector::matchesType($made, ResourceFilters::class) || Reflector::matchesType($made, ResultFormat::class);
    }

    /**
     * Whether the class fills in a contract of the domain, whose values it then gives back.
     */
    private static function fillsContractOf(ClassLike $class, string $domain): bool
    {
        $parent = $class instanceof Class_ ? [$class->extends] : [];
        $interfaces = $class instanceof Class_ ? $class->implements : [];

        return array_any(
            array_filter([...$parent, ...$interfaces]),
            static function (Name $name) use ($domain): bool {
                $contract = DomainDependencyReader::fullNameOf($name);

                return self::domainOf($contract) === $domain && str_contains($contract, '\\Contracts\\');
            },
        );
    }

    /**
     * Whether the making stands in a resolver's resolve(), which is declared to give back the class it makes: the prop
     * of a page that shows another domain's component, whose shape that domain offers.
     */
    private static function isResolvedProperty(New_|StaticCall $making, string $made): bool
    {
        $method = $making->getAttribute('parent');

        while ($method instanceof Node && ! $method instanceof ClassMethod) {
            $method = $method->getAttribute('parent');
        }

        $isResolve = $method instanceof ClassMethod && $method->name->toString() === self::RESOLVE_METHOD;
        $returned = $method instanceof ClassMethod && $method->returnType instanceof Name
            ? DomainDependencyReader::fullNameOf($method->returnType)
            : self::UNKNOWN_METHOD;

        return $isResolve && $returned === $made;
    }

    /**
     * Whether a static call is a maker by its name, such as create, fromTask or builder.
     */
    private static function isCreationCall(StaticCall $call): bool
    {
        if (! $call->name instanceof Identifier) {
            return false;
        }

        $name = $call->name->toString();

        foreach (self::CREATION_PREFIXES as $prefix) {
            $rest = substr($name, strlen($prefix));
            $isPrefixed = str_starts_with($name, $prefix) && ($rest === '' || ctype_upper($rest[0]));

            if ($isPrefixed) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the static method gives back an object of a class of the domain that declares it, as a maker does; a
     * method that gives back text or a value of no class of that domain makes nothing.
     */
    private static function returnsDomainObject(ParsedFile $file, string $className, StaticCall $call): bool
    {
        $methodName = $call->name instanceof Identifier ? $call->name->toString() : self::UNKNOWN_METHOD;
        $domain = self::domainOf($className);

        return $file->reflectorOf($className)
            ->filter(static fn (Reflector $reflector): bool => $reflector->hasMethod($methodName))
            ->flatMap(static fn (Reflector $reflector): Option => $reflector->method($methodName)->returnType())
            ->map(self::namesDomainClass(?, $domain))
            ->getOrElse(true);
    }

    /**
     * Whether the type names the class itself or another class of the domain.
     */
    private static function namesDomainClass(DeclaredType $type, string $domain): bool
    {
        foreach ($type->names() as $name) {
            $isSelfCall = in_array(strtolower($name), ['self', 'static'], true);

            if ($isSelfCall || self::domainOf($name) === $domain) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the class is a command, an event, a refusal or an enum: the first three are the foreign message rule's,
     * and an enum case is a value that is only named.
     */
    private static function isMessageOrEnum(ParsedFile $file, string $className): bool
    {
        $isMessage = str_ends_with($className, 'Command') || str_contains($className, '\\Events\\');

        return $isMessage || $file->reflectorOf($className)
            ->map(static fn (Reflector $reflector): bool => $reflector->isSubclassOf(
                Throwable::class,
            ) || $reflector->isEnum())
            ->getOrElse(false);
    }

    /**
     * Each public method of the API that takes a value class of its own domain.
     *
     * @param  ClassLike  $api
     * @param  string  $domain
     * @return list<string>
     */
    private static function dataParameterFaults(ClassLike $api, string $domain): array
    {
        $faults = [];

        foreach ($api->getMethods() as $method) {
            foreach (self::domainDataParametersOf($method, $domain) as $line => $type) {
                $faults[] = "{$line}\t".class_basename($api->namespacedName?->toString() ?? '')."::{$method->name} takes its own "
                    .class_basename($type);
            }
        }

        return $faults;
    }

    /**
     * The value classes of the domain a public method takes, by the line of their parameter.
     *
     * @param  ClassMethod  $method
     * @param  string  $domain
     * @return array<int, string>
     */
    public static function domainDataParametersOf(ClassMethod $method, string $domain): array
    {
        if (! $method->isPublic() || $method->isStatic()) {
            return [];
        }

        $types = [];

        foreach ($method->params as $parameter) {
            $type = $parameter->type instanceof Name ? DomainDependencyReader::fullNameOf($parameter->type) : '';
            $isDomainValue = self::domainOf($type) === $domain && self::regexMatch(self::VALUE_FOLDERS, $type) === 1;

            if ($isDomainValue) {
                $types[$parameter->getStartLine()] = $type;
            }
        }

        return $types;
    }

    /**
     * The domain of a full class name, empty outside every domain.
     */
    public static function domainOf(string $className): string
    {
        if (self::regexMatch(self::DOMAIN_NAMESPACE, $className, $matches) === 1) {
            return $matches[1];
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * A domain making another domain's model or Data is found, and so is an API method taking its own Data; receiving
     * and reading another domain's object is not.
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
                        'new, create and from of another domain\'s class are found and an API method that takes its own Data; a static call that makes nothing or gives back text, the Data a state makes, the prop a resolver fills, the value a class gives back for a contract it fills in, a handed object, the filters and the format of a find, the place an agent starts at and an API that takes plain values are not',
                        ['tests/Fixtures/ForeignMakers'],
                        [
                            "17\tLampsApi::light takes its own LightLampData",
                            "27\tShades makes Lamps's Lamp",
                            "25\tShades makes Lamps's Lamp",
                            "26\tShades makes Lamps's LightLampData",
                        ],
                    ),
                ];
            }
        };
    }
}
