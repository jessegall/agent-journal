<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * A turn without a window whose provider has no room, run for real with a mock of each driver.
 */
#[TestSubject('domain/Terminals/resources/terminal/lib/busy-provider.sh')]
final class BusyProviderScriptTest extends EngineTestCase
{
    /**
     * Each driver with each way a provider keeps a turn waiting, and the calls of the driver that follow.
     *
     * @return iterable<string, array{string, string, list<string>}>
     */
    public static function busyTurns(): iterable
    {
        $first = 'first in a new session < the work';
        $told = 'the chat is told: model=first next=second';
        $stays = 'the chat is told: model=first next=first';
        $secondStays = 'the chat is told: model=second next=second';
        $second = 'second in a new session < the work';

        foreach (['claude', 'codex'] as $driver) {
            yield "{$driver} that waits long" => [$driver, 'waits', [$first, $second, 'answered', $stays, $told]];
            yield "{$driver} that gives up" => [$driver, 'ends', [$first, $second, 'answered', $told]];

            yield "{$driver} that did something" => [$driver, 'worked', [
                $first,
                'first in thread-1 < launcher.turn_goes_on',
                'answered',
                $stays,
            ]];

            yield "{$driver} without any model for a while" => [$driver, 'none', [
                $first,
                $second,
                $first,
                'answered',
                $stays,
                $told,
                $secondStays,
            ]];

            yield "{$driver} without any model" => [$driver, 'never', [
                $first,
                $second,
                $first,
                $second,
                $driver === 'claude' ? 'Overloaded' : 'The server is overloaded.',
                'the journal is told there is no room',
                $told,
                $secondStays,
                $told,
            ]];

            yield "{$driver} whose model is free at the next try" => [$driver, 'again', [
                $first,
                $first,
                'answered',
                $stays,
            ]];
            yield "{$driver} that fails on something else" => [$driver, 'other', [$first, 'Not signed in.']];
        }
    }

    /**
     * @param  string  $driver
     * @param  string  $case
     * @param  list<string>  $calls
     */
    #[DataProvider('busyTurns')]
    public function test_the_turn_goes_on_and_does_nothing_twice(string $driver, string $case, array $calls): void
    {
        $folder = sys_get_temp_dir().'/busy-provider-'.Str::random(8);
        $script = base_path('tests/Fixtures/Terminals/busy-provider.sh');

        $result = Process::timeout(20)->run(['sh', $script, $folder, base_path(), $driver, $case]);

        File::deleteDirectory($folder);

        $this->assertSame(
            [...$calls, 'nothing follows it any more'],
            explode("\n", trim($result->output())),
            $result->errorOutput(),
        );
    }
}
