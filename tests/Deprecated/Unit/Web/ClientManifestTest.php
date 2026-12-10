<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Web;

use App\Deprecated\Domains\DomainEntry;
use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Http\Navigation\Declarations\DomainClient;
use App\Deprecated\Support\ClientDeclarationSet;
use App\Deprecated\Support\ClientManifest;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Types\TypeOwnerMap;
use Illuminate\Support\Facades\File;
use Tests\Fixtures\ClientDeclarations\ClientDeclaration\ClientDeclarationDomain;
use Tests\Fixtures\ClientDeclarations\PageSelection\PageSelectionDomain;
use Tests\Deprecated\Support\UsesTemporaryFolder;
use Tests\Deprecated\TestCase;
use Throwable;

/**
 * The generated build files: one literal import per component under its domain's name, so two domains' Index.vue
 * never collide; folders outside app are included; a removed domain leaves the files on the next run; and every file
 * carries the same hash.
 */
final class ClientManifestTest extends TestCase
{
    use UsesTemporaryFolder;

    /**
     * Every installed domain, since the manifest names each domain's types and pages.
     */
    protected static function bootedDomains(): array
    {
        return DomainRegistry::installedClasses(dirname(__DIR__, 3));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->makeTemporaryFolder('ui-manifest');
    }

    public function test_every_generated_file_carries_the_digest_of_the_installed_domains(): void
    {
        $digest = $this->manifest([$this->clientDeclaration(), $this->pageSelection()])->write($this->root);

        foreach ([
            'tsconfig.domains.json',
            'vite.domains.ts',
            'resources/css/generated/domain-sources.css',
        ] as $file) {
            $haystack = File::get("{$this->root}/{$file}");
            $this->assertStringContainsString($digest, $haystack, $file);
        }

        $config = json_decode(File::get("{$this->root}/tsconfig.domains.json"), true);
        $this->assertArrayHasKey('@domain/page-selection/*', $config['compilerOptions']['paths']);
        $this->assertContains('resources/js/**/*.vue', $config['include']);
        $this->assertSame([], glob("{$this->root}/**/*.tmp") ?: []);
    }

    public function test_a_generation_that_fails_midway_puts_every_file_it_replaced_back(): void
    {
        $this->manifest([$this->clientDeclaration(), $this->pageSelection()])->write($this->root);
        $before = File::get("{$this->root}/vite.domains.ts");
        $next = $this->manifest([$this->clientDeclaration()]);
        $nextRoot = $this->root;
        $this->makeTemporaryFolder('ui-manifest-next');
        $nextDigest = $next->write($this->root);
        File::deleteDirectory($this->root);
        $this->root = $nextRoot;
        // The last file cannot be moved aside, so the generation fails after the others were already replaced.
        File::ensureDirectoryExists("{$this->root}/resources/js/generated/domain-roots.json.{$nextDigest}.previous/blocked");

        try {
            $next->write($this->root);
            $this->fail('The generation was expected to fail.');
        } catch (Throwable) {
        }

        $this->assertSame($before, File::get("{$this->root}/vite.domains.ts"));
        $this->assertSame([], File::glob("{$this->root}/resources/js/generated/*.tmp"));
    }

    public function test_a_removed_domain_leaves_the_generated_files_on_the_next_run(): void
    {
        $this->manifest([$this->clientDeclaration(), $this->pageSelection()])->write($this->root);
        $this->manifest([$this->clientDeclaration()])->write($this->root);

        $this->assertStringNotContainsString('@domain/page-selection', File::get("{$this->root}/vite.domains.ts"));
        $haystack = File::get("{$this->root}/resources/css/generated/domain-sources.css");
        $this->assertStringNotContainsString(
            'PageSelection',
            $haystack,
        );
    }

    public function test_a_types_owner_is_core_web_or_shared(): void
    {
        $domainNames = $this->app->make(DomainRegistry::class)->namesByNamespace();
        $owners = TypeOwnerMap::of($domainNames, $this->app->make(ClientDeclarationSet::class));

        $this->assertSame('core', $owners->ownerOf('App\Deprecated\Support\Assign\Data\AssignmentData'));
        $this->assertSame('web', $owners->ownerOf('App\Deprecated\Http\Pages\AppContext\AppContextData'));
        $this->assertSame('shared', $owners->ownerOf('Tests\\Fixtures\\ClientDeclarations\\RecentNotesData'));
    }

    /**
     * @param  list<DomainClient>  $domains
     */
    private function manifest(array $domains): ClientManifest
    {
        $declarations = ClientDeclarationSet::validate($domains);

        $views = $this->app->make('view');
        $files = $this->app->make(FileService::class);

        return new ClientManifest(
            $declarations,
            $views,
            $files,
        );
    }

    private function clientDeclaration(): DomainClient
    {
        return DomainEntry::fromClass(ClientDeclarationDomain::class)->declaring();
    }

    private function pageSelection(): DomainClient
    {
        return DomainEntry::fromClass(PageSelectionDomain::class)->declaring();
    }
}
