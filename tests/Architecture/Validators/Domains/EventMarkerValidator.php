<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\Events\Listener;
use App\States\Contracts\Events\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Every class in an Events folder implements Core's Event marker, every class in a Listeners folder implements Listener
 * and every handler beside its command implements CommandHandler, and neither of the last two markers is used outside
 * its folder. Each fault names the rule, whether the class is unmarked or misplaced, and the class.
 *
 * @extends ArchitectureValidator<array{rule: string, fault: string, class: string}>
 */
final readonly class EventMarkerValidator extends ArchitectureValidator
{
    /**
     * Each marked folder by rule: the pattern of a file's path and the marker its classes implement.
     */
    private const array RULES = [
        'events' => ['#/Events/#', Event::class],
        'listeners' => ['#(?<!/Attributes)/Listeners/#', Listener::class],
        'handlers' => ['#/Commands/(\w+/)+\w+Handler\.php$#', CommandHandler::class],
    ];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'event-marker:1';
    }

    public function paths(): array
    {
        return array_map(base_path(...), ['app', 'domain', 'tests/Deprecated/Fixtures/Modules']);
    }

    public function collect(ParsedFile $file): array
    {
        $isDomainOutsideCode = self::regexMatch('#/domain/[^/]+/(?!src/)#', $file->path) === 1;
        $names = $file->classNames();

        if ($isDomainOutsideCode || $names === [] || ! ParsedFile::isLoadable($names[0])) {
            return [];
        }

        if (ParsedFile::reflectionOf($names[0])->isInterface()) {
            return [];
        }

        $faults = [];

        foreach (self::RULES as $rule => [$folder, $marker]) {
            $inFolder = self::regexMatch($folder, $file->path) === 1;
            $isMarked = ParsedFile::extendsType($names[0], $marker);

            if ($inFolder && ! $isMarked) {
                $faults[] = ['rule' => $rule, 'fault' => 'unmarked', 'class' => $names[0]];
            }

            if (! $inFolder && $isMarked && $marker !== Event::class) {
                $faults[] = ['rule' => $rule, 'fault' => 'misplaced', 'class' => $names[0]];
            }
        }

        return $faults;
    }

    public function message(): string
    {
        return 'Put the marker on each class of its folder, and keep a listener or handler marker inside its folder.';
    }

    // ----------[ Tests ]----------

    /**
     * Every class in an Events folder implements Core's Event marker, every class in a Listeners folder implements Listener
     * and every handler beside its command implements CommandHandler, and neither marker is used outside its folder. A
     * folder under Attributes is no such folder.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return iterable<string, array{string}>
             */
            public static function markedFolders(): iterable
            {
                yield 'events' => ['events'];
                yield 'listeners' => ['listeners'];
                yield 'handlers' => ['handlers'];
            }

            #[DataProvider('markedFolders')]
            public function test_every_class_of_a_marked_folder_implements_its_marker_and_only_there(string $rule): void
            {
                $faults = array_filter(
                    ArchitectureTester::findingsOf(EventMarkerValidator::class),
                    fn (array $fault) => $fault['rule'] === $rule,
                );
                $classesOf = fn (string $kind) => array_values(array_column(
                    array_filter($faults, fn (array $fault) => $fault['fault'] === $kind),
                    'class',
                ));

                $this->assertSame([[], []], [$classesOf('unmarked'), $classesOf('misplaced')]);
            }
        };
    }
}
