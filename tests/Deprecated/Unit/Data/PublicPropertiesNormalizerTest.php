<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Data;

use App\Deprecated\Data\Normalizers\PublicPropertiesNormalizer;
use App\Deprecated\Sharing\Enums\ShareStatus;
use App\Deprecated\Sharing\Support\ShareProposalStatus;
use PHPUnit\Framework\TestCase;

/**
 * A plain object hands a value class its public properties by name; an enum and a non-object are left to the other
 * normalizers.
 */
final class PublicPropertiesNormalizerTest extends TestCase
{
    public function test_a_plain_object_gives_its_public_properties_with_their_typed_values(): void
    {
        $status = new ShareProposalStatus(4, ShareStatus::Proposed);

        $actual = new PublicPropertiesNormalizer()->normalize($status);
        $this->assertSame(
            ['number' => 4, 'status' => ShareStatus::Proposed],
            $actual,
        );
    }

    public function test_an_enum_and_an_array_are_left_as_they_are(): void
    {
        $normalizer = new PublicPropertiesNormalizer();

        $this->assertNull($normalizer->normalize(ShareStatus::Proposed));
        $this->assertNull($normalizer->normalize(['number' => 4]));
    }
}
