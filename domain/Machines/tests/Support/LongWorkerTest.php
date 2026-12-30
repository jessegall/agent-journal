<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Support;

use Symfony\Component\Yaml\Yaml;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The worker of the queue long runs the jobs that get and send the program for machines.
 */
#[TestSubject('compose.yaml')]
final class LongWorkerTest extends EngineTestCase
{
    public function test_the_long_worker_reaches_the_connections_with_the_keys_and_the_program(): void
    {
        $compose = Yaml::parseFile(base_path('compose.yaml'), Yaml::PARSE_CUSTOM_TAGS);
        $long = $compose['services']['long'];

        $this->assertContains('connections-keys:/run/connections:ro', $long['volumes']);
        $this->assertContains('machine-data:/srv/journal/machine-data:ro', $long['volumes']);
        $this->assertArrayHasKey('connections', $long['networks']);
    }

    public function test_the_chart_of_a_cluster_gives_the_long_worker_the_same(): void
    {
        $helpers = file_get_contents(base_path('installer/helm/journal/templates/_helpers.tpl'));
        $worker = substr($helpers, strpos($helpers, '{{/* One queue worker of the runtime pod. */}}'));
        $worker = substr($worker, 0, strpos($worker, '{{/* The app that answers'));

        $this->assertMatchesRegularExpression('/has \.name \(list [^)]*"long"[^)]*\) \}\}\s+- \{name: connections-keys/', $worker);
        $this->assertMatchesRegularExpression('/has \.name \(list [^)]*"long"[^)]*\) \}\}\s+- \{name: work-data, subPath: machine-data/', $worker);
        $this->assertStringContainsString('"journal-connections" "from" "journal" "to" "connections"', $helpers);
    }
}
