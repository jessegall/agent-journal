<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

use App\Support\Reflection\ReflectionCatalogue;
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
        $container->singleton(ReflectionCatalogue::class);
        Container::setInstance($container);
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previousContainer);

        parent::tearDown();
    }
}
