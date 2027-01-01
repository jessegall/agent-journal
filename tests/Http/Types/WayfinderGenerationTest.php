<?php

declare(strict_types=1);

namespace Tests\Http\Types;

use App\Http\HttpServiceProvider;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Route types use model declarations even when the database has no tables.
 */
#[TestSubject(HttpServiceProvider::class)]
final class WayfinderGenerationTest extends EngineTestCase
{
    public function test_a_bound_record_id_is_a_string_without_a_database_schema(): void
    {
        $folder = sys_get_temp_dir().'/wayfinder-'.Str::random(8);
        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));
        $arguments = ['--path' => $folder, '--skip-routes' => true];

        DB::connection()->pretend(function () use ($arguments): void {
            $this->assertSame(0, Artisan::call('wayfinder:generate', $arguments));
        });

        $action = File::get($folder.'/actions/App/Http/Controllers/Accounts/DeleteAccountController.ts');

        $this->assertStringContainsString('target: string | { id: string }', $action);
    }
}
