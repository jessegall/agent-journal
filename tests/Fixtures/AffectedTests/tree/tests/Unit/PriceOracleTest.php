<?php
namespace Tests\Unit;
use App\Services\PriceCalculator;
use PHPUnit\Framework\Attributes\Group;
#[Group("end-to-end")]
final class PriceOracleTest { public function test_oracle(): void { new PriceCalculator(); } }
