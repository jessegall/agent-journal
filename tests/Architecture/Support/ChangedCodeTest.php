<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The changed lines used to select findings.
 */
#[TestSubject(ChangedCode::class)]
final class ChangedCodeTest extends EngineTestCase
{
    public function test_it_reads_changed_lines_from_the_named_file(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'changed-lines-test-');
        $before = getenv(ChangedCode::LINES);
        File::put($path, '{"app/Example.php":[[4,6]]}');
        putenv(ChangedCode::LINES.'='.$path);

        try {
            $changed = ChangedCode::ofRun(['app/Example.php']);

            $this->assertSame('app/Example.php:5', $changed->findingIn('app/Example.php:5'));
            $this->assertNull($changed->findingIn('app/Example.php:7'));
            $this->assertSame('app/Example.php', $changed->findingIn('app/Example.php'));
        } finally {
            $before === false ? putenv(ChangedCode::LINES) : putenv(ChangedCode::LINES.'='.$before);
            File::delete($path);
        }
    }
}
