<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('installer/helm/journal/templates/migrate.yaml')]
final class UpdateJobsTest extends EngineTestCase
{
    #[TestWith(['migrate'])]
    #[TestWith(['provision'])]
    public function test_a_finished_job_of_an_update_goes_and_a_failed_one_stays_a_week_for_its_log(string $job): void
    {
        $template = File::get(base_path("installer/helm/journal/templates/{$job}.yaml"));

        $this->assertStringContainsString(
            'helm.sh/hook-delete-policy: before-hook-creation,hook-succeeded',
            $template,
        );

        $this->assertStringContainsString('ttlSecondsAfterFinished: 604800', $template);
    }
}
