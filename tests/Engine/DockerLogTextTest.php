<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Docker\DockerClient;
use App\Engine\Docker\Support\DockerLogText;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(DockerLogText::class)]
final class DockerLogTextTest extends EngineTestCase
{
    /**
     * What the real Docker sent for the logs of the folder check on a folder its user cannot write, in hexadecimal: an
     * output frame, an error frame and an output frame.
     */
    private const string FRAMED_LOGS = '010000000000001b6964656e7469747920313034383633353a3435333935363036350a020000000000001569643a20756e6b6e6f776e2049442031303030310a01000000000000216661756c74206e6f745f7772697461626c65203130303031202f666f6c6465720a';

    /**
     * The sample text.
     */
    private const string SAMPLE_TEXT = "identity 1048635:453956065\nid: unknown ID 10001\nfault not_writable 10001 /folder\n";

    public function test_the_logs_of_a_container_without_a_terminal_are_read_without_their_frame_headers(): void
    {
        $body = (string) hex2bin(self::FRAMED_LOGS);

        Http::fake(['docker/containers/01jc/logs*' => Http::response($body)]);

        $this->assertSame(self::SAMPLE_TEXT, $this->app->make(DockerClient::class)->containerLogs('01jc'));
    }

    public function test_the_answer_of_a_container_asks_for_its_output_without_its_errors(): void
    {
        Http::fake(['docker/containers/01jc/logs*' => Http::response("pear\n")]);

        $this->assertSame("pear\n", $this->app->make(DockerClient::class)->containerOutput('01jc'));

        Http::assertSent(
            static fn (Request $request): bool => $request->data() === ['stdout' => '1']
                || str_ends_with($request->url(), 'logs?stdout=1'),
        );
    }
}
