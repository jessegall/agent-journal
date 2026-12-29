<?php

declare(strict_types=1);

namespace Tests\Engine\Data;

use App\Engine\Data\Attributes\Trimmed;
use Tests\Engine\Fixtures\CrateData;
use Tests\Engine\Fixtures\LabelBoxData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(Trimmed::class)]
final class TrimmedTest extends EngineTestCase
{
    public function test_the_blanks_around_a_text_go(): void
    {
        $this->assertSame('Winter coats', LabelBoxData::from(['label' => '  Winter coats '])->label);
    }

    public function test_a_text_that_may_not_be_there_stands_trimmed_in_its_option(): void
    {
        $given = CrateData::from([
            'label' => 'Kitchen',
            'owner' => '  Robin ',
        ]);

        $this->assertSame('Robin', $given->owner->get());
        $this->assertTrue(CrateData::from(['label' => 'Kitchen'])->owner->isEmpty());
    }
}
