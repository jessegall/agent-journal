<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domains\DomainEntry;
use App\Domains\DomainRegistry;
use App\Drivers\DriverKey;
use App\Profiles\ProfileKey;
use App\Support\ClientDeclarationSet;
use App\Support\Reflection\SourceNodeAttributeCheck;
use App\Support\Types\DomainTypeWriter;
use App\Support\Types\HiddenAwareDataTransformer;
use App\Support\Types\TypeOwnerResolver;
use App\Support\Types\TypeScriptProviderRegistry;
use Spatie\LaravelTypeScriptTransformer\LaravelData\LaravelDataTypeScriptTransformerExtension;
use Spatie\LaravelTypeScriptTransformer\LaravelData\Transformers\DataClassTransformer;
use Spatie\LaravelTypeScriptTransformer\TypeScriptTransformerApplicationServiceProvider;
use Spatie\TypeScriptTransformer\Transformers\EnumTransformer;
use Spatie\TypeScriptTransformer\TypeScriptTransformerConfigFactory;

/**
 * The TypeScript transformer's configuration, which version 3 keeps in this provider: Laravel Data with the
 * hidden-aware transformer, the enums of app and each domain, and the types each domain's provider writes. It writes
 * each owner's types to resources/js/generated/types/<owner>/index.ts.
 */
final class TypeScriptServiceProvider extends TypeScriptTransformerApplicationServiceProvider
{
    public function register(): void
    {
        parent::register();

        $this->app->singleton(TypeOwnerResolver::class, $this->typeOwners(...));
    }

    protected function configure(TypeScriptTransformerConfigFactory $config): void
    {
        $registry = $this->app->make(DomainRegistry::class);

        $config
            ->extension(new LaravelDataTypeScriptTransformerExtension())
            ->replaceTransformer(
                DataClassTransformer::class,
                new HiddenAwareDataTransformer(new SourceNodeAttributeCheck()),
            )
            ->replaceType(DriverKey::class, 'string')
            ->replaceType(ProfileKey::class, 'string')
            ->transformer(EnumTransformer::class)
            ->transformDirectories(...$this->sourceFolders($registry))
            ->outputDirectory(resource_path('js'))
            ->writer(new DomainTypeWriter($this->app->make(TypeOwnerResolver::class)));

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

        $outside = array_filter(
            $folders,
            fn (string $folder) => ! str_starts_with($folder, app_path()),
        );

        return array_values(array_unique([app_path(), ...$outside]));
    }

    private function typeOwners(): TypeOwnerResolver
    {
        $names = $this->app->make(DomainRegistry::class)->namesByNamespace();
        $declarations = $this->app->make(ClientDeclarationSet::class);

        return TypeOwnerResolver::of($names, $declarations);
    }
}
