<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Filesystem\Filesystem;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('installer/helm/journal/templates/_helpers.tpl')]
final class ClusterJobsTest extends EngineTestCase
{
    private const string TEMPLATES = 'installer/helm/journal/templates';

    public function test_a_job_before_an_update_asks_for_no_priority_as_helm_makes_the_class_after_it(): void
    {
        $files = new Filesystem();
        $jobs = [];

        foreach ($files->files(base_path(self::TEMPLATES)) as $template) {
            $text = $files->get($template->getPathname());

            if (! str_contains($text, 'helm.sh/hook: pre-')) {
                continue;
            }

            $jobs[] = $template->getFilename();

            $this->assertStringContainsString('include "journal.job"', $text, $template->getFilename());
            $this->assertStringNotContainsString('include "journal.pod"', $text, $template->getFilename());
        }

        $this->assertSame(['migrate.yaml', 'provision.yaml'], $jobs);

        $helpers = $files->get(base_path(self::TEMPLATES.'/_helpers.tpl'));
        $found = preg_match('/define "journal\.job"(.*?)define "journal\.pod"(.*?)define/s', $helpers, $parts);

        $this->assertSame(1, $found);
        $this->assertStringNotContainsString('priorityClass', $parts[1]);
        $this->assertStringContainsString('priorityClass', $parts[2]);
    }
}
