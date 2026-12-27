<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Dto;

use Domain\Plugins\Dto\CommandmentsConfig;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CommandmentsConfig::class)]
final class CommandmentsConfigTest extends EngineTestCase
{
    private const string CONFIG = '{"paths": ["src", "packages/*/lib"], "exclude": ["**/tests", "src/made"]}';

    #[TestWith(['src/Orders/Order.cs', true])]
    #[TestWith(['packages/shop/lib/cart.ts', true])]
    #[TestWith(['packages/shop/web/lib/cart.ts', false])]
    #[TestWith(['packages/shop/demo/cart.ts', false])]
    #[TestWith(['scripts/build.py', false])]
    #[TestWith(['src/Orders/tests/OrderTest.cs', false])]
    #[TestWith(['src/made/routes.ts', false])]
    #[TestWith(['src/mades/routes.ts', true])]
    public function test_a_project_says_which_folders_are_judged(string $path, bool $isJudged): void
    {
        $config = CommandmentsConfig::fromJson(self::CONFIG)->get();

        $this->assertSame($isJudged, $config->judges($path));
    }

    public function test_without_folders_every_file_is_judged(): void
    {
        $this->assertTrue(CommandmentsConfig::none()->judges('scripts/build.py'));
        $this->assertTrue(CommandmentsConfig::fromJson('no config')->isEmpty());
    }
}
