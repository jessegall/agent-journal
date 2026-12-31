<?php

declare(strict_types=1);

namespace Tests\Engine\Data;

use App\Engine\Data\Pipes\NullOptionDataPipe;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Tests\Fixtures\DatedText\MomentData;
use Tests\Fixtures\DatedText\MomentResource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NullOptionDataPipe::class)]
final class NullOptionDataPipeTest extends EngineTestCase
{
    public function test_a_date_given_to_a_text_of_a_data_or_a_resource_keeps_its_offset(): void
    {
        $at = CarbonImmutable::parse('2026-12-31 09:27:42', 'Europe/Amsterdam');

        $data = MomentData::from([
            'at' => $at,
            'maybeAt' => new Some($at),
        ])->toArray();

        $this->assertSame(['at' => '2026-12-31T09:27:42+01:00', 'maybeAt' => '2026-12-31T08:27:42+00:00'], $data);
        $this->assertSame('2026-12-31T09:27:42+01:00', MomentResource::from(['at' => $at])->at);
    }
}
