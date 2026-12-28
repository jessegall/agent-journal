<?php

declare(strict_types=1);

namespace Tests\Install;

use Symfony\Component\Yaml\Yaml;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * How much work it is to know that the containers of the journal are well. Each look starts a program in its container,
 * for as long as the journal runs.
 */
#[TestSubject('compose.yaml')]
final class ServiceHealthTest extends EngineTestCase
{
    /**
     * The most looks a minute over all containers together: a number that only gets smaller.
     */
    private const int MOST_LOOKS = 45;

    public function test_the_containers_are_looked_at_twice_a_minute_and_no_look_starts_php(): void
    {
        $looks = 0;

        foreach ($this->services() as $name => $service) {
            $health = $service['healthcheck'] ?? [];

            if (! isset($health['test'])) {
                continue;
            }

            $this->assertNotContains('php', $health['test'], "The look at {$name} starts PHP.");

            $looks += 60 / (int) $health['interval'] * ($service['deploy']['replicas'] ?? $service['scale'] ?? 1);
        }

        $this->assertLessThanOrEqual(self::MOST_LOOKS, $looks);
    }

    public function test_a_container_that_starts_is_looked_at_as_quickly_as_before(): void
    {
        foreach ($this->services() as $name => $service) {
            $health = $service['healthcheck'] ?? [];

            if (($health['interval'] ?? null) === '30s') {
                $this->assertLessThanOrEqual(10, (int) $health['start_interval'], "{$name} is waited for too long.");
            }
        }
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function services(): array
    {
        $compose = Yaml::parseFile(base_path('compose.yaml'), Yaml::PARSE_CUSTOM_TAGS);

        return $compose['services'];
    }
}
