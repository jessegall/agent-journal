<?php

declare(strict_types=1);

namespace Tests\Engine\Options;

use App\Engine\Domains\Concerns\ClearsOptions;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Database\Eloquent\Model;
use Override;
use PhpOption;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(Option::class)]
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

    public function test_in_json_an_option_is_its_value_and_none_is_null(): void
    {
        $values = ['title' => new Some('Notes'), 'abstract' => new None(), 'inner' => new Some(new Some(2))];

        $this->assertSame('{"title":"Notes","abstract":null,"inner":2}', json_encode($values));
    }

    public function test_what_an_option_gives_back_stays_the_engine_s(): void
    {
        $lamp = Option::fromValue('lamp');

        $this->assertInstanceOf(Some::class, $lamp->map(strtoupper(...)));
        $this->assertInstanceOf(None::class, $lamp->filter(is_int(...)));
        $this->assertInstanceOf(
            Some::class,
            $lamp->flatMap(static fn (string $name): PhpOption\Option => new PhpOption\Some($name)),
        );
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

    #[TestWith([''])]
    #[TestWith([[]])]
    #[TestWith([null])]
    public function test_null_a_text_without_characters_and_an_empty_list_are_none(mixed $value): void
    {
        $this->assertTrue(Option::fromValue($value)->isEmpty());
        $this->assertTrue(Option::fromArraysValue(['name' => $value], 'name')->isEmpty());
    }

    #[TestWith([0])]
    #[TestWith(['0'])]
    #[TestWith([' '])]
    #[TestWith([false])]
    #[TestWith([[null]])]
    public function test_every_other_value_is_some(mixed $value): void
    {
        $this->assertSame($value, Option::fromValue($value)->get());
        $this->assertSame($value, Option::fromArraysValue(['name' => $value], 'name')->get());
    }

    public function test_a_value_is_none_when_it_is_the_none_value_given(): void
    {
        $this->assertTrue(Option::fromValue('.', '.')->isEmpty());
        $this->assertTrue(Option::fromArraysValue([], 'name')->isEmpty());
    }

    public function test_a_value_under_a_condition_is_some_only_while_the_condition_holds(): void
    {
        $this->assertSame('lamp', Option::when(true, 'lamp')->get());
        $this->assertTrue(Option::when(false, 'lamp')->isEmpty());
        $this->assertSame('lamp', Option::when(true, static fn (): string => 'lamp')->get());
        $this->assertTrue(Option::when(false, fn () => $this->fail())->isEmpty());
    }

    public function test_two_options_are_the_same_when_both_hold_one_value_or_both_are_empty(): void
    {
        $this->assertTrue(Option::fromValue('lamp')->isSameAs(new Some('lamp')));
        $this->assertTrue(Option::fromValue(null)->isSameAs(new None()));
        $this->assertFalse(Option::fromValue('lamp')->isSameAs(new None()));
        $this->assertFalse(Option::fromValue(null)->isSameAs(new Some('lamp')));
        $this->assertFalse(Option::fromValue('lamp')->isSameAs(new Some('desk')));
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
                return ['note' => ClearableOption::class];
            }
        };
    }
}
