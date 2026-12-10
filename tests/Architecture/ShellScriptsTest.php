<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ShellScript;
use Tests\Architecture\Validators\ShellScriptValidator;

/**
 * Every tracked shell script follows the shell standard: a header of at most three lines, a main of named steps
 * called on the last line, no comment longer than three lines, every variable a step sets local, and shell only.
 */
final class ShellScriptsTest extends TestCase
{
    public function test_every_tracked_shell_script_follows_the_standard(): void
    {
        $this->assertSame([], ArchitectureTester::findingsOf(ShellScriptValidator::class));
    }

    public function test_failing_git_pipelines_and_json_substitution_are_reported(): void
    {
        $source = <<<'SHELL'
#!/bin/sh
main() {
    git -C "$repo" diff --name-only |
        grep -Eq 'migrations'
    fill_template templates/status.json "step=$step"
    sed "s/value/$step/" templates/status.json > status.json
    printf '{"step":"%s"}\n' "$step"
    echo "{\"step\":\"$step\"}"
    echo '{"step":"{{step}}"}'
    printf '%s\n' 'git diff | grep -q migrations'
    printf '%s\n' '{"step":"$step"}' > "$output"
    git diff > changes.txt || return
    grep -q migrations changes.txt
    php encode-status.php "$step"
}
main "$@"
SHELL;

        $script = ShellScript::inCode('fixture.sh', $source);
        $this->assertNotNull($script);
        $faults = $script->faults();
        $reported = array_map(fn (string $fault): int => (int) substr($fault, strlen('line ')), $faults);

        $this->assertSame([3, 5, 6, 7, 8, 9], $reported);
    }
}
