<?php

declare(strict_types=1);

namespace Domain\TestOwner\Tests\Commands;

use Domain\RequiredOwner\Models\Entry;
use Domain\TestOwner\Models\OwnedRecord;
use Domain\TestOwner\Tests\TestCase;
use Domain\UnrequiredOwner\Models\ForeignRecord;

/**
 * A domain's test names its own domain and a dependency it requires, and a domain it does not require.
 */
final class CrossDomainRecordTest extends TestCase
{
    public function test_a_record_names_a_local_type_and_two_external_types(): void
    {
        $this->assertSame([OwnedRecord::TYPE, Entry::TYPE, ForeignRecord::TYPE], ['owned', 'entry', 'foreign']);
    }
}
