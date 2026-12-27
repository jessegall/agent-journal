<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Domain\Terminals\Tests\Concerns\SweepsCopies;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The list of what the round of a machine would remove, made by the functions of that round.
 */
#[TestSubject('tools/preview-rounds/preview.sh')]
final class PreviewRoundsScriptTest extends EngineTestCase
{
    use SweepsCopies;

    public function test_it_lists_what_the_round_takes_and_leaves_every_file_as_it_is(): void
    {
        $done = '01man2y684293d1728s25ysnqt';
        $deleted = '01man2y684293d1728s25ysnqv';
        $kept = '01man2y684293d1728s25ysnqw';

        $session = random_bytes(9 * 1024 ** 2);

        foreach ([$done => 3, $deleted => 1, $kept => 9] as $run => $megabytes) {
            File::ensureDirectoryExists("{$this->chats}/{$run}/projects");
            File::put("{$this->chats}/{$run}/projects/one.jsonl", substr($session, 0, $megabytes * 1024 ** 2));
        }

        File::put("{$this->chats}/{$kept}/auth.json", '{}');

        touch("{$this->chats}/{$kept}", time() - 11 * 60);
        touch("{$this->chats}/{$done}", time() - 11 * 60);

        $answer = json_encode([
            'chats' => [
                ['run' => $done, 'type' => 'cleaned-up-subagent', 'agent' => 'Ada'],
                ['run' => $deleted, 'type' => 'deleted-chat', 'agent' => 'Grace'],
                ['run' => '01man2y684293d1728s25ysnqx', 'type' => 'deleted-chat', 'agent' => 'Not here'],
            ],
            'agents' => [['agent' => 'Linus', 'kilobytes' => 2048]],
        ], JSON_THROW_ON_ERROR);

        File::put("{$this->folder}/decide", "#!/bin/sh\ncat > {$this->folder}/asked\nprintf '%s' '{$answer}'\n");
        File::chmod("{$this->folder}/decide", 0755);

        $this->copyOf('ada-1');

        $dated = $this->datedCopyOf('20261221-101500');
        $index = $this->git($dated, 'rev-parse', '--absolute-git-dir').'/index';

        touch($index, time() - 25 * 60 * 60);

        $before = $this->filesOf($this->folder);
        $words = ['sh', base_path('tools/preview-rounds/preview.sh'), $this->chats, "{$this->folder}/decide"];
        $result = Process::env(['HOME' => $this->folder])->run($words)->throw();
        $output = $result->output();
        $request = "chats={$done},{$deleted},{$kept}&copies=journal/ada-1";

        $this->assertSame('', $result->errorOutput());
        $this->assertSame($request, File::get("{$this->folder}/asked"));
        $this->assertStringContainsString('Folders: 3, 4 MB', $output);
        $this->assertStringContainsString('20261221-101500', $output);
        $this->assertMatchesRegularExpression("/3 MB +cleaned-up-subagent +{$done} +Ada\n +1 MB/", $output);
        $this->assertMatchesRegularExpression("/: 1, 3 MB together\n +3 MB  {$done}.+\n +also in {$kept}/", $output);
        $this->assertMatchesRegularExpression('/1 stay/', $output);
        $this->assertStringContainsString('2 MB  Linus', $output);
        $this->assertStringNotContainsString('Not here', $output);

        File::delete("{$this->folder}/asked");

        $this->assertSame($before, $this->filesOf($this->folder));
    }

    /**
     * Every file under the folder with its size and time, without the folder itself, as the answer the test keeps there
     * for a moment changes its time.
     *
     * @return list<string>
     */
    private function filesOf(string $folder): array
    {
        $words = ['find', $folder, '-mindepth', '1', '-exec', 'stat', '-c', '%n %s %Y', '{}', '+'];
        $files = Process::run($words)->throw()->output();

        return explode("\n", $files);
    }
}
