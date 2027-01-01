<?php

declare(strict_types=1);

namespace Tests\Engine\Replay;

use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Yaml\Yaml;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * A played recording runs its workers as the journal does, so each queue the journal reads is read in a play too.
 */
#[TestSubject('tests/Hooks/compose.yaml')]
final class PlayedServicesTest extends EngineTestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function workers(): array
    {
        return [
            'messages' => ['tests/Hooks/compose.yaml', 'queue'],
            'images' => ['tests/Hooks/compose.yaml', 'images'],
            'long jobs' => ['tests/Hooks/compose.yaml', 'long'],
            'sign-ins' => ['tests/Hooks/compose.yaml', 'signins'],
            'copies' => ['tests/Hooks/compose.agents.yaml', 'copies'],
        ];
    }

    #[DataProvider('workers')]
    public function test_a_worker_of_a_play_runs_the_command_of_the_journal(string $file, string $service): void
    {
        $played = $this->commandOf($file, $service);

        $this->assertSame($this->commandOf('compose.yaml', $service), $played);
    }

    /**
     * @return list<string>
     */
    private function commandOf(string $file, string $service): array
    {
        $compose = Yaml::parse(File::get(base_path($file)), Yaml::PARSE_CUSTOM_TAGS);

        return $compose['services'][$service]['command'];
    }
}
