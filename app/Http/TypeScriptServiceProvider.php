<?php

declare(strict_types=1);

namespace App\Http;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Options\Option;
use App\Http\Types\HiddenAwareDataTransformer;
use App\Http\Types\OwnerModuleWriter;
use Override;
use Spatie\LaravelTypeScriptTransformer\LaravelData\LaravelDataTypeScriptTransformerExtension;
use Spatie\LaravelTypeScriptTransformer\LaravelData\Transformers\DataClassTransformer;
use Spatie\LaravelTypeScriptTransformer\TypeScriptTransformerApplicationServiceProvider;
use Spatie\TypeScriptTransformer\References\ClassStringReference;
use Spatie\TypeScriptTransformer\Transformers\EnumTransformer;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptGeneric;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptNode;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptNull;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptRaw;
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
        $sources = [...$this->appSources(), ...$this->domainSources()];

        $config
            ->extension(new LaravelDataTypeScriptTransformerExtension())
            ->replaceTransformer(DataClassTransformer::class, new HiddenAwareDataTransformer())
            ->providedVisitorHook(
                static fn (TypeScriptGeneric $node): VisitorOperation => self::optionValueOf($node),
                [TypeScriptGeneric::class],
            )
            ->replaceType(Option::class, self::OPTION_TYPE)
            ->replaceType(stdClass::class, self::OBJECT_TYPE)
            ->replaceType(AccountProvider::class, 'string')
            ->replaceType(DriverModel::class, 'string')
            ->replaceType(DriverEffort::class, 'string')
            ->replaceType(ExtensionIcon::class, self::iconName())
            ->transformer(EnumTransformer::class)
            ->transformDirectories(...$sources)
            ->outputDirectory(resource_path('js'))
            ->writer($this->app->make(OwnerModuleWriter::class));
    }

    /**
     * Every folder of the app.
     *
     * @return list<string>
     */
    private function appSources(): array
    {
        return array_values($this->app->make('files')->directories(app_path()));
    }

    /**
     * The source folder of every listed domain, on or off, beside the class that names it: under domain/, or in vendor/ for
     * the domain of a package.
     *
     * @return list<string>
     */
    private function domainSources(): array
    {
        $domains = $this->app->make(DomainRegistry::class)->listed();

        return array_map(static fn (Domain $domain): string => DomainFolder::pathOf($domain).'/src', $domains);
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

        $values = array_map(self::sentTypeOf(...), $node->genericTypes);

        return VisitorOperation::replace(new TypeScriptUnion([...$values, new TypeScriptNull()]));
    }

    /**
     * A value's type with an extension's icon in a union written as its name, as the replaced node is not visited again.
     */
    private static function sentTypeOf(TypeScriptNode $type): TypeScriptNode
    {
        if (! $type instanceof TypeScriptUnion) {
            return $type;
        }

        return new TypeScriptUnion(array_map(self::iconNameTypeOf(...), $type->types));
    }

    /**
     * The name of an extension's icon for a reference to it; any other type as it is.
     */
    private static function iconNameTypeOf(TypeScriptNode $type): TypeScriptNode
    {
        $reference = $type instanceof TypeScriptReference ? $type->reference : null;
        $isIcon = $reference instanceof ClassStringReference && $reference->classString === ExtensionIcon::class;

        if ($isIcon) {
            return self::iconName();
        }

        return $type;
    }

    /**
     * How TypeScript writes the name of an extension's icon.
     */
    private static function iconName(): TypeScriptRaw
    {
        return new TypeScriptRaw('`${string}:${string}`');
    }
}
