<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Command;
use App\Bus\Contracts\CommandHandler;
use App\Mcp\Tools\JournalTool;
use App\States\AgentState;
use App\Support\Reflection\Reflector;
use PHPUnit\Framework\TestCase;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\EntryPoints\EntryFault;
use Tests\Architecture\Support\EntryPoints\EntryTestFault;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * The machinery tests of a project and what each names: a machinery test names the engine classes it proves, and an
 * entry (a command, handler, controller, state or MCP tool) never, as its proofs belong in that entry's test.
 */
final readonly class MachineryTestScan
{
    /**
     * The entry kinds a machinery test may not name, by the class or interface each extends.
     */
    private const array ENTRY_TYPES = [
        Command::class => 'command',
        CommandHandler::class => 'command handler',
        AgentState::class => 'state',
        JournalTool::class => 'MCP tool',
    ];

    private const string CONTROLLER = '#\\\\Http\\\\Controllers\\\\#';

    public function __construct(private string $root) {}

    /**
     * @return list<EntryTestFault>
     */
    public function faults(): array
    {
        $folders = [
            ...DomainFileReader::foldersMatching("{$this->root}/tests/Machinery"),
            ...DomainFileReader::foldersMatching("{$this->root}/domain/*/tests/Machinery"),
        ];
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(ClassesDeclared::class, $folders) as $path => $classes) {
            $file = substr($path, strlen($this->root) + 1);

            foreach ($classes as $class) {
                $faults = [...$faults, ...$this->faultsOf($file, $class)];
            }
        }

        return $faults;
    }

    /**
     * @return list<EntryTestFault>
     */
    private function faultsOf(string $file, string $class): array
    {
        if (! $this->isTest($class)) {
            return [];
        }

        $entries = Reflector::of($class)->attributes(TestsMachinery::class)->entries();
        $subjects = array_map(
            fn ($attribute) => $attribute->instance()->subject,
            $entries,
        );

        if ($subjects === []) {
            $message = "{$file} names no engine class: add #[TestsMachinery(...)] with the class it proves.";

            return [new EntryTestFault(EntryFault::NamesNoEngine, $file, $message)];
        }

        return array_merge(...array_map(fn (string $subject) => $this->faultsOfSubject($file, $subject), $subjects));
    }

    /**
     * @phpstan-assert-if-true class-string $class
     */
    private function isTest(string $class): bool
    {
        return Reflector::exists($class)
            && ! Reflector::of($class)->isAbstract()
            && Reflector::of($class)->isSubclassOf(TestCase::class);
    }

    /**
     * @return list<EntryTestFault>
     */
    private function faultsOfSubject(string $file, string $subject): array
    {
        if (! Reflector::exists($subject)) {
            $message = "{$file} names {$subject}, which does not exist: name the engine class it proves.";

            return [new EntryTestFault(EntryFault::NamesMissingClass, $file, $message)];
        }

        if (preg_match(self::CONTROLLER, $subject) === 1) {
            $message = "{$file} names {$subject}, a controller: its proofs belong in that route's test.";

            return [new EntryTestFault(EntryFault::NamesEntry, $file, $message)];
        }

        $types = array_filter(
            self::ENTRY_TYPES,
            fn (string $type, string $base) => $subject === $base || Reflector::of($subject)->isSubclassOf($base),
            ARRAY_FILTER_USE_BOTH,
        );

        return array_values(array_map(fn (string $type) => self::namesEntry($file, $subject, $type), $types));
    }

    private static function namesEntry(string $file, string $subject, string $type): EntryTestFault
    {
        $message = "{$file} names {$subject}, a {$type}: its proofs belong in that entry's test.";

        return new EntryTestFault(EntryFault::NamesEntry, $file, $message);
    }
}
