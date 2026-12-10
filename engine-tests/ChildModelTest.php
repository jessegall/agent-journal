<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Domains\ChildModel;
use App\Engine\Domains\Exceptions\ChildModelReadRefused;
use App\Engine\Testing\Attributes\EngineTest;
use EngineTests\Fixtures\Book;

#[EngineTest(ChildModel::class)]
final class ChildModelTest extends TestDomainTestCase
{
    public function test_a_child_is_never_read_on_its_own(): void
    {
        $this->assertThrows(fn () => Book::query(), ChildModelReadRefused::class);
        $this->assertThrows(fn () => Book::find('01JABCDEFGHJKMNPQRSTVWXYZ0'), ChildModelReadRefused::class);
        $this->assertThrows(fn () => Book::all(), ChildModelReadRefused::class);
    }
}
