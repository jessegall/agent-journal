<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Reflection\Reflector;
use Illuminate\Console\Command as ConsoleCommand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Resource;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every class is named for what it is in plain programming terms: Data (a page object Page or Layout), a model's
 * Resource, a command or an interface commands implement Command, a handler Handler; a Dto never Data, a model or a
 * value never a Service, and no class hides its kind behind List, Map or Catalogue. Each finding is
 * "path<TAB>class<TAB>why".
 *
 * @phpstan-type Declared array{fact: 'class', path: string, class: string, kinds: list<string>}
 *
 * @extends ArchitectureValidator<Declared>
 */
final readonly class ClassTermValidator extends ArchitectureValidator
{
    /**
     * The endings that hide what kind of class a class is.
     */
    private const string HIDDEN_KIND = '/(List|Map|Catalogue|Catalog|Directory|Book|Lookup)$/';

    /**
     * The kinds a class may be, by the class or contract that makes it so.
     */
    private const array KINDS = [
        'data' => Data::class,
        'dto' => Dto::class,
        'resource' => Resource::class,
        'command' => Command::class,
        'console' => ConsoleCommand::class,
        'handler' => CommandHandler::class,
        'provider' => ServiceProvider::class,
        'model' => Model::class,
    ];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'class-term:3';
    }

    public function collect(ParsedFile $file): array
    {
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');
        $facts = [];

        foreach ($file->reflectors() as $reflector) {
            $class = $reflector->name();
            $kinds = array_keys(array_filter(self::KINDS, static fn (string $base) => Reflector::matchesType($class, $base)));

            if ($reflector->isInterface()) {
                $kinds[] = 'interface';
            }
            $facts[] = ['fact' => 'class', 'path' => $relative, 'class' => class_basename($class), 'kinds' => $kinds];
        }

        return $facts;
    }

    /**
     * @param  array<string, list<Declared>>  $facts
     * @return list<string>
     */
    public function validate(array $facts): array
    {
        $findings = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            foreach (self::faultsOf($fact['class'], $fact['kinds']) as $why) {
                $findings[] = "{$fact['path']}\t{$fact['class']}\t{$why}";
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * What is wrong with the name for the kinds of class it is.
     *
     * @param  list<string>  $kinds
     * @return list<string>
     */
    private static function faultsOf(string $name, array $kinds): array
    {
        $is = static fn (string $kind): bool => in_array($kind, $kinds, true);
        $endsIn = static fn (string $ending): bool => str_ends_with($name, $ending);
        $faults = [];

        if (preg_match(self::HIDDEN_KIND, $name) === 1) {
            $faults[] = 'hides its kind';
        }

        if ($is('data') && ! $is('dto') && ! $endsIn('Data') && ! $endsIn('Page') && ! $endsIn('Layout') && $name !== 'PageObject') {
            $faults[] = 'a Data class is named Data';
        }

        if ($is('resource') && ! $endsIn('Resource')) {
            $faults[] = 'a Resource class is named Resource';
        }

        if ($endsIn('Data') && ! ($is('data') && ! $is('dto'))) {
            $faults[] = 'only a Data class is named Data';
        }

        if ($endsIn('Resource') && ! $is('resource')) {
            $faults[] = 'only a Resource class is named Resource';
        }

        if ($is('command') && ! $endsIn('Command')) {
            $faults[] = 'a command is named Command';
        }

        if ($endsIn('Command') && ! $is('command') && ! $is('console') && ! $is('interface')) {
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

        return $faults;
    }

    public function message(): string
    {
        return 'Name the class for what it is in programming terms, such as a Registry, a Resolver or a Collector.';
    }

    // ----------[ Tests ]----------

    /**
     * A Map and a Data class named Service are found; a registry and a Data named Data are not, and a file marked
     * `@deprecated` is not judged.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a class whose name hides or misnames its kind is found',
                        ['tests/Fixtures/ClassTerm'],
                        [
                            "tests/Fixtures/ClassTerm/HandlerMap.php\tHandlerMap\thides its kind",
                            "tests/Fixtures/ClassTerm/InboxService.php\tInboxService\ta Data class is named Data",
                            "tests/Fixtures/ClassTerm/InboxService.php\tInboxService\ta model or a value is never a Service",
                        ],
                    ),
                ];
            }
        };
    }
}
