<?php

declare(strict_types=1);

namespace Tests\Engine\Help;

use App\Engine\Help\HelpLibrary;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

/**
 * Where a program runs is called a machine in every text a user reads: “Your machine”, never a computer.
 */
#[EngineTest(HelpLibrary::class)]
final class MachineWordTest extends EngineTestCase
{
    /**
     * The word no text uses, but for the name of a value that is filled in, such as :computer.
     */
    private const string REFUSED = '/(?<!:)\bcomputers?\b/i';

    public function test_every_text_on_a_screen_says_machine(): void
    {
        $files = $this->filesOf('lang/en/*.php');
        $refused = [];

        foreach ($files as $file) {
            foreach (preg_grep(self::REFUSED, require $file) as $key => $text) {
                $refused[] = Str::after($file, base_path().'/')." {$key}: {$text}";
            }
        }

        $this->assertNotSame([], $files);
        $this->assertSame([], $refused);
    }

    public function test_every_page_of_the_help_says_machine(): void
    {
        $files = $this->filesOf('resources/help/*.md', 'resources/help/*/*.md');
        $refused = array_filter($files, $this->saysComputer(...));

        $this->assertNotSame([], $files);
        $this->assertSame([], array_values($refused));
    }

    /**
     * Whether the file uses the refused word.
     *
     * @param  string  $file
     */
    private function saysComputer(string $file): bool
    {
        return Str::isMatch(self::REFUSED, File::get($file));
    }

    /**
     * The files of the journal and of each domain that fit one of the patterns.
     *
     * @param  string  $patterns
     * @return list<string>
     */
    private function filesOf(string ...$patterns): array
    {
        $files = [];

        foreach (['', 'domain/*/', 'domain/Core/*/'] as $folder) {
            foreach ($patterns as $pattern) {
                $files = [...$files, ...File::glob(base_path($folder.$pattern))];
            }
        }

        return $files;
    }
}
