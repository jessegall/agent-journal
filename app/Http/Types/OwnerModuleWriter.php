<?php

declare(strict_types=1);

namespace App\Http\Types;

use App\Engine\Domains\DomainFolder;
use Illuminate\Support\Str;
use Override;
use Spatie\TypeScriptTransformer\Collections\TransformedCollection;
use Spatie\TypeScriptTransformer\Data\WriteableFile;
use Spatie\TypeScriptTransformer\References\ClassStringReference;
use Spatie\TypeScriptTransformer\Transformed\Transformed;
use Spatie\TypeScriptTransformer\Writers\ModuleWriter;

/**
 * Writes one TypeScript module per owner: the app's types in generated/types/core, each domain's in
 * generated/types/<domain>, each with the limits of its Data, and generated/types/all re-exporting every one of them.
 */
final class OwnerModuleWriter extends ModuleWriter
{
    private const string FOLDER = 'generated/types';

    private const string CORE = 'core';

    private const string DOMAIN_PREFIX = 'Domain\\';

    public function __construct(private readonly FieldLimitReader $limits)
    {
        parent::__construct(self::FOLDER);
    }

    /**
     * The owners' modules and the module that re-exports them all.
     *
     * @param  array<Transformed>  $transformed
     * @param  TransformedCollection  $transformedCollection
     * @return array<WriteableFile>
     */
    #[Override]
    public function output(array $transformed, TransformedCollection $transformedCollection): array
    {
        $exports = [...$transformed, ...$this->limits->constantsOf($transformed)];
        $owners = self::locationByOwner($exports);
        $allText = self::allIndexOf($owners);

        return [
            ...parent::output($exports, $transformedCollection),
            new WriteableFile(self::FOLDER.'/all.ts', $allText),
        ];
    }

    /**
     * Puts each type in its owner's module, and gives the owners in order.
     *
     * @param  array<Transformed>  $transformed
     * @return list<string>
     */
    private static function locationByOwner(array $transformed): array
    {
        $owners = [];

        foreach ($transformed as $type) {
            $owner = self::ownerOf($type);

            $type->setLocation([$owner]);

            $owners[$owner] = $owner;
        }

        ksort($owners);

        return array_values($owners);
    }

    /**
     * The text of the index module that exports every owner's module.
     *
     * @param  list<string>  $owners
     * @return string
     */
    private static function allIndexOf(array $owners): string
    {
        $exports = array_map(self::exportLineOf(...), $owners);

        return implode("\n", $exports)."\n";
    }

    /**
     * The folder name of the domain that holds the type, or core for the app's own.
     */
    private static function ownerOf(Transformed $type): string
    {
        $reference = $type->getReference();
        $class = $reference instanceof ClassStringReference ? $reference->classString : self::CORE;

        if (! str_starts_with($class, self::DOMAIN_PREFIX)) {
            return self::CORE;
        }

        $domain = DomainFolder::nameOf($class);

        return Str::lower($domain);
    }

    /**
     * The line that re-exports an owner's module.
     */
    private static function exportLineOf(string $owner): string
    {
        return __('core.types.owner_module.export_line_of', ['owner' => $owner]);
    }
}
