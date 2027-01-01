<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The check of a screen the journal sent, for the shapes its values can come in.
 */
#[TestSubject('resources/terminal/screen-check.jq')]
final class ScreenCheckProgramTest extends EngineTestCase
{
    public function test_a_screen_with_no_values_keeps_them_as_an_object_a_script_can_read(): void
    {
        $run = $this->checked('{"sections":[],"values":[]}');

        $this->assertTrue($run->successful(), $run->errorOutput());
        $this->assertSame('{"sections":[],"values":{}}', trim($run->output()));
    }

    #[TestWith(['["claude"]'])]
    #[TestWith(['"claude"'])]
    public function test_values_without_names_are_refused_in_our_words(string $values): void
    {
        $run = $this->checked('{"sections":[],"values":'.$values.'}');

        $this->assertFalse($run->successful());
        $this->assertStringContainsString('the screen has values without names', $run->errorOutput());
    }

    /**
     * What the check makes of the screen.
     */
    private function checked(string $screen): ProcessResult
    {
        return Process::input($screen)->run([
            'jq', '-c', '--argjson', 'sections', '[]', '-f', base_path('resources/terminal/screen-check.jq'),
        ]);
    }
}
