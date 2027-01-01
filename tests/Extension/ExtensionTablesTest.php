<?php

declare(strict_types=1);

namespace Tests\Extension;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Tests\Support\AffectedTests\ExtensionPackage;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\EngineTestCase;
use Tests\Support\Extensions\ExtensionMigrations;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Holds the migrations of the extension that `extension:check` judges against the rule of the install's trial.
 */
#[WalkerTest]
#[TimeLimit(60, 'it runs every migration of the package and reads the shape of the database after each')]
class ExtensionTablesTest extends EngineTestCase
{
    public function test_the_migrations_change_only_what_is_of_the_extension(): void
    {
        $package = ExtensionPackage::named(
            base_path(),
            (string) getenv('JOURNAL_EXTENSION_PACKAGE'),
            (string) getenv('JOURNAL_EXTENSION_PATH'),
        );

        $migrations = new ExtensionMigrations($package, DB::connection(), $this->app->make(Filesystem::class));
        $refusals = $migrations->refusals();

        foreach ($refusals as $refusal) {
            fwrite(STDOUT, "\n{$refusal}");
        }

        $this->assertSame([], $refusals);
    }
}
