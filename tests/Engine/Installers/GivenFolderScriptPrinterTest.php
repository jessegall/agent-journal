<?php

declare(strict_types=1);

namespace Tests\Engine\Installers;

use App\Engine\Installers\Console\GivenFolderScriptPrinter;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GivenFolderScriptPrinter::class)]
final class GivenFolderScriptPrinterTest extends EngineTestCase
{
    public function test_nothing_is_printed_for_a_grant_with_no_folder_to_link(): void
    {
        $this->artisan('journal:folder-link-script', ['grant' => '01jgr4ntaaaaaaaaaaaaaaaaaa'])
            ->doesntExpectOutputToContain('CODE=')
            ->assertSuccessful();
    }
}
