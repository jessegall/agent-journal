<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\States\ContextLine;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * What the journal adds to an agent's context stays short: every line costs the agent room, with each tool it uses.
 */
#[TestSubject(ContextLine::class)]
final class ContextLineTest extends EngineTestCase
{
    /**
     * The most characters a line may have before its values are filled in.
     */
    private const int LENGTH_LIMIT = 240;

    /**
     * The one text that is no line for an agent at work: the whole request to the model that names a chat.
     */
    private const string REQUEST_FOR_A_NAME = 'domain/Chat/lang/en/prompts.php name';

    public function test_every_line_the_journal_gives_an_agent_is_short(): void
    {
        $files = array_merge(...array_map(
            static fn (string $folder): array => File::glob(base_path("{$folder}lang/en/prompts.php")),
            ['', 'domain/*/', 'domain/Core/*/'],
        ));

        $long = [];

        foreach ($files as $file) {
            foreach (require $file as $key => $text) {
                // Of a text with a form for each count, an agent gets one.
                $forms = preg_split('/\|(?=[{\[])/', $text);

                if (max(array_map(mb_strlen(...), $forms)) > self::LENGTH_LIMIT) {
                    $long[] = Str::after($file, base_path().'/')." {$key}";
                }
            }
        }

        $this->assertNotSame([], $files);
        $this->assertSame([self::REQUEST_FOR_A_NAME], $long);
    }
}
