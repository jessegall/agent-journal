<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\HandlerRecordWriteScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A command handler changes records only through each record's own model transition and the child commands it
 * yields: never a bulk change of columns through a query, a column set and saved by hand, or a write after the
 * children of a composing handler. A support class writes no record at all (rule 181); this test refuses it the
 * hand-made writes, and ModelChangeCallersTest the transitions.
 */
final class HandlerRecordWritesTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/HandlerRecordWrites/WritingHandler.php';

    /**
     * The folders a command handler or a support class lives in.
     */
    private const string HANDLER_OR_SUPPORT = '#/(Commands|Support)/#';

    #[TimeLimit(seconds: 20, reason: 'A cold run, after the scan changed, reads every handler and support class once.')]
    public function test_no_handler_or_support_class_writes_a_record_itself(): void
    {
        $files = array_filter(DomainFileReader::in([app_path(), ...DomainFileReader::domainCode()]), self::isHandlerOrSupport(...));
        $faults = ScanCache::findingsByFile(new HandlerRecordWriteScan(), array_values($files));

        $this->assertNoResults(array_filter($faults));
    }

    public function test_a_bulk_change_a_saved_column_and_a_write_after_a_yield_are_found_and_the_rest_are_not(): void
    {
        $faults = ScanCache::findings(new HandlerRecordWriteScan(), [base_path(self::FIXTURE)]);

        $this->assertSame([
            ['line' => 17, 'fault' => HandlerRecordWriteScan::BULK_WRITE],
            ['line' => 24, 'fault' => HandlerRecordWriteScan::COLUMN_WRITE],
            ['line' => 31, 'fault' => HandlerRecordWriteScan::INLINE_WRITE],
        ], $faults);
    }

    private static function isHandlerOrSupport(string $path): bool
    {
        return preg_match(self::HANDLER_OR_SUPPORT, $path) === 1;
    }
}
