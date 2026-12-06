<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\CallScan;
use Tests\Architecture\Support\TransactionSqlScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Only Transaction and AdvisoryLock open, commit, roll back or read a database transaction, or write the SQL of its
 * isolation, its limits or an advisory lock: every other place asks them, so how a transaction runs lives in one place.
 */
#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class RawTransactionTest extends TestCase
{
    private const string HOW_TO_FIX = 'Run it through App\Bus\Transaction or App\Bus\AdvisoryLock instead:';

    private const array CALLS = ['transaction', 'beginTransaction', 'commit', 'rollBack', 'transactionLevel'];

    /**
     * The two classes that own the database's transactions and advisory locks.
     */
    private const array OWNERS = [
        'app/Bus/Transaction.php',
        'app/Bus/AdvisoryLock.php',
    ];

    /**
     * Places that write such SQL for a reason the owners do not cover, each with that reason.
     */
    private const array ALLOWED = [
        'app/States/Engine/Engine/AdvisoryEngineLock.php' => 'the engine\'s lock on its own connection, held for its whole life and checked for loss',
        'app/Sessions/SessionDriverLock.php' => 'the session driver lock on its own connection, held around a turn start and checked for loss',
        'app/Bus/TransactionObserver.php' => 'it wraps Laravel\'s transaction manager and hands each commit on to it, noting the physical commit on the way',
    ];

    public function test_no_code_outside_the_owners_touches_a_transaction_or_its_sql(): void
    {
        $folders = ['app', ...array_map(
            fn (string $folder) => substr($folder, strlen(base_path()) + 1),
            glob(base_path('domain/*/src'), GLOB_ONLYDIR) ?: [],
        )];

        $this->assertNoResults($this->rawTransactionsIn($folders), self::HOW_TO_FIX);
    }

    public function test_a_raw_transaction_and_its_sql_are_found(): void
    {
        $this->assertSame(
            [
                'tests/Fixtures/Bus/Bypass/OpensTransaction.php:14',
                'tests/Fixtures/Bus/Bypass/SetsTransactionLimit.php:15',
            ],
            self::locationsOf($this->rawTransactionsIn(['tests/Fixtures/Bus/Bypass'])),
        );
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function rawTransactionsIn(array $folders): array
    {
        $paths = array_map(base_path(...), $folders);
        $found = [];

        foreach (ScanCache::findingsInFolders(new CallScan(), $paths) as $path => $calls) {
            foreach ($calls as $call) {
                if (in_array($call['method'], self::CALLS, true)) {
                    $found[] = [$path, $call['line'], "calls {$call['method']}"];
                }
            }
        }

        foreach (ScanCache::findingsInFolders(new TransactionSqlScan(), $paths) as $path => $texts) {
            foreach ($texts as $text) {
                $found[] = [$path, $text['line'], "writes {$text['words']}"];
            }
        }

        $kept = [];

        foreach ($found as [$path, $line, $what]) {
            $file = substr($path, strlen(base_path()) + 1);

            if (! in_array($file, self::OWNERS, true) && ! array_key_exists($file, self::ALLOWED)) {
                $kept[] = "{$file}:{$line} {$what}";
            }
        }

        sort($kept);

        return $kept;
    }
}
