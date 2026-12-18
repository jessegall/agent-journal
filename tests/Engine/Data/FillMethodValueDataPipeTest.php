<?php

declare(strict_types=1);

namespace Tests\Engine\Data;

use App\Engine\Data\Pipes\FillMethodValueDataPipe;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Tests\Engine\Fixtures\Lantern;
use Tests\Engine\Fixtures\LanternResource;

#[EngineTest(FillMethodValueDataPipe::class)]
final class FillMethodValueDataPipeTest extends EngineTestCase
{
    public function test_a_resource_reads_the_answer_of_its_model_s_question(): void
    {
        $burning = LanternResource::from(new Lantern(['label' => 'burning']));
        $dark = LanternResource::from(new Lantern(['label' => 'dark']));

        $this->assertTrue($burning->isLit);
        $this->assertFalse($dark->isLit);
    }

    public function test_a_method_that_takes_a_value_or_returns_a_relation_is_left_to_the_default(): void
    {
        $lantern = LanternResource::from(new Lantern(['label' => 'burning']));

        $this->assertFalse($lantern->isBrighterThan);
        $this->assertCount(0, $lantern->wicks);
    }
}
