<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Every terminal asks each minute whether there is a bundle to pack or to take.
 */
#[TestSubject('domain/Projects/resources/terminal/lib/bundle-work.sh')]
final class BundleWorkScriptTest extends EngineTestCase
{
    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/bundle-work-'.Str::random(8);

        File::ensureDirectoryExists("{$this->folder}/chat");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_a_round_without_a_bundle_only_asks_the_journal(): void
    {
        $this->assertSame(['ask'], $this->roundWith('{"pack":null,"receive":null}'));
        $this->assertDirectoryDoesNotExist("{$this->folder}/chat/bundles");
    }

    #[TestWith(['{"pack":{"id":"one"},"receive":null}', 'pack one'])]
    #[TestWith(['{"pack":null,"receive":{"id":"two"}}', 'receive two'])]
    public function test_a_bundle_is_asked_for_again_behind_the_lock_and_then_exchanged(
        string $answer,
        string $done,
    ): void {
        $this->assertSame(['ask', 'ask', $done], $this->roundWith($answer));
        $this->assertDirectoryDoesNotExist("{$this->folder}/chat/bundles/lock");
    }

    public function test_a_round_leaves_a_bundle_that_another_round_is_busy_with(): void
    {
        File::ensureDirectoryExists("{$this->folder}/chat/bundles/lock");

        $this->assertSame(['ask'], $this->roundWith('{"pack":{"id":"one"},"receive":null}'));
        $this->assertDirectoryExists("{$this->folder}/chat/bundles/lock");
    }

    /**
     * What one round does when the journal gives the answer, in its order.
     *
     * @param  string  $answer
     * @return list<string>
     */
    private function roundWith(string $answer): array
    {
        // The journal and the work itself are played; the round is the real one.
        $script = '. "$0"; '
            .'send_signed() { echo ask >> "$DONE"; file=; while [ "$#" -gt 0 ]; do '
            .'[ "$1" != --output ] || file=$2; shift; done; '
            .'if [ -n "$file" ]; then printf "%s" "$ANSWER" > "$file"; else printf "%s" "$ANSWER"; fi; }; '
            .'pack_for_machine() { echo "pack $(jq -r .id "$3/pack.json")" >> "$DONE"; }; '
            .'receive_from_machine() { echo "receive $(jq -r .id "$3/receive.json")" >> "$DONE"; }; '
            .'exchange_branch_bundles http://journal.invalid "$1/chat" "$1"';

        Process::env([
            'ANSWER' => $answer,
            'DONE' => "{$this->folder}/done",
            'JOURNAL_TOKEN' => 'token',
        ])->run([
            'sh',
            '-c',
            $script,
            base_path('domain/Projects/resources/terminal/lib/bundle-work.sh'),
            $this->folder,
        ])->throw();

        return File::lines("{$this->folder}/done")->filter()->values()->all();
    }
}
