<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Projects;

use App\Deprecated\Projects\Enums\ProjectFolderDiagnostic;
use Tests\Deprecated\TestCase;

/**
 * A folder manager's code reaches the owner as a sentence that says what to do; a code the list does not know is
 * shown as the manager wrote it.
 */
final class ProjectFolderDiagnosticTest extends TestCase
{
    public function test_a_known_code_reads_as_its_sentence(): void
    {
        $this->assertSame(
            ProjectFolderDiagnostic::ExportNotWritable->sentence(),
            ProjectFolderDiagnostic::sentenceFor('export_not_writable'),
        );
    }

    public function test_an_unknown_code_is_shown_as_written(): void
    {
        $this->assertStringContainsString('brand_new_code', ProjectFolderDiagnostic::sentenceFor('brand_new_code'));
    }
}
