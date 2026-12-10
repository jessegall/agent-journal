<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Ui;

use App\Deprecated\Http\Navigation\Support\DraftBuilderRegistry;
use App\Deprecated\Support\Exceptions\DraftBuilderMissing;
use App\Deprecated\Support\Exceptions\DraftBuilderRepeated;
use Tests\Fixtures\ClientDeclarations\StubDraftBuilder;
use Tests\Deprecated\TestCase;

/**
 * Guided creation is offered only for a noun with a registered draft producer, and a producer runs only on the answers.
 */
final class DraftBuilderRegistryTest extends TestCase
{
    public function test_with_no_builder_registered_no_noun_offers_guided_creation(): void
    {
        $builders = new DraftBuilderRegistry($this->app);

        $this->assertFalse($builders->offersGuided('task'));
        $this->assertThrows(fn () => $builders->builderFor('task'), DraftBuilderMissing::class);
    }

    public function test_a_registered_builder_drafts_from_replies_and_a_noun_takes_only_one(): void
    {
        $title = 'Ship it';
        $builders = new DraftBuilderRegistry($this->app);
        $builders->register('task', StubDraftBuilder::class);

        $draft = $builders->builderFor('task')->draft([$title, 'Soon', 'Yes']);

        $this->assertTrue($builders->offersGuided('task'));
        $this->assertCount(3, $builders->builderFor('task')->questions());
        $this->assertSame(['title' => $title], $draft->fields);
        $this->assertSame(StubDraftBuilder::AGENT, $draft->agent);

        $this->assertThrows(
            fn () => $builders->register('task', StubDraftBuilder::class),
            DraftBuilderRepeated::class,
        );
    }
}
