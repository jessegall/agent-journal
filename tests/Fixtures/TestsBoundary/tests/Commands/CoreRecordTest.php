<?php

declare(strict_types=1);

namespace Tests\Commands;

use Domain\TestOwner\Models\OwnedRecord;
use Tests\TestCase;

/**
 * A core test that names a domain's model: the test belongs in the domain's own tests folder.
 */
final class CoreRecordTest extends TestCase
{
    public function test_core_names_a_domain_record(): void
    {
        $this->assertSame('owned', OwnedRecord::TYPE);
    }
}
