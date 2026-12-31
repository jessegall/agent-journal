<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\Lines\RefusedLineMatcher;
use App\Engine\States\Data\RefusedCommandData;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RefusedLineMatcher::class)]
final class RefusedLineMatcherTest extends EngineTestCase
{
    #[TestWith(['git push'])]
    #[TestWith(['git push origin main'])]
    #[TestWith(['GIT push origin main'])]
    #[TestWith(['G=git; $G push origin main'])]
    #[TestWith(["sh -c 'git push origin main'"])]
    #[TestWith(['git push origin main; ls *(N)'])]
    #[TestWith(['git -C /work push origin HEAD:main'])]
    #[TestWith(['case x in x) git push origin main;; esac'])]
    #[TestWith(['git --no-pager push -f origin +refs/heads/main'])]
    public function test_a_line_that_pushes_to_main_or_cannot_be_read_is_refused(string $line): void
    {
        $this->assertNotSame([], $this->refusalsOf($line));
    }

    #[TestWith(['cd src && ls'])]
    #[TestWith(['git log --grep push'])]
    #[TestWith(['case $1 in a) ls;; esac'])]
    #[TestWith(['git push origin my-branch'])]
    #[TestWith(['git add . && git commit -m "a: b"'])]
    #[TestWith(['for f in src/*.ts; do cat "$f"; done'])]
    public function test_an_ordinary_line_passes(string $line): void
    {
        $this->assertSame([], $this->refusalsOf($line));
    }

    public function test_a_rule_lets_through_a_command_with_one_of_its_options(): void
    {
        $table = $this->app->make(Filesystem::class)->json(base_path('tests/Fixtures/ToolCards/unless-options.json'));
        $rules = array_map(RefusedCommandData::from(...), $table['rules']);
        $matcher = $this->app->make(RefusedLineMatcher::class);
        $expected = array_column($table['commands'], 'refused', 'command');
        $refused = [];

        foreach (array_keys($expected) as $command) {
            $refused[$command] = $matcher->refusalsOf($command, $rules) !== [];
        }

        $this->assertSame($expected, $refused);
    }

    /**
     * The refusals of the line for an agent that may not push to main.
     *
     * @param  string  $line
     * @return list<RefusedCommandData>
     */
    private function refusalsOf(string $line): array
    {
        $rule = new RefusedCommandData('git', ['push', '*', 'main'], 'Not to main.');

        return $this->app->make(RefusedLineMatcher::class)->refusalsOf($line, [$rule]);
    }
}
