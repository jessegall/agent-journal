<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Contracts\InstructionPlaceholder;
use App\Engine\Instructions\Exceptions\InstructionRefused;
use App\Engine\Instructions\PlaceholderFiller;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Override;

#[EngineTest(PlaceholderFiller::class)]
final class PlaceholderFillerTest extends EngineTestCase
{
    /**
     * The named.
     */
    private const string NAMED = 'You are {{ agent.name }}.';

    /**
     * The project.
     */
    private const string PROJECT = 'You work in {{ project.name }}.';

    /**
     * The code.
     */
    private const string CODE = 'Write `{{ agent.name }}` in a page.';

    public function test_a_placeholder_is_filled_and_a_line_without_its_value_goes(): void
    {
        $text = implode("\n", [self::NAMED, self::PROJECT]);

        $this->assertSame(str_replace('{{ agent.name }}', 'Ada', self::NAMED), $this->fill($text));
    }

    public function test_code_is_left_as_it_is(): void
    {
        $codeBlock = implode("\n", ['```', '{{ anything.here }}', '```']);

        $this->assertSame($codeBlock, $this->fill($codeBlock));
        $this->assertSame(self::CODE, $this->fill(self::CODE));
    }

    public function test_a_placeholder_nobody_fills_is_refused(): void
    {
        $this->expectException(InstructionRefused::class);

        $this->fill('{{ agent.mood }}');
    }

    /**
     * The text filled for a new actor named Ada, without a project.
     */
    private function fill(string $text): string
    {
        return $this->app->make(PlaceholderFiller::class)->fill($text, $this->actor(), [
            'agent.name' => self::placeholder('agent.name', new Some('Ada')),
            'project.name' => self::placeholder('project.name'),
        ]);
    }

    /**
     * A placeholder of that key that gives the value.
     *
     * @param  string  $key
     * @param  Option<string>  $value
     * @return InstructionPlaceholder
     */
    private static function placeholder(string $key, Option $value = new None()): InstructionPlaceholder
    {
        return new readonly class($key, $value) implements InstructionPlaceholder
        {
            /**
             * @param  string  $name
             * @param  Option<string>  $value
             */
            public function __construct(private string $name, private Option $value) {}

            #[Override]
            public function key(): string
            {
                return $this->name;
            }

            #[Override]
            public function description(): string
            {
                return $this->name;
            }

            #[Override]
            public function valueFor(Actor $actor): Option
            {
                return $this->value;
            }
        };
    }
}
