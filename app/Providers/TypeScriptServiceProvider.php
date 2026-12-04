<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domains\DomainEntry;
use App\Domains\DomainRegistry;
use App\Support\ClientDeclarations;
use App\Support\Reflection\SourceNodeAttributes;
use App\Support\Types\DomainTypeWriter;
use App\Support\Types\HiddenAwareDataTransformer;
use App\Support\Types\TypeOwners;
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
    /**
     * The container tag a domain gives a TransformedProvider of types no class declares, such as a wire written from a
     * map.
     */
    public const string PROVIDER_TAG = 'typescript.providers';

    public function register(): void
    {
        parent::register();

        $this->app->singleton(TypeOwners::class, $this->typeOwners(...));
    }

    protected function configure(TypeScriptTransformerConfigFactory $config): void
    {
        $registry = $this->app->make(DomainRegistry::class);

        $config
            ->extension(new LaravelDataTypeScriptTransformerExtension())
            ->replaceTransformer(DataClassTransformer::class, new HiddenAwareDataTransformer(new SourceNodeAttributes()))
            ->transformer(EnumTransformer::class)
            ->transformDirectories(...$this->sourceFolders($registry))
            ->outputDirectory(resource_path('js'))
            ->writer(new DomainTypeWriter($this->app->make(TypeOwners::class)));

        foreach ($this->app->tagged(self::PROVIDER_TAG) as $provider) {
            $config->provider($provider);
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

    private function typeOwners(): TypeOwners
    {
        $names = $this->app->make(DomainRegistry::class)->namesByNamespace();
        $declarations = $this->app->make(ClientDeclarations::class);

        return TypeOwners::of($names, $declarations);
    }
}
