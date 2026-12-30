<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Updates\Console\BuildValueRecorder;
use Domain\Artifacts\Support\StillRules;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BuildValueRecorder::class)]
final class BuildValueRecorderTest extends EngineTestCase
{
    public function test_it_records_the_values_the_domains_give(): void
    {
        $record = sys_get_temp_dir().'/build-value-'.bin2hex(random_bytes(6));

        $this->beforeApplicationDestroyed(static fn (): bool => File::delete($record));

        $this->app->bind(StillRules::class, static fn (): StillRules => new StillRules(
            new Filesystem(),
            record: $record,
        ));

        $this->artisan('journal:record-build-values')->assertSuccessful();

        $this->assertSame($this->app->make(StillRules::class)->number(), File::get($record));
    }
}
