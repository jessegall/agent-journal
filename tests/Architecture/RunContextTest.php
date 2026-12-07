<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\RunContext;
use App\Bus\Command;
use App\Support\Reflection\Reflector;
use Tests\Architecture\Support\RunContextScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

#[TimeLimit(seconds: 20, reason: 'It scans PHP source in the app and its domains.')]
final class RunContextTest extends TestCase
{
    public function test_a_journal_dispatch_without_a_context_is_found(): void
    {
        $path = base_path('tests/Fixtures/RunContext/Dispatch.php');

        $this->assertSame([19], self::withoutContext(ScanCache::findings(new RunContextScan(), [$path])));
    }

    public function test_handlers_run_as_the_journal_declare_their_context(): void
    {
        $folders = [app_path(), base_path('database'), ...DomainFileReader::domainCode()];

        $missing = [];

        foreach (ScanCache::findingsInFolders(new RunContextScan(), $folders) as $path => $calls) {
            foreach (self::withoutContext($calls) as $line) {
                $missing[] = "{$path}:{$line}";
            }
        }

        $this->assertNoResults($missing);
    }

    /**
     * @param  list<array{line: int, command: string}>  $calls
     * @return list<int>
     */
    private static function withoutContext(array $calls): array
    {
        return array_column(
            array_filter($calls, static fn (array $call): bool => self::lacksContext($call['command'])),
            'line',
        );
    }

    private static function lacksContext(string $command): bool
    {
        if (! Reflector::factory()->isSubclassOf($command, Command::class)) {
            return false;
        }

        $declaration = Reflector::of($command);

        if ($declaration->isAbstract()) {
            return false;
        }

        return $declaration->attributes(HandledBy::class)->first()
            ->flatMap(fn (HandledBy $attribute) => Reflector::find($attribute->handler))
            ->map(fn (Reflector $handler) => RunContext::ofHandler($handler->name())->isEmpty())
            ->getOrElse(true);
    }
}
