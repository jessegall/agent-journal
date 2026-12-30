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

    public function test_no_code_of_an_extension_gets_the_sign_in_that_changes_tables_or_stays_in_the_live_connection(): void
    {
        $files = new Filesystem();

        $this->assertMatchesRegularExpression(
            '/if eq \.Values\.stage "beside" }}(?:\s+#.*)*\s+- \{name: JOURNAL_EXTENSIONS_OFF, value: all\}/',
            $files->get(base_path(self::TEMPLATES.'/migrate.yaml')),
        );

        $this->assertMatchesRegularExpression(
            '/reverb:start.*JOURNAL_EXTENSIONS_OFF, value: all.*containerPort: 54705/s',
            $files->get(base_path(self::TEMPLATES.'/front.yaml')),
        );
    }

    public function test_the_files_of_a_job_before_an_update_go_to_the_cluster_before_the_job(): void
    {
        foreach (new Filesystem()->files(base_path(self::TEMPLATES)) as $template) {
            $text = $template->getContents();

            if (! str_contains($text, 'helm.sh/hook: pre-')) {
                continue;
            }

            preg_match_all('/configMap: \{name: ([a-z-]+)/', $text, $mounted);

            foreach ($mounted[1] as $name) {
                $this->assertMatchesRegularExpression(
                    "/kind: ConfigMap\nmetadata:\n  name: {$name}\n  annotations:\n    helm\.sh\/hook: pre-install,pre-upgrade/",
                    $text,
                    "{$template->getFilename()} runs the files of the version before it.",
                );
            }
        }
    }
}
