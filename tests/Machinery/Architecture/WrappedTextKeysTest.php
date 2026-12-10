<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\WrappedTextKeyScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * An agent text with no values is rendered from its key, render('<key>'), never wrapped in AgentText::of('<key>').
 */
final class WrappedTextKeysTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_render_wraps_a_bare_key(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];

        $this->assertNoResults($this->faultsIn($folders));
    }

    public function test_a_wrapped_key_is_listed_and_a_plain_key_or_a_text_with_values_is_not(): void
    {
        $actual = array_map(
            fn (string $fault) => explode("\t", $fault)[0],
            $this->faultsIn([base_path('tests/Fixtures/WrappedTextKeys')]),
        );
        $this->assertSame(['tests/Fixtures/WrappedTextKeys/AttentionPrompt.php:19'], $actual);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(WrappedTextKeyScan::class, $folders) as $path => $results) {
            foreach ($results as $result) {
                $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
            }
        }

        return $faults;
    }
}
