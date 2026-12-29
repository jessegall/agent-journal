<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Http\Data\ListFrameData;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;
use Spatie\TypeScriptTransformer\References\ClassStringReference;
use Spatie\TypeScriptTransformer\Transformed\Transformed;
use Spatie\TypeScriptTransformer\TransformedProviders\TransformedProvider;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptAlias;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptReference;
use Tests\Support\AffectedTests\ExtensionTypeProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExtensionTypeProvider::class)]
final class ExtensionTypeProviderTest extends EngineTestCase
{
    public function test_it_resolves_only_referenced_types_from_the_existing_module(): void
    {
        $folder = sys_get_temp_dir().'/extension-types-'.Str::random(8);
        File::ensureDirectoryExists($folder.'/core');
        File::put($folder.'/core/index.ts', "export type ListFrameData = {};\nexport type UnusedData = {};\n");

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));

        $source = new class implements TransformedProvider
        {
            /**
             * {@inheritDoc}
             */
            #[Override]
            public function provide(): array
            {
                $reference = TypeScriptReference::referencingPhpClass(ListFrameData::class);
                $alias = new TypeScriptAlias('ExtensionPage', $reference);
                $owner = new ClassStringReference('Domain\\Example\\Page');

                return [new Transformed($alias, $owner, ['example'])];
            }
        };

        $provider = new ExtensionTypeProvider($source, $this->app->make(Filesystem::class), $folder);
        $types = $provider->provide();

        $this->assertCount(2, $types);
        $this->assertEquals(new ClassStringReference(ListFrameData::class), $types[1]->getReference());
        $this->assertSame(['core'], $types[1]->getLocation());
    }
}
