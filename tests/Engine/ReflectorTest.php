<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Reflection\Reflector;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Tests\Engine\Fixtures\Book;
use Tests\Engine\Fixtures\OrphanedChild;

#[EngineTest(Reflector::class)]
final class ReflectorTest extends EngineTestCase
{
    public function test_a_class_that_loads_exists(): void
    {
        $this->assertTrue(Reflector::exists(Book::class));
    }

    public function test_a_class_whose_parent_is_gone_does_not_exist(): void
    {
        $this->assertFalse(Reflector::exists(OrphanedChild::class));
    }

    public function test_a_class_whose_parent_is_gone_is_a_subtype_of_nothing(): void
    {
        $this->assertFalse(Reflector::isStrictSubtype(OrphanedChild::class, Book::class));
        $this->assertFalse(Reflector::matchesType(OrphanedChild::class, Book::class));
    }

    public function test_a_name_no_file_declares_does_not_exist(): void
    {
        $this->assertFalse(Reflector::exists('Tests\Engine\Fixtures\NoSuchClass'));
    }
}
