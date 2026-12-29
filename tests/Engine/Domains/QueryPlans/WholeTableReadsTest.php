<?php

declare(strict_types=1);

namespace Tests\Engine\Domains\QueryPlans;

use App\Engine\Domains\QueryPlans\WholeTableReads;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Checks which reads of a whole table the class of a file allows.
 */
#[TestSubject(WholeTableReads::class)]
final class WholeTableReadsTest extends EngineTestCase
{
    public function test_a_class_that_names_no_table_may_read_any_of_them(): void
    {
        $this->assertTrue(WholeTableReads::allows('app/Engine/Search/ModelSearch.php', 'tasks'));
        $this->assertTrue(WholeTableReads::allows('app/Engine/Search/ModelSearch.php', 'agents'));
    }

    public function test_a_class_that_names_its_tables_may_read_no_other(): void
    {
        $file = 'domain/Core/Agents/src/Jobs/RemoveFolderOfDeletedAccount.php';

        $this->assertTrue(WholeTableReads::allows($file, 'agents'));
        $this->assertFalse(WholeTableReads::allows($file, 'tasks'));
    }

    public function test_a_class_without_a_reason_and_a_file_that_is_not_there_allow_none(): void
    {
        $this->assertFalse(WholeTableReads::allows('app/Engine/Domains/QueryCaller.php', 'tasks'));
        $this->assertFalse(WholeTableReads::allows('app/Engine/TrialReader.php', 'tasks'));
    }
}
