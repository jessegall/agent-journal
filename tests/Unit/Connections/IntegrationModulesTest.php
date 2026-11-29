<?php

declare(strict_types=1);

namespace Tests\Unit\Connections;

use App\Connections\Exceptions\IntegrationRefused;
use App\Connections\Integrations\Declarations\HandlerDeclaration;
use App\Connections\Integrations\IntegrationDefinition;
use App\Connections\Integrations\IntegrationRegistry;
use App\Connections\Integrations\ManifestProvider;
use App\Connections\Integrations\ModuleLoader;
use App\Files\Contracts\Files;
use App\Files\Enums\Permissions;
use App\Files\Enums\Place;
use App\Values\FilePath;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Integration modules are read from integration/<key>/integration.json, checked whole and built through the shared
 * provider (doc 169 revision 5, sections 3 to 5): the three shipped modules hydrate, a data-only module needs no PHP,
 * and a module with any unsafe or ambiguous declaration is refused before anything is built from it.
 */
final class IntegrationModulesTest extends TestCase
{
    public function test_the_three_shipped_modules_hydrate_through_the_shared_provider(): void
    {
        $registry = $this->app->make(IntegrationRegistry::class);

        $this->assertSame(['github', 'gitlab', 'linear'], array_map(fn ($module) => $module->key(), $registry->all()));

        foreach ($registry->all() as $module) {
            $this->assertSame(ManifestProvider::class, $module->definition->provider);
            $this->assertFalse($module->isAwaitingApproval());
        }

        $this->assertSame(['issue.lookup'], array_keys($registry->get('linear')->bindings->actions()));
        $this->assertSame('{base}/api/v4', $registry->get('gitlab')->definition->addresses->selfHosted['api']);
        $this->assertSame('https://github.com', $registry->get('github')->definition->addresses->defaultBase->root);
        $this->assertSame([], $registry->get('linear')->definition->addresses->selfHosted);
    }

    public function test_a_data_only_module_dropped_into_a_root_is_loaded_with_no_php(): void
    {
        $this->inRoot(['acme-tracker' => $this->manifest('acme-tracker')], function (FilePath $root) {
            $definitions = $this->app->make(ModuleLoader::class)->definitionsIn($root);
            $registry = IntegrationRegistry::of($definitions, new ManifestProvider());

            $this->assertTrue($registry->get('acme-tracker')->definition->isDataOnly());
            $this->assertFalse($registry->get('acme-tracker')->isAwaitingApproval());
        });
    }

    public function test_two_modules_claiming_one_key_are_refused_whole_and_the_registry_in_use_stays(): void
    {
        $inUse = $this->app->make(IntegrationRegistry::class);
        $gitlab = $inUse->get('gitlab')->definition;

        $refusal = $this->refusalOf(fn () => IntegrationRegistry::of([$gitlab, $gitlab], new ManifestProvider()));

        $this->assertSame(['gitlab', '/key'], [$refusal->module, $refusal->path]);
        $this->assertSame($inUse, $this->app->make(IntegrationRegistry::class));
        $this->assertCount(3, $inUse->all());
    }

    public function test_a_module_with_its_own_provider_registers_nothing_until_its_code_is_approved(): void
    {
        $manifest = $this->manifest('acme', [
            'provider' => 'JournalIntegrations\\Acme\\AcmeProvider',
            'handlers' => [['key' => 'issue.summary', 'class' => 'JournalIntegrations\\Acme\\IssueSummary']],
            'scripts' => [['key' => 'announce', 'path' => 'scripts/announce.php', 'runtime' => 'php', 'timeoutSeconds' => 5]],
            'hooks' => [['event' => 'account.connected', 'script' => 'announce']],
        ]);

        $module = IntegrationRegistry::of([IntegrationDefinition::fromManifest('acme', $manifest)], new ManifestProvider())->get('acme');

        $this->assertTrue($module->isAwaitingApproval());
        $this->assertSame([], $module->bindings->awaitingApproval());
        $this->assertInstanceOf(HandlerDeclaration::class, $module->definition->handlers[0]);
    }

