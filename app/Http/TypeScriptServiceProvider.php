<?php

declare(strict_types=1);

namespace App\Http;

use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Http\Types\HiddenAwareDataTransformer;
use App\Http\Types\OwnerModuleWriter;
use Override;
use PhpOption\Option;
use Spatie\LaravelTypeScriptTransformer\LaravelData\LaravelDataTypeScriptTransformerExtension;
use Spatie\LaravelTypeScriptTransformer\LaravelData\Transformers\DataClassTransformer;
use Spatie\LaravelTypeScriptTransformer\TypeScriptTransformerApplicationServiceProvider;
use Spatie\TypeScriptTransformer\References\ClassStringReference;
use Spatie\TypeScriptTransformer\Transformers\EnumTransformer;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptGeneric;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptNull;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptReference;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptUnion;
use Spatie\TypeScriptTransformer\TypeScriptTransformerConfigFactory;
use Spatie\TypeScriptTransformer\Visitor\VisitorOperation;
use stdClass;

/**
 * Writes the TypeScript types of the app's and the domains' page objects, Data, Resources and enums marked for
 * TypeScript into resources/js/generated/types, one module per owner.
 */
final class TypeScriptServiceProvider extends TypeScriptTransformerApplicationServiceProvider
{
    private const string DEPRECATED_FOLDER = 'Deprecated';

    /**
     * An Option is sent as its value or null; an Option named without its value's type holds a string.
     */
    private const string OPTION_TYPE = 'string | null';

    private const string OBJECT_TYPE = 'Record<string, unknown>';

    /**
     * Transforms the app and every domain's source, writing each owner's types to its own module.
     */
    #[Override]
    protected function configure(TypeScriptTransformerConfigFactory $config): void
    {
        $sources = [
            ...$this->appSources(),
            ...$this->domainSources(),
        ];

        $config
            ->extension(new LaravelDataTypeScriptTransformerExtension())
            ->replaceTransformer(DataClassTransformer::class, new HiddenAwareDataTransformer())
            ->providedVisitorHook(
                static fn (TypeScriptGeneric $node) => self::optionValueOf($node),
                [
                    TypeScriptGeneric::class,
                ],
            )
            ->replaceType(Option::class, self::OPTION_TYPE)
            ->replaceType(stdClass::class, self::OBJECT_TYPE)
            ->replaceType(AccountProvider::class, 'string')
            ->replaceType(DriverModel::class, 'string')
            ->replaceType(DriverEffort::class, 'string')
            ->transformer(EnumTransformer::class)
            ->transformDirectories(...$sources)
            ->outputDirectory(resource_path('js'))
            ->writer(new OwnerModuleWriter());
    }

    /**
     * Every folder of the app but the one holding code marked `@deprecated`, which no longer loads.
     *
     * @return list<string>
     */
    private function appSources(): array
    {
        $folders = $this->app->make('files')->directories(app_path());
        $oldFiles = app_path(self::DEPRECATED_FOLDER);

        return array_values(array_diff($folders, [$oldFiles]));
    }

    /**
     * The source folder of every domain the journal runs, read from its class's namespace.
     *
     * @return list<string>
     */
    private function domainSources(): array
    {
        $domains = $this->app->make(DomainRegistry::class)->classes();

        return array_map(self::sourceOf(...), $domains);
    }

    /**
     * The source folder of a domain class: domain/<folder>/src for the folder its namespace names.
     */
    private static function sourceOf(string $domain): string
    {
        $folder = DomainFolder::of($domain);

        return base_path("domain/{$folder}/src");
    }

    /**
     * An Option of a value as that value or null, such as Option<string> as string | null; any other generic as it is.
     */
    private static function optionValueOf(TypeScriptGeneric $node): VisitorOperation
    {
        $reference = $node->type instanceof TypeScriptReference ? $node->type->reference : null;
        $isOption = $reference instanceof ClassStringReference && $reference->classString === Option::class;

        if (! $isOption) {
            return VisitorOperation::keep();
        }

        $valueOrNull = new TypeScriptUnion([...$node->genericTypes, new TypeScriptNull()]);

        return VisitorOperation::replace($valueOrNull);
    }
}
