<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Integrations\Contracts\ModuleSource;
use App\Connections\Integrations\Declarations\ActionDeclaration;
use App\Connections\Integrations\Declarations\AddressDeclaration;
use App\Connections\Integrations\Declarations\AuthDeclaration;
use App\Connections\Integrations\Declarations\BindingDeclaration;
use App\Connections\Integrations\Declarations\GitDeclaration;
use App\Connections\Integrations\Declarations\HandlerDeclaration;
use App\Connections\Integrations\Declarations\HookDeclaration;
use App\Connections\Integrations\Declarations\IdentityDeclaration;
use App\Connections\Integrations\Declarations\ModuleClasses;
use App\Connections\Integrations\Declarations\ModuleKeys;
use App\Connections\Integrations\Declarations\ModuleSources;
use App\Connections\Integrations\Declarations\PackageSource;
use App\Connections\Integrations\Declarations\ScriptDeclaration;
use App\Connections\Integrations\Values\EndpointTemplate;
use App\Connections\Integrations\Values\InstanceAddresses;
use App\Connections\Integrations\Values\InstanceBase;

/**
 * One integration module, read from its integration.json in schema version 1 and checked whole before anything is
 * built from it. Its key, equal to its folder's name, and its issuer are its stable identity; secrets and live account
 * details never live in it.
 */
final readonly class IntegrationDefinition
{
    public const int SCHEMA_VERSION = 1;

    private const array MEMBERS = [
        'schemaVersion',
        'source',
        'key',
        'issuer',
        'label',
        'provider',
        'auth',
        'identity',
        'capabilities',
        'git',
        'addresses',
        'registrationRoutes',
        'actions',
        'handlers',
        'bindings',
        'hooks',
        'scripts',
    ];

    /**
     * @param  class-string  $provider  the shared IntegrationProvider, or a class of the module's own namespace
     * @param  list<string>  $capabilities
     * @param  array<string, EndpointTemplate>  $registrationRoutes
     * @param  list<ActionDeclaration>  $actions
     * @param  list<HandlerDeclaration>  $handlers
     * @param  list<BindingDeclaration>  $bindings
     * @param  list<HookDeclaration>  $hooks
     * @param  list<ScriptDeclaration>  $scripts
     */
    private function __construct(
        public string $key,
        public EndpointTemplate $issuer,
        public string $label,
        public string $provider,
        public ModuleSource $source,
        public AuthDeclaration $auth,
        public IdentityDeclaration $identity,
        public array $capabilities,
        public AddressDeclaration $addresses,
        public GitDeclaration|null $git,
        public array $registrationRoutes,
        public array $actions,
        public array $handlers,
        public array $bindings,
        public array $hooks,
        public array $scripts,
    ) {}

    /**
     * Reads the manifest of the module in the named folder; the module's key must be the folder's name.
     */
    public static function fromManifest(string $folderName, string $json): self
    {
        $fields = ManifestFields::of($folderName, ManifestJson::decode($folderName, $json));
        $fields->onlyMembers(self::MEMBERS);

        if ($fields->integer('schemaVersion') !== self::SCHEMA_VERSION) {
            throw $fields->refusal('schemaVersion', 'it is not a schema version this journal reads');
        }

        $key = ModuleKeys::module($fields, 'key');

        if ($key !== $folderName) {
            throw $fields->refusal('key', "it is not the name of the module's folder, {$folderName}");
        }

        $addresses = AddressDeclaration::read($fields->object('addresses'));
        $capabilities = ModuleKeys::operations($fields, 'capabilities');
        $namespace = ModuleClasses::namespaceOf($key);

        $actions = array_map(
            fn (ManifestFields $action) => ActionDeclaration::read($action, $addresses, $capabilities),
            $fields->objects('actions'),
        );

        $handlers = array_map(
            fn (ManifestFields $handler) => HandlerDeclaration::read($handler, $namespace),
            $fields->objects('handlers'),
        );

        $scripts = array_map(ScriptDeclaration::read(...), $fields->objects('scripts'));

        $operations = [
            ...array_map(fn (ActionDeclaration $action) => $action->key, $actions),
            ...array_map(fn (HandlerDeclaration $handler) => $handler->key, $handlers),
        ];

        self::assertUniqueKeys($fields, 'actions and handlers', $operations);
        self::assertUniqueKeys($fields, 'scripts', array_map(fn ($script) => $script->key, $scripts));
        $scriptKeys = array_map(fn (ScriptDeclaration $script) => $script->key, $scripts);

        return new self(
            $key,
            $addresses->endpoint($fields, 'issuer'),
            $fields->string('label'),
            ModuleClasses::provider($fields, $namespace),
            $fields->has('source') ? ModuleSources::read($fields->object('source')) : new PackageSource('.'),
            AuthDeclaration::read($fields->object('auth'), $addresses),
            IdentityDeclaration::read($fields->object('identity'), $addresses),
            $capabilities,
            $addresses,
            $fields->has('git') ? GitDeclaration::read($fields->object('git'), $addresses) : null,
            self::routesOf($fields, $addresses),
            $actions,
            $handlers,
            array_map(
                fn (ManifestFields $binding) => BindingDeclaration::read($binding, $operations),
                $fields->objects('bindings'),
            ),
            array_map(
                fn (ManifestFields $hook) => HookDeclaration::read($hook, $scriptKeys),
                $fields->objects('hooks'),
            ),
            $scripts,
        );
    }

    /**
     * Reads a module's manifest as a package supplies it, whatever folder it came in: its key names the module.
     */
    public static function fromPackage(string $json): self
    {
        $key = ManifestFields::of('the package', ManifestJson::decode('the package', $json))->string('key');

        return self::fromManifest($key, $json);
    }

    /**
     * The PHP classes and scripts of the module's own that would run once approved, its provider first.
     *
     * @return list<string>
     */
    public function code(): array
    {
        return [
            $this->provider,
            ...array_map(fn (HandlerDeclaration $handler) => $handler->class, $this->handlers),
            ...array_map(fn (ScriptDeclaration $script) => $script->path, $this->scripts),
        ];
    }

    /**
     * Whether the module runs on its manifest alone: the shared provider, and no PHP handler, hook or script.
     */
    public function isDataOnly(): bool
    {
        return $this->provider === IntegrationProvider::class
            && $this->handlers === []
            && $this->hooks === []
            && $this->scripts === [];
    }

    /**
     * The addresses of the installation at the given base, resolved once before Connect: the hosted service at exactly
     * the manifest's default base, otherwise a self-hosted installation where the module offers one.
     */
    public function addressesAt(InstanceBase $base): InstanceAddresses
    {
        return $this->addresses->resolve($base, $this->key);
    }

    /**
     * @return array<string, EndpointTemplate>
     */
    private static function routesOf(ManifestFields $fields, AddressDeclaration $addresses): array
    {
        if (! $fields->has('registrationRoutes')) {
            return [];
        }

        $routes = $fields->object('registrationRoutes');

        return array_combine(
            $routes->names(),
            array_map(fn (string $route) => $addresses->endpoint($routes, $route), $routes->names()),
        );
    }

    /**
     * @param  list<string>  $keys
     */
    private static function assertUniqueKeys(ManifestFields $fields, string $what, array $keys): void
    {
        foreach (array_count_values($keys) as $key => $count) {
            if ($count > 1) {
                throw $fields->refusal((string) $key, "two of its {$what} share this key");
            }
        }
    }
}
