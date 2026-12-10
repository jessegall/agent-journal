<?php

declare(strict_types=1);

namespace App\Deprecated\Providers;

use App\Deprecated\Domains\DomainEntry;
use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Support\ClientDeclarationSet;
use App\Engine\Reflection\SourceNodeAttributeValidator;
use App\Deprecated\Support\Types\DomainTypeWriter;
use App\Deprecated\Support\Types\HiddenAwareDataTransformer;
use App\Deprecated\Support\Types\TypeOwnerMap;
use App\Deprecated\Support\Types\TypeScriptProviderRegistry;
use Spatie\LaravelTypeScriptTransformer\LaravelData\LaravelDataTypeScriptTransformerExtension;
use Spatie\LaravelTypeScriptTransformer\LaravelData\Transformers\DataClassTransformer;
use Spatie\LaravelTypeScriptTransformer\TypeScriptTransformerApplicationServiceProvider;
use Spatie\TypeScriptTransformer\Transformers\EnumTransformer;
use Spatie\TypeScriptTransformer\TypeScriptTransformerConfigFactory;

/**
 * The TypeScript transformer's configuration, which version 3 keeps in this provider: Laravel Data with the
 * hidden-aware transformer, the enums of app and each domain, and the types each domain's provider writes. It writes
 * each owner's types to resources/js/generated/types/<owner>/index.ts.
 *
 * @deprecated
 */
final class TypeScriptServiceProvider extends TypeScriptTransformerApplicationServiceProvider
{
    public function register(): void
    {
        parent::register();

        $this->app->singleton(TypeOwnerMap::class, $this->typeOwners(...));
    }

    protected function configure(TypeScriptTransformerConfigFactory $config): void
    {
        $registry = $this->app->make(DomainRegistry::class);

        $config
            ->extension(new LaravelDataTypeScriptTransformerExtension())
            ->replaceTransformer(
                DataClassTransformer::class,
                new HiddenAwareDataTransformer(new SourceNodeAttributeValidator()),
            )
            ->replaceType(DriverKey::class, 'string')
            ->replaceType(StartProfileKey::class, 'string')
            ->transformer(EnumTransformer::class)
            ->transformDirectories(...$this->sourceFolders($registry))
            ->outputDirectory(resource_path('js'))
            ->writer(new DomainTypeWriter($this->app->make(TypeOwnerMap::class)));

        foreach ($this->app->make(TypeScriptProviderRegistry::class)->all() as $provider) {
            $config->provider($this->app->make($provider));
        }
    }

    /**
     * app, and the folder of every installed domain that lives outside it.
     *
     * @return list<string>
     */
    private function sourceFolders(DomainRegistry $registry): array
    {
        $folders = array_map(fn (DomainEntry $entry) => $entry->folder, $registry->all());

        $outside = collect($folders)->reject(fn (string $folder) => str_starts_with($folder, app_path()))->all();

        return array_values(array_unique([app_path(), ...$outside]));
    }

    private function typeOwners(): TypeOwnerMap
    {
        $names = $this->app->make(DomainRegistry::class)->namesByNamespace();
        $declarations = $this->app->make(ClientDeclarationSet::class);

        return TypeOwnerMap::of($names, $declarations);
    }
}
