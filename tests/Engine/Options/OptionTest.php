<?php

declare(strict_types=1);

namespace Tests\Engine\Options;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use PhpOption;

#[EngineTest(Option::class)]
final class OptionTest extends EngineTestCase
{
    public function test_the_makers_give_the_engine_s_some_and_none(): void
    {
        $this->assertInstanceOf(Some::class, Option::fromValue('lamp'));
        $this->assertInstanceOf(None::class, Option::fromValue(null));
        $this->assertInstanceOf(Some::class, Option::fromArraysValue(['shade' => 'linen'], 'shade'));
        $this->assertInstanceOf(None::class, Option::fromArraysValue(['shade' => 'linen'], 'bulb'));
        $this->assertInstanceOf(Some::class, Option::ensure('lamp'));
    }

    public function test_what_an_option_gives_back_stays_the_engine_s(): void
    {
        $lamp = Option::fromValue('lamp');

        $this->assertInstanceOf(Some::class, $lamp->map(strtoupper(...)));
        $this->assertInstanceOf(None::class, $lamp->filter(is_int(...)));
        $this->assertInstanceOf(Some::class, $lamp->flatMap(static fn (string $name): PhpOption\Option => new PhpOption\Some($name)));
        $this->assertInstanceOf(Some::class, new None()->orElse(new PhpOption\Some('shade')));
        $this->assertSame('LAMP', $lamp->map(strtoupper(...))->get());
    }

    public function test_a_library_option_becomes_the_engine_s_with_its_value(): void
    {
        $some = Option::fromOption(new PhpOption\Some('lamp'));

        $this->assertInstanceOf(Some::class, $some);
        $this->assertSame('lamp', $some->get());
        $this->assertInstanceOf(None::class, Option::fromOption(PhpOption\None::create()));
    }

    public function test_an_empty_option_of_either_library_is_none(): void
    {
        $this->assertTrue(Option::isNone(new None()));
        $this->assertTrue(Option::isNone(PhpOption\None::create()));
        $this->assertFalse(Option::isNone(new Some('lamp')));
        $this->assertFalse(Option::isNone(null));
    }
}
