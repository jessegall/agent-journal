<?php

declare(strict_types=1);

namespace Tests\Engine\Data;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Illuminate\Config\Repository;
use Illuminate\Support\Facades\File;
use Spatie\LaravelData\Support\Caching\CachedDataConfig;
use Spatie\LaravelData\Support\Caching\DataClassFinder;
use Spatie\LaravelData\Support\Caching\DataStructureCache;
use Spatie\LaravelData\Support\DataConfig;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The data classes, which are studied once for each version, and not again by each program that starts.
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

    public function test_the_data_classes_of_a_domain_are_found_as_those_of_the_engine_are(): void
    {
        $caching = config('data.structure_caching');
        $caching['directories'] = [app_path('Engine/Data'), base_path('domain/Core/Inboxes/src/Data')];

        $classes = DataClassFinder::fromConfig($caching)->classes();

        $this->assertContains(CreateMessageData::class, $classes);
    }

    public function test_what_is_kept_of_the_data_classes_is_read_again_as_it_was(): void
    {
        $this->app->make(Repository::class)->set([
            'cache.stores.data-structures' => ['driver' => 'array'],
            'data.structure_caching.directories' => [app_path('Engine/Drivers/Accounts/Data')],
        ]);

        $this->artisan('data:cache-structures')->assertSuccessful();

        $kept = $this->app->make(DataStructureCache::class)->getConfig();

        $this->assertInstanceOf(CachedDataConfig::class, $kept);

        $this->app->instance(DataConfig::class, $kept);

        $account = CreateLocalAccountData::new(new ClaudeAccountProvider());

        $this->assertSame(['provider' => ClaudeAccountProvider::KEY], $account->toArray());
    }

    /**
     * The folder with the code of the domain.
     */
    private static function sourceOf(Domain $domain): string
    {
        return DomainFolder::pathOf($domain).'/src';
    }
}
