<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Illuminate\Validation\ValidationException;

#[CommandTest(CreateUserInstructionCommand::class)]
final class CreateUserInstructionTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_a_piece_stands_in_the_user_section_after_the_shipped_ones(): void
    {
        $instruction = $this->instruction();

        $text = $this->composedText();

        $this->assertStringContainsString(self::heading("user/{$instruction->id}"), $text);
        $this->assertGreaterThan(strpos($text, self::heading('journal')), strpos($text, self::BODY));
    }

    public function test_two_pieces_of_one_name_stay_two(): void
    {
        $this->instruction();
        $this->instruction('Write in English.');

        $this->assertSame(2, substr_count($this->composedText(), '# '.self::NAME));
    }

    public function test_a_text_over_100_kb_is_refused(): void
    {
        $this->expectException(ValidationException::class);

        $this->instruction(str_repeat('a', 102401));
    }

    public function test_an_unknown_placeholder_is_refused(): void
    {
        $this->expectException(ValidationException::class);

        $this->instruction('You are {{ agent.mood }}.');
    }

    /**
     * The line that names a piece in the composed text.
     */
    private static function heading(string $key): string
    {
        return implode(' ', ['===', $key, '===']);
    }
}
