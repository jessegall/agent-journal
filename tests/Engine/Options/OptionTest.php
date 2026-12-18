<?php

declare(strict_types=1);

namespace Tests\Engine\Options;

use App\Engine\Domains\Concerns\ClearsOptions;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Database\Eloquent\Model;
use Override;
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
        $this->assertInstanceOf(None::class, Option::fromOption());
    }

    public function test_an_empty_option_of_either_library_is_none(): void
    {
        $this->assertTrue(Option::isNone(new None()));
        $this->assertTrue(Option::isNone(PhpOption\None::create()));
        $this->assertFalse(Option::isNone(new Some('lamp')));
        $this->assertFalse(Option::isNone(null));
    }

    public function test_a_text_without_characters_is_none_and_any_other_text_is_some(): void
    {
        $this->assertTrue(Option::fromText(null)->isEmpty());
        $this->assertTrue(Option::fromText('')->isEmpty());
        $this->assertSame(' ', Option::fromText(' ')->get());
        $this->assertTrue(Option::fromArraysText(['name' => ''], 'name')->isEmpty());
        $this->assertTrue(Option::fromArraysText([], 'name')->isEmpty());
        $this->assertSame('lamp', Option::fromArraysText(['name' => 'lamp'], 'name')->get());
    }

    public function test_two_options_are_the_same_when_both_hold_one_value_or_both_are_empty(): void
    {
        $this->assertTrue(Option::fromText('lamp')->isSameAs(new Some('lamp')));
        $this->assertTrue(Option::fromText(null)->isSameAs(new None()));
        $this->assertFalse(Option::fromText('lamp')->isSameAs(new None()));
        $this->assertFalse(Option::fromText(null)->isSameAs(new Some('lamp')));
        $this->assertFalse(Option::fromText('lamp')->isSameAs(new Some('desk')));
    }

    public function test_an_option_read_from_a_column_empties_that_column(): void
    {
        $collection = self::collection();

        $collection->note = 'Dusty';

        $collection->note->clear();

        $this->assertNull($collection->getAttributes()['note']);
        $this->assertTrue($collection->note->isEmpty());
    }

    public function test_a_model_empties_several_columns_in_one_call(): void
    {
        $collection = new class extends Model
        {
            use ClearsOptions;

            /**
             * Empties the shelf's note and tag.
             */
            public function forget(): void
            {
                $this->clearAll($this->note, $this->tag);
            }

            /**
             * @return array<string, string>
             */
            #[Override]
            protected function casts(): array
            {
                return [
                    'note' => ClearableOption::class,
                    'tag' => ClearableOption::class,
                ];
            }
        };

        $collection->note = 'Dusty';
        $collection->tag = 'Oak';

        $collection->forget();

        $this->assertTrue($collection->note->isEmpty());
        $this->assertTrue($collection->tag->isEmpty());
    }

    /**
     * A model with a column that casts to ClearableOption.
     */
    private static function collection(): Model
    {
        return new class extends Model
        {
            /**
             * @return array<string, string>
             */
            #[Override]
            protected function casts(): array
            {
                return [
                    'note' => ClearableOption::class,
                ];
            }
        };
    }
}
