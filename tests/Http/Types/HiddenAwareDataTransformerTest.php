<?php

declare(strict_types=1);

namespace Tests\Http\Types;

use App\Http\Types\HiddenAwareDataTransformer;
use Spatie\TypeScriptTransformer\Actions\ExecuteProvidedClosuresAction;
use Spatie\TypeScriptTransformer\Collections\TransformedCollection;
use Spatie\TypeScriptTransformer\Data\TransformationContext;
use Spatie\TypeScriptTransformer\Data\WritingContext;
use Spatie\TypeScriptTransformer\PhpNodes\PhpClassNode;
use Spatie\TypeScriptTransformer\Transformed\Transformed;
use Spatie\TypeScriptTransformer\TypeScriptTransformerConfig;
use Tests\Fixtures\PageFamilies\FirstLoadPage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The type of a page says which values are there on its first load: every one but those asked for, sent later or left out.
 */
#[TestSubject(HiddenAwareDataTransformer::class)]
final class HiddenAwareDataTransformerTest extends EngineTestCase
{
    public function test_a_value_sent_with_the_page_is_always_there(): void
    {
        $written = $this->writtenTypeOf(FirstLoadPage::class);

        $this->assertStringContainsString("\nplain: string,", $written);
        $this->assertStringContainsString("\nlazy: string,", $written);
        $this->assertStringContainsString("\nnullable: string | null,", $written);
        $this->assertStringContainsString("\nlive: string,", $written);
        $this->assertStringContainsString("\nlazyOrLive: string,", $written);
        $this->assertStringContainsString("\nscrolled: string,", $written);
        $this->assertStringContainsString("\nonce: string,", $written);
        $this->assertStringContainsString("\nalways: string,", $written);
        $this->assertStringContainsString("\nliveList: string[],", $written);
    }

    public function test_a_value_asked_for_sent_later_or_left_out_may_be_missing(): void
    {
        $written = $this->writtenTypeOf(FirstLoadPage::class);

        $this->assertStringContainsString("\noptional?: string,", $written);
        $this->assertStringContainsString("\ndeferred?: string,", $written);
        $this->assertStringContainsString("\nliveOrOptional?: string,", $written);
        $this->assertStringContainsString("\nlazyOrDeferred?: string,", $written);
        $this->assertStringContainsString("\noptionalList?: string[],", $written);
        $this->assertStringContainsString("\nleftOut?: string,", $written);
        $this->assertStringContainsString("\nmarked?: string,", $written);
    }

    public function test_an_optional_date_is_sent_as_a_string_or_null(): void
    {
        $node = PhpClassNode::fromClassString(FirstLoadPage::class);
        $context = TransformationContext::createFromPhpClass($node);
        $transformed = new HiddenAwareDataTransformer()->transform($node, $context);
        $this->assertInstanceOf(Transformed::class, $transformed);

        $config = $this->app->make(TypeScriptTransformerConfig::class);
        $types = new TransformedCollection([$transformed]);
        new ExecuteProvidedClosuresAction($config)->execute($types);

        $written = $transformed->getNode()->write(new WritingContext([]));

        $this->assertStringContainsString("\npublishedAt: string | null,", $written);
    }

    /**
     * The class as the TypeScript type the transformer makes of it.
     *
     * @param  class-string  $class
     * @return string
     */
    private function writtenTypeOf(string $class): string
    {
        $node = PhpClassNode::fromClassString($class);
        $context = TransformationContext::createFromPhpClass($node);
        $transformed = new HiddenAwareDataTransformer()->transform($node, $context);

        $this->assertInstanceOf(Transformed::class, $transformed);

        return $transformed->getNode()->write(new WritingContext([]));
    }
}
