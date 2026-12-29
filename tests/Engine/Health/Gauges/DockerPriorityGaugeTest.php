<?php

declare(strict_types=1);

namespace Tests\Engine\Health\Gauges;

use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Gauges\DockerPriorityGauge;
use App\Engine\Options\Option;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DockerPriorityGauge::class)]
final class DockerPriorityGaugeTest extends EngineTestCase
{
    #[TestWith([0, false])]
    #[TestWith([2, false])]
    #[TestWith([3, true])]
    public function test_docker_behind_other_programs_is_over_the_limit_once_it_lasts(int $rounds, bool $isOver): void
    {
        $reading = $this->readingWith((string) $rounds);

        $this->assertSame($isOver, $reading->get()->isOverLimit());
        $this->assertCount($rounds > 0 ? 1 : 0, $reading->get()->causes);
    }

    public function test_a_machine_that_does_not_look_at_it_has_no_reading(): void
    {
        config(['journal.updates.folder' => $this->folder()]);

        $this->assertTrue($this->app->make(DockerPriorityGauge::class)->read()->isEmpty());
    }

    /**
     * @param  string  $rounds
     * @return Option<HealthReading>
     */
    private function readingWith(string $rounds): Option
    {
        $folder = $this->folder();

        File::put("{$folder}/reports/docker-low-rounds", "{$rounds}\n");

        config(['journal.updates.folder' => $folder]);

        return $this->app->make(DockerPriorityGauge::class)->read();
    }

    private function folder(): string
    {
        $folder = sys_get_temp_dir().'/docker-priority-'.uniqid();

        File::ensureDirectoryExists("{$folder}/reports");

        return $folder;
    }
}
