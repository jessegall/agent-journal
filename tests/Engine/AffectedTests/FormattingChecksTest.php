<?php

declare(strict_types=1);

namespace Tests\Engine\AffectedTests;

use Tests\Support\AffectedTests\FormattingChecks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FormattingChecks::class)]
final class FormattingChecksTest extends EngineTestCase
{
    public function test_it_formats_only_the_changed_files_in_scope_for_each_formatter(): void
    {
        $php = 'app/CoreClassRegistry.php';
        $screen = 'resources/js/components/dialog/FormDialog.test.ts';
        $workflow = '.github/workflows/tests.yml';
        $rust = 'rust/machine/src/main.rs';
        $files = [
            $php, $screen, $workflow, $rust, 'README.md', 'app/Deleted.php',
            'tests/Fixtures/StandaloneAttributes/Card.php',
            'app/Engine/RequestLog/migrations/2027_01_01_000000_add_actor_to_request_log_entries.php',
        ];

        $commands = FormattingChecks::commandsFor($files, base_path());

        $this->assertSame([$php], array_slice($commands['PHP formatting'], 5));
        $this->assertSame([$screen, $workflow], array_slice($commands['frontend and YAML formatting'], 4));
        $this->assertSame([$rust], array_slice($commands['Rust formatting'], 4));
    }
}
