<?php

declare(strict_types=1);

namespace Tests\Engine\Data;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\DomainRegistry;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The folders whose data classes are studied once for each version, and not again by each program that starts.
 */
#[TestSubject('config/data.php')]
final class DataStructureFoldersTest extends EngineTestCase
{
    public function test_the_folders_hold_the_code_of_the_engine_and_of_every_domain(): void
    {
        $folders = config('data.structure_caching.directories');
        $sources = array_map(self::sourceOf(...), $this->app->make(DomainRegistry::class)->domains());

        $this->assertSame([], array_values(array_diff([app_path(), ...$sources], $folders)));
        $this->assertSame([], array_values(array_filter($folders, File::missing(...))));
    }

    /**
     * The folder with the code of the domain.
     */
    private static function sourceOf(Domain $domain): string
    {
        return DomainFolder::pathOf($domain).'/src';
    }
}
