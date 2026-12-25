<?php

declare(strict_types=1);

namespace Tests\Engine\Help;

use App\Engine\Help\HelpGuide;
use App\Engine\Help\HelpGuideReader;
use App\Engine\Help\HelpPage;
use App\Engine\Help\HelpReader;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(HelpGuideReader::class)]
final class HelpGuideReaderTest extends EngineTestCase
{
    public function test_every_file_of_the_guide_is_a_page_in_a_chapter_the_readme_names(): void
    {
        $guide = $this->app->make(HelpGuideReader::class)->guide();
        $names = array_map(static fn (HelpPage $page): string => $page->name, $guide->pages());

        $files = array_map(
            static fn (string $path): string => basename($path, HelpReader::EXTENSION),
            File::glob(base_path(HelpGuideReader::FOLDER.'/*'.HelpReader::EXTENSION)),
        );

        $this->assertSame(HelpGuide::OPENING, $names[0]);
        $this->assertEqualsCanonicalizing(
            array_values(array_diff($files, ['README'])),
            array_slice($names, 1),
        );
        $this->assertStringContainsString("\n## {$guide->chapters[0]->title}\n", $guide->opening->text);
        $this->assertSame('how-it-fits', $guide->chapters[0]->pages[0]->name);
    }

    public function test_the_files_of_the_guide_are_in_the_image_of_the_journal(): void
    {
        $this->assertContains('!'.HelpGuideReader::FOLDER, file(base_path('.dockerignore'), FILE_IGNORE_NEW_LINES));
    }
}
