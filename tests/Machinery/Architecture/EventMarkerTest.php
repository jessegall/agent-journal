<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\EventMarkerValidator;
use Tests\Architecture\TestCase;

/**
 * Every class in an Events folder implements Core's Event marker, every class in a Listeners folder implements Listener
 * and every handler beside its command implements CommandHandler, and neither marker is used outside its folder. A
 * folder under Attributes is no such folder.
 */
final class EventMarkerTest extends TestCase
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
}
