<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\EngineTestCase;

#[WalkerTest]
final class NoToolForExtensionsTest extends EngineTestCase
{
    public function test_no_tool_for_agents_names_a_command_of_the_extensions(): void
    {
        $folders = [base_path('app/Mcp'), ...File::glob(base_path('domain/*/src/Mcp'))];
        $named = [];
        $read = 0;

        foreach ($folders as $folder) {
            foreach (File::allFiles($folder) as $file) {
                $read++;

                if (str_contains($file->getContents(), 'App\\Engine\\Extensions\\Commands')) {
                    $named[] = $file->getPathname();
                }
            }
        }

        $this->assertGreaterThan(50, $read);
        $this->assertSame([], $named);
    }
}
