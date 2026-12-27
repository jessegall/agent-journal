<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Mcp\Dto\SearchToolHit;
use Domain\Chat\Data\ChatSearchHitData;
use Domain\Chat\Support\SearchHitReader;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SearchHitReader::class)]
final class SearchHitReaderOfDomainsTest extends EngineTestCase
{
    use SeedsInbox;

    private const string AT = '2026-12-26T19:29:00+00:00';

    public function test_a_long_line_keeps_what_stands_around_the_words_and_names_records_by_their_number(): void
    {
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix it', brief: '')));
        $line = Str::repeat('before ', 60)."task:{$task->id} is in focus ".Str::repeat('after ', 60);

        $shown = $this->hitOf([
            'record' => 'task:1',
            'title' => 'Fix the page',
            'matches' => [self::place($line)],
        ])->line->get();

        $this->assertStringContainsString("{$task->number} is in focus after", $shown);
        $this->assertStringNotContainsString($task->id, $shown);
        $this->assertLessThan(170, mb_strlen($shown));
    }

    /**
     * What the mark shows of the one result.
     *
     * @param  array<string, mixed>  $result
     * @return ChatSearchHitData
     */
    private function hitOf(array $result): ChatSearchHitData
    {
        return $this->domain(SearchHitReader::class)->hitsOf('in focus', [SearchToolHit::from($result)])[0];
    }

    /**
     * A place as the search tool gives it, in the message when one is named.
     *
     * @param  string  $line
     * @param  string|null  $message
     * @return array<string, string>
     */
    private static function place(string $line, string|null $message = null): array
    {
        if ($message === null) {
            return ['line' => $line];
        }

        return [
            'line' => $line,
            'message' => $message,
            'from' => 'Ada',
            'at' => self::AT,
        ];
    }
}
