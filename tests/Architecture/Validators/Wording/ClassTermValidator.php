<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use App\Http\Screens\CardObject;
use Attribute;
use Illuminate\Console;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\TestCase;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Resource;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;
use Throwable;
use Tools\Refactoring\PHP\Support\RefactorStep;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Every class is named for what it is: Data (a page object Page or Layout), a model's Resource, a command or an
 * interface commands implement Command, a handler Handler; never a Service for a model or value, never List, Map or
 * Catalogue. Each finding is "path<TAB>class<TAB>why".
 *
 * @phpstan-type Declared array{fact: 'class', path: string, class: string, kinds: list<string>}
 *
 * @extends CodeValidator<Declared>
 */
final readonly class ClassTermValidator extends CodeValidator
{
    /**
     * The endings that hide what kind of class a class is. A class named Book alone is a book.
     */
    private const string HIDDEN_TYPE = '/(List|Map|Catalogue|Catalog|Directory|(?<=[a-z])Book|Lookup)$/';

    /**
     * The kinds a class may be, by the class or contract that makes it so.
     */
    private const array TYPES = [
        'card' => CardObject::class,
        'data' => Data::class,
        'dto' => Dto::class,
        'resource' => Resource::class,
        'command' => Command::class,
        'console' => Console\Command::class,
        'handler' => CommandHandler::class,
        'provider' => ServiceProvider::class,
        'model' => Model::class,
        'exception' => Throwable::class,
        'tool' => RefactorTool::class,
        'step' => RefactorStep::class,
        'test' => TestCase::class,
        'format' => ResultFormat::class,
    ];

    /**
     * The kinds whose classes are values, conventions or actions rather than working classes named for a role.
     */
    private const array NOT_WORKING = [
        'data',
        'dto',
        'resource',
        'command',
        'console',
        'handler',
        'provider',
        'model',
        'exception',
        'tool',
        'step',
        'test',
        'format',
        'interface',
        'enum',
        'trait',
        'event',
        'listener',
        'middleware',
        'attribute',
        'value',
    ];

    /**
     * A name whose last word is a plural: it ends in s, but not in ss, us, is or ics, and is not Settings or Filters, which
     * name one group of values.
     */
    private const string PLURAL_ENDING = '/[a-z](?<!s|u|i|ic)s(?<!Settings|Filters)$/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'class-term:9';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');
        $facts = [];

        foreach ($file->reflectors() as $reflector) {
            $class = $reflector->name();
            $types = array_keys(array_filter(self::TYPES, Reflector::matchesType($class, ?)));

            array_push($types, ...self::shapesOf($reflector, $class));

            $facts[] = [
                'fact' => 'class',
                'path' => $relative,
                'class' => class_basename($class),
                'kinds' => $types,
            ];
        }

        return $facts;
    }

    /**
     * @param  array<string, list<Declared>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $findings = [];

        $declared = array_merge([], ...array_values($facts));
        $verbs = self::commandVerbsOf($declared);

        foreach ($declared as $fact) {
            foreach (self::faultsOf($fact['class'], $fact['kinds'], $verbs) as $why) {
                $findings[] = "{$fact['path']}\t{$fact['class']}\t{$why}";
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * The words the commands start with, such as Create.
     *
     * @param  list<Declared>  $declared
     * @return list<string>
     */
    private static function commandVerbsOf(array $declared): array
    {
        $commands = array_filter($declared, static fn (array $class): bool => in_array('command', $class['kinds'], true));
        $verbs = array_map(self::firstWordOf(...), array_column($commands, 'class'));

        return array_values(array_unique($verbs));
    }

    /**
     * The first word of a class name.
     */
    private static function firstWordOf(string $name): string
    {
        return explode('_', Str::snake($name))[0];
    }

    /**
     * What is wrong with the name for the kinds of class it is.
     *
     * @param  string  $name
     * @param  list<string>  $types
     * @param  list<string>  $commandVerbs  the words the commands start with
     * @return list<string>
     */
    private static function faultsOf(string $name, array $types, array $commandVerbs): array
    {
        $is = in_array(?, $types, true);
        $endsIn = str_ends_with($name, ?);
        $faults = [];

        if (preg_match(self::HIDDEN_TYPE, $name) === 1) {
            $faults[] = 'hides its kind';
        }

        // A floating card of a page is a Data that is named for what it is.
        $isCard = $is('card') && $endsIn('Card');

        // A node of a stored tree, such as a script's IfNode, is named for its place in the tree.
        if ($is('data') && ! $is('dto') && ! $isCard && ! $endsIn('Data') && ! $endsIn('Page') && ! $endsIn('Layout') && ! $endsIn('Node') && ! $endsIn('Dialog') && ! in_array($name, ['PageObject', 'DialogObject'], true)) {
            $faults[] = 'a Data class is named Data';
        }

        if ($is('resource') && ! $endsIn('Resource')) {
            $faults[] = 'a Resource class is named Resource';
        }

        // The values of a change are named after its command, also when they never leave the server.
        $isChangeDto = $is('dto') && in_array(self::firstWordOf($name), $commandVerbs, true);

        if ($endsIn('Data') && (! $is('data') || $is('dto')) && ! $isChangeDto) {
            $faults[] = 'only a Data class is named Data';
        }

        if ($endsIn('Resource') && ! $is('resource')) {
            $faults[] = 'only a Resource class is named Resource';
        }

        if ($is('command') && ! $endsIn('Command')) {
            $faults[] = 'a command is named Command';
        }

        if ($endsIn('Command') && ! $is('command') && ! $is('console') && ! $is('interface') && ! $is('attribute')) {
            $faults[] = 'only a command is named Command';
        }

        if ($is('handler') && ! $endsIn('Handler')) {
            $faults[] = 'a handler is named Handler';
        }

        if ($is('provider') && ! $endsIn('ServiceProvider')) {
            $faults[] = 'a service provider is named ServiceProvider';
        }

        if ($endsIn('Service') && ($is('model') || $is('data') || $is('dto'))) {
            $faults[] = 'a model or a value is never a Service';
        }

        $isWorking = array_intersect($types, self::NOT_WORKING) === [];

        if ($isWorking && self::regexMatch(self::PLURAL_ENDING, $name) === 1) {
            $faults[] = 'a working class is named for its role, never a plural of the things it handles';
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Name the class for what it is in programming terms, such as a Registry, a Resolver or a Collector.';
    }

    /**
     * Whether the property is public, as a value's properties are.
     */
    private static function isPublic(ReflectedProperty $property): bool
    {
        return $property->isPublic();
    }

    /**
     * The kinds a class is by its shape or place: an interface, enum, trait or attribute, a listener, a middleware or a
     * readonly value with public properties.
     *
     * @param  Reflector<object>  $reflector
     * @param  string  $class
     * @return list<string>
     */
    private static function shapesOf(Reflector $reflector, string $class): array
    {
        $shapes = [
            'interface' => $reflector->isInterface(),
            'enum' => $reflector->isEnum(),
            'trait' => $reflector->isTrait(),
            'attribute' => $reflector->hasAttribute(Attribute::class),
            'event' => str_contains($class, '\\Events\\'),
            'listener' => str_contains($class, '\\Listeners\\'),
            'middleware' => str_contains($class, '\\Middleware\\'),
            'value' => $reflector->isReadOnly() && array_filter($reflector->declaredProperties(), self::isPublic(...)) !== [],
        ];

        return array_keys(array_filter($shapes));
    }

    // ----------[ Tests ]----------

    /**
     * A Map and a Data class named Service are found; a registry and a Data named Data are not, and a file marked
     * `@deprecated` is not judged.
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
                        'a class whose name hides or misnames its kind, or a working class named as a plural, is found; a format named for the records a find gives is not',
                        ['tests/Fixtures/ClassTerm'],
                        [
                            "tests/Fixtures/ClassTerm/HandlerBook.php\tHandlerBook\thides its kind",
                            "tests/Fixtures/ClassTerm/HandlerMap.php\tHandlerMap\thides its kind",
                            "tests/Fixtures/ClassTerm/InboxService.php\tInboxService\ta Data class is named Data",
                            "tests/Fixtures/ClassTerm/InboxService.php\tInboxService\ta model or a value is never a Service",
                            "tests/Fixtures/ClassTerm/ShelfData.php\tShelfData\tonly a Data class is named Data",
                            "tests/Fixtures/ClassTerm/ShelfLabels.php\tShelfLabels\ta working class is named for its role, never a plural of the things it handles",
                        ],
                    ),
                ];
            }
        };
    }
}
