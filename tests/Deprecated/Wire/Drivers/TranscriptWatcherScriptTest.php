<?php

declare(strict_types=1);

namespace Tests\Deprecated\Wire\Drivers;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Deprecated\Support\Entries\Attributes\OverTheWire;
use Tests\Deprecated\Support\Installation\MockDocker;
use Tests\Deprecated\TestCase;

/**
 * The launcher's transcript watcher, played on a sanitized Claude Code transcript: each piece of text the agent wrote
 * is posted once, only what the transcript grew by is read and at most its last 256 KB, and a line still being
 * written waits for the next look.
 */
#[OverTheWire]
final class TranscriptWatcherScriptTest extends TestCase
{
    private const string WATCHER = 'resources/terminal/watch-transcript.sh';

    private const string CODEX_TRANSCRIPT = 'tests/Deprecated/Fixtures/Drivers/codex-transcript.jsonl';

    private const string TRANSCRIPT = 'tests/Deprecated/Fixtures/Drivers/claude-code-transcript.jsonl';

    /**
     * A process id no process has, so the watcher makes its one look and ends.
     */
    private const string ENDED_OWNER = '999999';

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/journal-watcher-'.bin2hex(random_bytes(6));
        File::makeDirectory("{$this->folder}/config/projects/-work", recursive: true);
        File::put("{$this->folder}/origin", "http://journal:54700\n");
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->folder));
    }

    public function test_each_text_the_agent_wrote_is_posted_once(): void
    {
        File::put($this->transcript(), File::get(base_path(self::TRANSCRIPT)));

        $this->watch()->mustRun();

        $this->assertSame($this->textsOfFixture(), $this->postedTexts());
    }

    public function test_a_line_still_being_written_is_left_for_the_next_look(): void
    {
        $lines = File::lines(base_path(self::TRANSCRIPT))->filter()->values()->all();
        File::put($this->transcript(), implode("\n", $lines));

        $this->watch()->mustRun();

        $complete = implode("\n", array_slice($lines, 0, -1))."\n";
        $this->assertSame($this->textsIn($complete), $this->postedTexts());
    }

    public function test_growth_past_the_limit_is_read_from_its_last_256_kilobytes(): void
    {
        $filler = str_repeat(json_encode(['type' => 'attachment', 'fill' => str_repeat('x', 1000)])."\n", 400);
        File::put($this->transcript(), $filler.File::get(base_path(self::TRANSCRIPT)));

        $this->watch()->mustRun();

        $this->assertSame($this->textsOfFixture(), $this->postedTexts());
    }

    public function test_codex_posts_recorded_commentary_from_the_last_hundred_lines_only(): void
    {
        $fixture = File::lines(base_path(self::CODEX_TRANSCRIPT))->filter()->values()->all();
        $transcript = "{$this->folder}/config/sessions/2026/12/01";
        File::ensureDirectoryExists($transcript);
        $sample = implode("\n", $fixture)."\n";
        $previousCommentary = str_replace('Checking the output.', 'An earlier comment.', $sample);
        $unrelatedRecords = str_repeat($fixture[0]."\n", 105);
        File::put("{$transcript}/rollout-recorded.jsonl", $previousCommentary.$unrelatedRecords.$sample);

        $this->watch('codex')->mustRun();

        $commentary = array_map(fn (string $line) => json_decode($line, true, flags: JSON_THROW_ON_ERROR), $fixture);
        $entry = array_find($commentary, fn (array $entry) => ($entry['payload']['phase'] ?? '') === 'commentary');
        $this->assertSame([$entry['payload']['content'][0]['text']], $this->postedTexts());
    }

    private function watch(string $program = 'claude'): Process
    {
        $environment = [
            ...new MockDocker($this->folder)->environment(),
            'JOURNAL_ORIGIN_FILE' => "{$this->folder}/origin",
            'JOURNAL_TOKEN' => 'watcher-token',
        ];
        $command = ['/bin/sh', base_path(self::WATCHER), "{$this->folder}/config", self::ENDED_OWNER, $program];

        return new Process($command, $this->folder, $environment, null, 10);
    }

    private function transcript(): string
    {
        return "{$this->folder}/config/projects/-work/session.jsonl";
    }

    /**
     * @return list<string>
     */
    private function postedTexts(): array
    {
        $posts = "{$this->folder}/narrations";
        $lines = File::exists($posts) ? File::lines($posts)->filter()->values()->all() : [];

        return array_map(fn (string $line) => (string) json_decode($line, true)['text'], $lines);
    }

    /**
     * @return list<string>
     */
    private function textsOfFixture(): array
    {
        return $this->textsIn(File::get(base_path(self::TRANSCRIPT)));
    }

    /**
     * The texts the agent wrote in these transcript lines, read the way the watcher's selection reads them.
     *
     * @return list<string>
     */
    private function textsIn(string $transcript): array
    {
        $texts = [];

        foreach (array_filter(explode("\n", $transcript)) as $line) {
            $record = json_decode($line, true);

            if (($record['type'] ?? null) !== 'assistant') {
                continue;
            }

            foreach ($record['message']['content'] ?? [] as $piece) {
                if (($piece['type'] ?? null) === 'text') {
                    $texts[] = (string) $piece['text'];
                }
            }
        }

        return $texts;
    }
}
