<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Domains\ArgumentReader;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use InvalidArgumentException;

#[EngineTest(ArgumentReader::class)]
final class ArgumentReaderTest extends EngineTestCase
{
    public function test_single_items_and_lists_become_one_list(): void
    {
        $this->assertSame(['a', 'b', 'c'], ArgumentReader::itemsOf(['a', ['b', 'c'], []]));
    }

    public function test_an_id_given_twice_counts_once(): void
    {
        $this->assertSame(['a', 'b'], ArgumentReader::idsOf(['a', ['b', 'a']]));
    }

    public function test_a_blank_id_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ArgumentReader::idsOf(['a', [' ']]);
    }

    public function test_a_list_with_keys_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ArgumentReader::itemsOf([['first' => 'a']]);
    }
}
