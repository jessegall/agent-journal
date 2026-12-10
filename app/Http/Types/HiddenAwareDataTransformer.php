<?php

declare(strict_types=1);

namespace App\Http\Types;

use Inertia\AlwaysProp;
use Inertia\DeferProp;
use Inertia\LiveProp;
use Inertia\OnceProp;
use Inertia\OptionalProp;
use Inertia\ScrollProp;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelTypeScriptTransformer\LaravelData\Transformers\DataClassTransformer;
use Spatie\TypeScriptTransformer\PhpNodes\PhpClassNode;
use Spatie\TypeScriptTransformer\PhpNodes\PhpPropertyNode;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptProperty;

/**
 * Transforms a Data class to its TypeScript type, leaving out what a page never sends: a property marked #[Hidden], such
 * as an injected request or store. An Inertia prop type makes its property optional, as Spatie's lazies do.
 */
final class HiddenAwareDataTransformer extends DataClassTransformer
{
    /**
     * The Inertia prop types a page property may be declared with, each sent only when Inertia asks for it.
     */
    private const array INERTIA_PROP_TYPES = [
        OptionalProp::class,
        DeferProp::class,
        OnceProp::class,
        AlwaysProp::class,
        LiveProp::class,
        ScrollProp::class,
    ];

    public function __construct()
    {
        parent::__construct(self::INERTIA_PROP_TYPES);
    }

    /**
     * Whether the property stays out of the type: hidden by the transformer's own attribute or by Spatie's.
     */
    protected function isPropertyHidden(
        PhpPropertyNode $phpPropertyNode,
        PhpClassNode $phpClassNode,
        TypeScriptProperty $property,
    ): bool {
        $isHiddenFromData = $phpPropertyNode->getAttributes(Hidden::class) !== [];

        return $isHiddenFromData || parent::isPropertyHidden($phpPropertyNode, $phpClassNode, $property);
    }
}
