<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Web;

use App\Engine\Reflection\SourceNodeAttributeValidator;
use App\Deprecated\Support\Types\HiddenAwareDataTransformer;
use Spatie\TypeScriptTransformer\Actions\LoadPhpClassNodeAction;
use Spatie\TypeScriptTransformer\Data\TransformationContext;
use Spatie\TypeScriptTransformer\PhpNodes\PhpClassNode;
use Spatie\TypeScriptTransformer\Transformed\Transformed;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptAlias;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptArray;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptObject;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptReference;
use Tests\Fixtures\Web\Types\BookData;
use Tests\Fixtures\Web\Types\CollectionProperties\CollectionData;
use Tests\Deprecated\TestCase;

final class HiddenAwareDataTransformerTest extends TestCase
{
    public function test_a_traits_imported_collection_item_becomes_a_typescript_reference(): void
    {
        $source = new LoadPhpClassNodeAction()->execute(base_path('tests/Deprecated/Fixtures/Web/Types/CollectionProperties/CollectionData.php'));
        $this->assertInstanceOf(PhpClassNode::class, $source);
        $transformer = new HiddenAwareDataTransformer(new SourceNodeAttributeValidator());

        foreach ([$source, PhpClassNode::fromClassString(CollectionData::class)] as $class) {
            $transformed = $transformer->transform($class, TransformationContext::createFromPhpClass($class));
            $this->assertInstanceOf(Transformed::class, $transformed);
            $alias = $transformed->getNode();
            $this->assertInstanceOf(TypeScriptAlias::class, $alias);
            $this->assertInstanceOf(TypeScriptObject::class, $alias->type);
            $this->assertCount(1, $alias->type->properties);
            $this->assertEquals(
                new TypeScriptArray([TypeScriptReference::referencingPhpClass(BookData::class)]),
                $alias->type->properties[0]->type,
            );
        }
    }
}
