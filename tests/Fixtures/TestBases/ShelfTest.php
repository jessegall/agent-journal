<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestBases;

use App\Engine\Docker\Contracts\DockerService;
use PHPUnit\Framework\TestCase;

final class ShelfTest extends TestCase
{
    public function test_it_builds(): void
    {
        $docker = $this->createMock(DockerService::class);

        $this->assertNotNull($docker);
    }
}
