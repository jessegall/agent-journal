<?php

declare(strict_types=1);

namespace Tests\Engine\Triggers;

use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Triggers\ReadingJournalTools;
use Illuminate\Filesystem\Filesystem;
use ReflectionClass;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadingJournalTools::class)]
final class ReadingJournalToolsTest extends EngineTestCase
{
    public function test_the_list_holds_the_journals_own_tools_that_only_read(): void
    {
        $tools = $this->app->make(ToolIndex::class);

        $reading = array_filter(
            $tools->names(),
            fn (string $tool): bool => preg_match('/_(read|index|overview)\z/', $tool) === 1
                && $this->isOwn($tools->classNamed($tool)->get()),
        );

        $this->assertSame(array_values($reading), ReadingJournalTools::NAMES);
    }

    public function test_the_hook_program_reads_the_same_list(): void
    {
        $json = $this->app->make(Filesystem::class)->get(resource_path('hooks/reading-tools.json'));

        $this->assertSame(ReadingJournalTools::NAMES, json_decode($json, true, flags: JSON_THROW_ON_ERROR));
    }

    /**
     * Whether the tool is one the journal itself has, not an extension.
     *
     * @param  class-string  $tool
     * @return bool
     */
    private function isOwn(string $tool): bool
    {
        $file = (string) new ReflectionClass($tool)->getFileName();

        return str_starts_with($file, base_path('app/')) || str_starts_with($file, base_path('domain/'));
    }
}
