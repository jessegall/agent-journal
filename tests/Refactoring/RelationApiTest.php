<?php

declare(strict_types=1);

namespace Tests\Refactoring;

use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tools\Refactoring\PHP\Tools\Models\RelationApi;

/**
 * Runs the relation generator's fixture tests.
 */
#[TestSubject(RelationApi::class)]
final class RelationApiTest extends EngineTestCase
{
    public function test_the_generator_proves_itself(): void
    {
        $this->assertSame([], RelationApi::tests()->failures());
    }
}
