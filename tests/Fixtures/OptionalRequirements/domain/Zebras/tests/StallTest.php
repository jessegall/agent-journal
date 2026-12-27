<?php

declare(strict_types=1);

namespace Tests\Fixtures\OptionalRequirements\Domain\Zebras\Tests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Tests\Fixtures\OptionalRequirements\Domain\Fields\FieldsDomain;
use Tests\Fixtures\OptionalRequirements\Domain\Stables\Stall;
use Tests\Fixtures\OptionalRequirements\Domain\Stables\StablesDomain;
use Tests\Fixtures\OptionalRequirements\Domain\Zebras\ZebraPage;
use Tests\Fixtures\OptionalRequirements\Domain\Zebras\ZebraStallPage;
use Tests\Support\Attributes\TestSubject;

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

#[TestSubject(ZebraStallPage::class)]
final class ZebraStallPageTest
{
    public function __construct(private Stall $stall) {}
}

#[TestSubject(ZebraPage::class)]
final class ZebraPageTest
{
    public function __construct(private Stall $stall) {}
}

#[RequiresOptionalDomain(StablesDomain::class)]
trait SeedsStalls
{
    private Stall $seeded;
}

final class SeededStallTest
{
    use SeedsStalls;

    public function __construct(private Stall $stall) {}
}
