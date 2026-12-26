<?php

declare(strict_types=1);

namespace Tests\Fixtures\OptionalRequirements\Domain\Zebras\Tests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Tests\Fixtures\OptionalRequirements\Domain\Fields\FieldsDomain;
use Tests\Fixtures\OptionalRequirements\Domain\Stables\Stall;
use Tests\Fixtures\OptionalRequirements\Domain\Stables\StablesDomain;

final class UnmarkedStallTest
{
    public function __construct(private Stall $stall) {}
}

#[RequiresOptionalDomain(StablesDomain::class)]
final class MarkedStallTest
{
    public function __construct(private Stall $stall) {}
}

#[RequiresOptionalDomain(FieldsDomain::class)]
final class UndeclaredFieldsTest
{}
