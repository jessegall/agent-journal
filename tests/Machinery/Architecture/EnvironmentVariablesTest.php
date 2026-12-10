<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\EnvironmentVariableValidator;
use Tests\Architecture\TestCase;

/**
 * Every variable the setup writes (.env.example) is read by something: the journal's config,
 * compose.yaml, the frontend or a script. A variable written and read by nothing, such as the address
 * a session container reaches the journal at once the host stopped reading it, fails here.
 */
final class EnvironmentVariablesTest extends TestCase
{
    // Variables Docker Compose reads itself, not through compose.yaml.
    private const array COMPOSE_DECLARED = ['COMPOSE_PROFILES', 'COMPOSE_PROJECT_NAME'];

    public function test_every_variable_the_setup_writes_is_read(): void
    {
        $unread = array_values(array_diff($this->namesOf('written'), $this->namesOf('read'), self::COMPOSE_DECLARED));

        $this->assertSame([], $unread, 'Written by the setup and read by nothing: '.implode(', ', $unread));
    }

    /**
     * @return list<string>
     */
    private function namesOf(string $kind): array
    {
        $facts = array_filter(
            ArchitectureTester::findingsOf(EnvironmentVariableValidator::class),
            fn (array $fact) => $fact['kind'] === $kind,
        );

        return array_values(array_unique(array_column($facts, 'name')));
    }
}
