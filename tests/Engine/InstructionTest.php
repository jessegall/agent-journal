<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Instructions\Dtos\Instruction;
use App\Engine\Instructions\Enums\InstructionSection;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use PhpOption\None;

#[EngineTest(Instruction::class)]
final class InstructionTest extends EngineTestCase
{
    public function test_a_piece_is_called_by_the_title_of_its_text_and_by_its_key_without_one(): void
    {
        $titled = Instruction::ofUser('user/01jc', "# Tone\n\nWrite plainly.", None::create());
        $untitled = $titled->withText('Write plainly.');

        $this->assertSame('Tone', $titled->label());
        $this->assertSame('user/01jc', $untitled->label());
    }

    public function test_a_file_of_the_project_is_called_by_its_path(): void
    {
        $file = Instruction::from([
            'key' => 'AGENTS.md',
            'section' => InstructionSection::Project,
            'text' => '# Rules',
            'authorId' => None::create(),
        ]);

        $this->assertSame('AGENTS.md', $file->label());
    }
}
