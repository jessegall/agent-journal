<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Illuminate\Support\Str;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\AgentTextKeyValidator;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Every text the journal puts in an agent's context is registered beforehand: each key the code asks for is in a
 * language file, each registered key is asked for somewhere, and a key is always written out, never built.
 */
#[TimeLimit(seconds: 20, reason: 'It reads every PHP file of app and the domains.')]
final class AgentTextKeyTest extends TestCase
{
    public function test_every_key_requested_for_is_registered(): void
    {
        $this->assertNoResults(array_values(array_diff($this->usedKeys(), $this->registeredKeys())));
    }

    public function test_every_registered_key_is_requested_for(): void
    {
        $this->assertNoResults(array_values(array_diff($this->registeredKeys(), $this->usedKeys())));
    }

    public function test_a_key_is_written_out_where_it_is_requested_for(): void
    {
        $built = [];

        foreach ($this->uses() as $path => $facts) {
            foreach ($facts as $fact) {
                [$kind, $detail] = explode("\t", $fact, 2);

                if ($kind === AgentTextKeyValidator::BUILT) {
                    $built[] = "{$path}:{$detail}";
                }
            }
        }

        $this->assertNoResults($built);
    }

    /**
     * @return list<string>
     */
    private function registeredKeys(): array
    {
        $keys = $this->flattened('core', require base_path('lang/en/agent.php'));

        foreach (DomainFileReader::pathsMatching(base_path('domain/*/lang/en/agent.php')) as $file) {
            $owner = Str::snake(basename(dirname($file, 3)));
            array_push($keys, ...$this->flattened($owner, require $file));
        }

        sort($keys);

        return $keys;
    }

    /**
     * @param  array<string, mixed>  $texts
     * @return list<string>
     */
    private function flattened(string $prefix, array $texts): array
    {
        $keys = [];

        foreach ($texts as $name => $text) {
            if (is_array($text)) {
                $flattened = $this->flattened("{$prefix}.{$name}", $text);
                array_push($keys, ...$flattened);

                continue;
            }

            $keys[] = "{$prefix}.{$name}";
        }

        return $keys;
    }

    /**
     * @return list<string>
     */
    private function usedKeys(): array
    {
        $keys = [];

        foreach ($this->uses() as $facts) {
            foreach ($facts as $fact) {
                [$kind, $detail] = explode("\t", $fact, 2);

                if ($kind === AgentTextKeyValidator::KEY) {
                    $keys[] = $detail;
                }
            }
        }

        $keys = array_values(array_unique($keys));
        sort($keys);

        return $keys;
    }

    /**
     * What each source file asks for, by its path from the project, leaving out tests and language files.
     *
     * @return array<string, list<string>>
     */
    private function uses(): array
    {
        $found = ArchitectureTester::findingsByFile(
            AgentTextKeyValidator::class,
            [app_path(), ...DomainFileReader::domainCode()],
        );
        $uses = [];

        foreach ($found as $file => $facts) {
            $path = substr($file, strlen(base_path()) + 1);

            if (! str_contains($path, '/tests/') && ! str_contains($path, '/lang/')) {
                $uses[$path] = $facts;
            }
        }

        return $uses;
    }
}