    public function test_a_member_named_twice_is_refused_where_it_repeats(): void
    {
        $manifest = substr_replace($this->manifest('acme'), '"label": "Acme", "label": "Other",', 1, 0);

        $refusal = $this->refusalOf(fn () => IntegrationDefinition::fromManifest('acme', $manifest));

        $this->assertSame(['acme', '/label'], [$refusal->module, $refusal->path]);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function refusedManifests(): array
    {
        return [
            'an unsupported schema version' => [['schemaVersion' => 2], '/schemaVersion'],
            'a key that is not its folder' => [['key' => 'other'], '/key'],
            'an unsupported registration profile' => [['auth' => ['registration' => 'magic_link']], '/auth/registration'],
            'an endpoint outside the addresses' => [['auth' => ['token' => 'https://evil.example/token']], '/auth/token'],
            'an endpoint that climbs out of its path' => [['auth' => ['authorize' => '{web}/../oauth/authorize']], '/auth/authorize'],
            'a plain http base' => [['addresses' => ['defaultBase' => 'http://acme.example']], '/addresses/defaultBase'],
            'a base with a query' => [['addresses' => ['defaultBase' => 'https://acme.example/?x=1']], '/addresses/defaultBase'],
            'an identity value it does not read' => [['identity' => ['bindings' => ['email' => '/email']]], '/identity/bindings/email'],
            'a handler outside its namespace' => [['handlers' => [['key' => 'issue.summary', 'class' => 'App\\Models\\User']]], '/handlers/0/class'],
            'a binding to no operation' => [['bindings' => [['key' => 'issue.title', 'source' => 'issue.missing', 'pointer' => '/title', 'type' => 'string']]], '/bindings/0/source'],
            'a hook to no script' => [['hooks' => [['event' => 'account.connected', 'script' => 'missing']]], '/hooks/0/script'],
            'a script outside its folder' => [['scripts' => [['key' => 'run', 'path' => 'scripts/../run.php', 'runtime' => 'php', 'timeoutSeconds' => 5]]], '/scripts/0/path'],
            'a source on this machine' => [['source' => ['type' => 'package', 'path' => '/Users/someone/acme']], '/source/path'],
            'a member no declaration reads' => [['tokenSecret' => 'kept out of manifests'], '/tokenSecret'],
        ];
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    #[DataProvider('refusedManifests')]
    public function test_a_module_is_refused_at_the_member_it_gets_wrong(array $changes, string $path): void
    {
        $refusal = $this->refusalOf(fn () => IntegrationDefinition::fromManifest('acme', $this->manifest('acme', $changes)));

        $this->assertSame(['acme', $path], [$refusal->module, $refusal->path]);
    }

    public function test_a_root_with_a_folder_holding_no_manifest_is_refused(): void
    {
        $this->inRoot(['empty' => null], function (FilePath $root) {
            $refusal = $this->refusalOf(fn () => $this->app->make(ModuleLoader::class)->definitionsIn($root));

            $this->assertSame(['empty', IntegrationRefused::WHOLE_MANIFEST], [$refusal->module, $refusal->path]);
        });
    }

    /**
     * The shipped GitLab manifest under another key, with the given members merged in over it.
     *
     * @param  array<string, mixed>  $changes
     */
    private function manifest(string $key, array $changes = []): string
    {
        $files = $this->app->make(Files::class);
        $gitlab = $files->readJson(FilePath::in(Place::Project, 'integration/gitlab/'.ModuleLoader::MANIFEST));

        return json_encode(array_replace_recursive([...$gitlab, 'key' => $key, 'label' => 'Acme'], $changes), JSON_THROW_ON_ERROR);
    }

    /**
     * Runs the work on a scratch integration root holding the given modules; a module given no manifest is an empty folder.
     *
     * @param  array<string, string|null>  $modules
     */
    private function inRoot(array $modules, Closure $work): void
    {
        $files = $this->app->make(Files::class);

        $files->scratchFolder(function (FilePath $root) use ($files, $modules, $work) {
            foreach ($modules as $key => $manifest) {
                $files->makeFolder($root->child($key), Permissions::Shared);

                if ($manifest !== null) {
                    $files->write($root->child($key)->child(ModuleLoader::MANIFEST), $manifest);
                }
            }

            $work($root);
        });
    }

    private function refusalOf(Closure $work): IntegrationRefused
    {
        try {
            $work();
        } catch (IntegrationRefused $refusal) {
            return $refusal;
        }

        $this->fail('The module was not refused.');
    }
}
