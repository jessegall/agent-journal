<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

use App\Engine\Reflection\ReflectorCache;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;

abstract class ReflectionTestCase extends TestCase
{
    private Container $previousContainer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousContainer = Container::getInstance();
        $container = new Container();
        $container->singleton(ReflectorCache::class);
        Container::setInstance($container);
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previousContainer);

        parent::tearDown();
    }
}
