<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Overview\ImageCommandsSection;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ImageCommandsSection::class)]
final class ImageCommandsSectionTest extends EngineTestCase
{
    #[TestWith([['rg', 'python3'], 'python3, rg'])]
    #[TestWith([[], ''])]
    public function test_an_agent_reads_the_commands_of_its_image_while_it_works_there(
        array $commands,
        string $names,
    ): void {
        $agent = $this->actor();
        $section = $this->app->make(ImageCommandsSection::class);

        $this->assertSame([], $section->linesFor($agent));

        $image = DriverImageData::from([
            'providerDigest' => 'provider-1',
            'machine' => 'machine-1',
            'platform' => 'linux/arm64',
            'imageDigest' => 'sha256:d9e8',
            'commands' => $commands,
        ]);

        $runId = $this->dispatch(new CreateDriverRunCommand(
            $agent->actorId(),
            'chat',
            hash('sha256', 'token'),
            StreamJsonDriver::class,
            driverImage: new Some($image),
        ))->id;

        $line = __('core.overview.image_commands_names', ['names' => $names]);

        $this->assertSame($names === '' ? [] : [$line], $section->linesFor($agent));

        $this->dispatch(new EndDriverRunCommand($runId));

        $this->assertSame([], $section->linesFor($agent));
    }
}
