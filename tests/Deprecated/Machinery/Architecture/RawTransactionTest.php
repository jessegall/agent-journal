<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\CallScan;
use Tests\Architecture\Support\TransactionSqlScan;
use Tests\Architecture\TestCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * Only Transaction and AdvisoryLock open, commit, roll back or read a database transaction, or write the SQL of its
 * isolation, its limits or an advisory lock: every other place asks them, so how a transaction runs lives in one place.
 */
#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class RawTransactionTest extends TestCase
{
    private const string HOW_TO_FIX = 'Run it through App\Deprecated\Bus\Transaction or App\Deprecated\Bus\Contracts\AdvisoryLock instead:';

    private const array CALLS = ['transaction', 'beginTransaction', 'commit', 'rollBack', 'transactionLevel'];

    /**
     * The two classes that own the database's transactions and advisory locks, and the query machinery that speaks
     * their SQL for them.
     */
    private const array OWNERS = [
        'app/Deprecated/Bus/Transaction.php',
        'app/Deprecated/Bus/AdvisoryLock.php',
        'app/Deprecated/Models/Support/ConnectionControl.php',
    ];

    /**
     * Places that write such SQL for a reason the owners do not cover, each with that reason.
     */
    private const array ALLOWED = [
        'app/Deprecated/Bus/TransactionObserver.php' => 'the bus\'s watch on Laravel\'s transaction manager, which hands each commit on to it',
    ];

    public function test_no_code_outside_the_owners_touches_a_transaction_or_its_sql(): void
    {
        $folders = ['app', ...array_map(
            fn (string $folder) => substr($folder, strlen(base_path()) + 1),
            DomainFileReader::domainCode(),
        )];

        $this->assertNoResults($this->rawTransactionsIn($folders), self::HOW_TO_FIX);
    }

    public function test_a_raw_transaction_and_its_sql_are_found(): void
    {
        $this->assertSame(
            [
                'tests/Deprecated/Fixtures/Bus/Bypass/OpensTransaction.php:14',
                'tests/Deprecated/Fixtures/Bus/Bypass/SetsTransactionLimit.php:15',
            ],
            self::locationsOf($this->rawTransactionsIn(['tests/Deprecated/Fixtures/Bus/Bypass'])),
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

        foreach (ArchitectureTester::findingsInFolders(CallScan::class, $paths) as $path => $calls) {
            foreach ($calls as $call) {
                if (in_array($call['method'], self::CALLS, true)) {
                    $found[] = [$path, $call['line'], "calls {$call['method']}"];
                }
            }
        }

        foreach (ArchitectureTester::findingsInFolders(TransactionSqlScan::class, $paths) as $path => $texts) {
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
