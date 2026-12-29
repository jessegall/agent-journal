<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Console\ExtensionCopySnapshotter;
use App\Engine\Extensions\Trial\CopySnapshot;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExtensionCopySnapshotter::class)]
final class ExtensionCopySnapshotterTest extends EngineTestCase
{
    public function test_the_snapshot_reads_back_with_the_objects_and_the_migrations(): void
    {
        $this->assertSame(0, Artisan::call('journal:snapshot-extension-copy'));

        $snapshot = CopySnapshot::decode(trim(Artisan::output()));

        $this->assertArrayHasKey('table public.users', $snapshot->objects);
        $this->assertContains('2026_12_10_700000_create_users_table', $snapshot->migrations);
    }
}
