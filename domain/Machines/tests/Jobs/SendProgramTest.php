<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Jobs;

use Domain\Machines\Jobs\SendProgram;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineKeys;
use Domain\Machines\Support\ProgramDownload;
use Domain\Machines\Tests\Concerns\RunsOlderProgram;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SendProgram::class)]
final class SendProgramTest extends EngineTestCase
{
    use RunsOlderProgram;

    private const string TRUST = 'https://tuf-repo-cdn.sigstore.dev';

    public function test_the_signed_choice_goes_with_the_list_the_seal_the_program_and_the_keys(): void
    {
        $machine = $this->olderMachine(['status' => 204]);

        $this->app->call([new SendProgram($machine->id), 'handle']);

        $body = $this->sentBody();
        [$signature, $text, $carried] = explode("\n", $body, 3);
        $key = base64_decode(MachineKeys::query()->sole()->order_key, true);
        $choice = json_decode($text, true);

        $this->assertTrue(sodium_crypto_sign_verify_detached(base64_decode($signature, true), "program\n{$text}", $key));
        $this->assertSame(
            [$machine->id, $machine->process_meeting_id->get(), hash('sha256', 'manifest')],
            [$choice['machine'], $choice['meeting'], $choice['list']],
        );
        $this->assertSame(app(ProgramDownload::class)->version(), $choice['version']);
        $this->assertStringStartsWith("manifest.json 8\nmanifestseal.json 4\nseal", $carried);
        $this->assertStringContainsString("journal-machine-linux-arm 9\nlinux arm", $carried);
        $this->assertStringContainsString('tuf-timestamp.json ', $carried);
        $this->assertStringContainsString('.trusted_root.json 4', $carried);
        $this->assertTrue(Machine::query()->findOrFail($machine->id)->update_refused->isEmpty());
    }

    public function test_the_reason_of_a_machine_that_does_not_take_it_is_recorded(): void
    {
        $reason = 'What the machine said';
        $machine = $this->olderMachine(['status' => 422, 'reason' => $reason]);

        $this->app->call([new SendProgram($machine->id), 'handle']);

        $kept = Machine::query()->findOrFail($machine->id)->asResource();

        $this->assertSame($reason, $kept->updateRefused->getOrElse(''));
    }

    /**
     * A connected older machine, a kept release and a service that answers for the machine with this.
     *
     * @param  array<string, mixed>  $answer
     */
    private function olderMachine(array $answer): Machine
    {
        $hash = str_repeat('a', 64);

        Http::fake([
            'connections:54714/machines/*/program' => Http::response($answer),
            self::TRUST.'/17.root.json' => Http::response('', 404),
            self::TRUST.'/timestamp.json' => Http::response(['signed' => ['meta' => ['snapshot.json' => ['version' => 1]]]]),
            self::TRUST.'/1.snapshot.json' => Http::response(['signed' => ['meta' => ['targets.json' => ['version' => 1]]]]),
            self::TRUST.'/1.targets.json' => Http::response([
                'signed' => ['targets' => ['trusted_root.json' => ['hashes' => ['sha256' => $hash]]]],
            ]),
            self::TRUST."/targets/{$hash}.trusted_root.json" => Http::response('keys'),
        ]);

        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machine = $this->connectedMachine();
        $version = $this->keepRelease();
        $files = $this->partialMock(Filesystem::class);
        $bodies = ['manifest.json' => 'manifest', 'seal.json' => 'seal', 'journal-machine-linux-arm' => 'linux arm'];

        foreach ($bodies as $name => $body) {
            $files->shouldReceive('get')->with(ProgramDownload::FOLDER."/{$version}/{$name}")->andReturn($body);
        }

        return $machine;
    }

    private function sentBody(): string
    {
        $sent = Http::recorded(static fn (Request $request): bool => str_ends_with($request->url(), '/program'));

        return $sent->sole()[0]->body();
    }
}
