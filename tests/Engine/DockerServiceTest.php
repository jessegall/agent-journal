<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Docker\DockerClient;
use App\Engine\Docker\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\DockerImage;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Docker\Exceptions\ImageFetchFailed;
use App\Engine\Docker\Exceptions\IncompleteDockerReply;
use App\Engine\Docker\VolumeDiskReader;
use App\Engine\Settings\Contracts\InstallationId;
use Carbon\CarbonImmutable;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use PharData;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DockerService::class)]
final class DockerServiceTest extends EngineTestCase
{
    /**
     * The image the recordings of a fetch name.
     */
    private const string FETCHED = 'busybox@sha256:5b0da975d434fb4475a57a353c505122dffbe8b066b7414a3a4391e20bc41028';

    private const string DOCKERFILE = 'domain/Projects/resources/folder-copy/Dockerfile';

    public function test_a_file_of_a_container_is_read_from_the_archive_docker_answers_and_a_missing_one_is_none(): void
    {
        $archive = storage_path('framework/testing/compose-'.uniqid().'.tar');
        new PharData($archive)->addFromString('compose.yaml', "services: {}\n");
        $packed = file_get_contents($archive);

        Http::fake([
            '*compose.yaml*' => Http::response($packed),
            '*' => Http::response('{"message":"no such file"}', 404),
        ]);

        $docker = $this->app->make(DockerService::class);

        $this->assertSame("services: {}\n", $docker->fileOf('abc', '/projects/current/compose.yaml')->get());
        $this->assertTrue($docker->fileOf('abc', '/projects/current/compose.yml')->isEmpty());
    }

    public function test_the_archive_of_a_path_takes_as_long_as_bytes_keep_coming_and_ends_in_a_long_silence(): void
    {
        $limits = [];

        Http::fake(static function (Request $request, array $options) use (&$limits): PromiseInterface {
            $limits = [$options['timeout'], $options['curl'][CURLOPT_LOW_SPEED_LIMIT]];
            $limits[] = $options['curl'][CURLOPT_LOW_SPEED_TIME] > 0;
            $limits[] = array_key_exists(CURLOPT_UNIX_SOCKET_PATH, $options['curl']);

            return Http::response('a tar');
        });

        $this->app->make(DockerService::class)->archiveOf('abc', '/opt/provider');

        $this->assertSame([0, 1, true, true], $limits);
    }

    public function test_an_image_docker_holds_is_inspected_with_its_platform(): void
    {
        Http::fake(['docker/images/*' => Http::response($this->recording('image-found.json'))]);

        $image = $this->docker()->inspectImage('alpine:3.20')->get();

        $this->assertStringStartsWith('sha256:', $image->id);
        $this->assertSame('linux/arm64', $image->platform());
    }

    public function test_an_image_docker_does_not_hold_is_none(): void
    {
        Http::fake(['docker/images/*' => Http::response($this->recording('image-missing.json'), 404)]);

        $this->assertTrue($this->docker()->inspectImage('journal-no-such-image:none')->isEmpty());
    }

    public function test_an_image_is_fetched_by_its_digest_once_and_not_when_docker_holds_it(): void
    {
        Http::fake([
            'docker/images/create*' => Http::response($this->recording('fetch-succeeded.jsonl')),
            'docker/images/*' => Http::sequence()
                ->push($this->recording('image-missing.json'), 404)
                ->whenEmpty(Http::response($this->recording('image-found.json'))),
        ]);

        $this->docker()->fetchImage(self::FETCHED, 60);
        $this->docker()->fetchImage(self::FETCHED, 60);

        $fetches = Http::recorded(static fn (Request $request): bool => $request->method() === 'POST');

        $this->assertCount(1, $fetches);
        $this->assertStringContainsString(rawurlencode(self::FETCHED), $fetches->first()[0]->url());
    }

    #[TestWith(['fetch-missing.json', 404])]
    #[TestWith(['fetch-succeeded.jsonl', 200])]
    #[TestWith(['build-failed-inside.jsonl', 200])]
    public function test_a_fetch_that_leaves_no_image_is_refused(string $recording, int $status): void
    {
        Http::fake([
            'docker/images/create*' => Http::response($this->recording($recording), $status),
            'docker/images/*' => Http::response($this->recording('image-missing.json'), 404),
        ]);

        $this->expectException(ImageFetchFailed::class);

        $this->docker()->fetchImage(self::FETCHED, 60);
    }

    public function test_the_machine_names_its_platform_as_an_image_does(): void
    {
        Http::fake(['docker/info' => Http::response($this->recording('info.json'))]);

        $docker = $this->docker();

        $this->assertSame('linux/arm64', $docker->imageMachine()->platform());
        $this->assertSame('linux/arm64', $docker->imageMachine()->platform());

        Http::assertSentCount(1);
    }

    public function test_a_container_says_how_many_programs_run_in_it_and_none_when_it_is_stopped_or_gone(): void
    {
        Http::fake([
            'docker/containers/works/top' => Http::response($this->recording('container-top.json')),
            'docker/containers/stopped/top' => Http::response(['message' => 'container is not running'], 409),
            'docker/containers/gone/top' => Http::response(['message' => 'No such container'], 404),
        ]);

        $this->assertSame(3, $this->docker()->programCountOf('works', 'journal-docker-door'));
        $this->assertSame(2, $this->docker()->programCountOf('works', 'npm'));
        $this->assertSame(0, $this->docker()->programCountOf('stopped', 'npm'));
        $this->assertSame(0, $this->docker()->programCountOf('gone', 'npm'));
    }

    public function test_a_docker_that_cannot_list_programs_has_a_shell_in_the_container_count_them(): void
    {
        Http::fake([
            'docker/containers/works/top' => Http::response(['message' => 'unable to get all container pids'], 500),
            'docker/containers/works/exec' => Http::response(['Id' => 'count']),
            'docker/exec/count/start' => Http::response(''),
            'docker/exec/count/json' => Http::response(['Running' => false, 'ExitCode' => 3]),
        ]);

        $this->assertSame(3, $this->docker()->programCountOf('works', 'journal-docker-door'));

        $sent = Http::recorded(static fn (Request $request): bool => str_ends_with($request->url(), '/works/exec'));
        $command = $sent->first()[0]['Cmd'];

        $this->assertSame('journal-docker-door', array_pop($command));

        // The shell itself, on the /proc of this Linux: it counts programs, and none of those that hold the word.
        $this->assertGreaterThan(0, Process::run([...$command, 'held-by-no-program'])->exitCode());
        $this->assertSame(0, Process::run([...$command, ''])->exitCode());
    }

    public function test_a_container_is_made_with_the_label_of_the_installation_and_a_cap_on_its_log(): void
    {
        $inspected = [
            'Id' => 'made',
            'State' => ['Running' => false, 'ExitCode' => 0, 'Status' => 'created', 'StartedAt' => '0001-01-01T00:00:00Z'],
            'Config' => ['Image' => 'sha256:wanted', 'Cmd' => [], 'WorkingDir' => '', 'Labels' => []],
            'Mounts' => [],
        ];

        Http::fake([
            'docker/containers/create*' => Http::response(['Id' => 'made']),
            'docker/containers/made/json' => Http::response($inspected),
            'docker/containers/made/start' => Http::response(status: 204),
        ]);

        $start = ContainerStart::shortLived('journal-checkout', new EnvironmentVariableBag(), []);

        $this->docker()->startContainer($start);

        $made = Http::recorded(static fn (Request $request): bool => str_contains($request->url(), '/create'));
        $body = json_decode($made->first()[0]->body(), associative: true, flags: JSON_THROW_ON_ERROR);
        $installation = $this->app->make(InstallationId::class)->value();

        $this->assertSame($installation, $body['Labels']['journal.installation']);
        $this->assertSame($start->digest(), $body['Labels']['journal.start']);
        $this->assertSame(['max-size' => '10m', 'max-file' => '3'], $body['HostConfig']['LogConfig']['Config']);
    }

    public function test_a_container_a_busy_docker_did_not_make_in_time_is_looked_for_and_else_asked_for_again(): void
    {
        $asked = 0;

        Http::fake([
            'docker/containers/create*' => static function () use (&$asked): PromiseInterface {
                $asked++;

                throw_if($asked === 1, new ConnectionException('cURL error 28: Operation timed out'));

                return Http::response(['Id' => 'made-second']);
            },
            'docker/containers/*' => Http::response(['message' => 'No such container'], 404),
        ]);

        $start = ContainerStart::shortLived('journal-checkout', new EnvironmentVariableBag(), []);

        $this->assertSame('made-second', $this->app->make(DockerClient::class)->createContainer($start));
        $this->assertSame(2, $asked);
    }

    public function test_a_container_docker_does_not_make_or_start_in_time_is_asked_for_three_times(): void
    {
        $asked = [
            'create' => 0,
            'start' => 0,
        ];

        Http::fake([
            'docker/containers/create*' => static function () use (&$asked): PromiseInterface {
                $asked['create']++;

                throw new ConnectionException('cURL error 28: Operation timed out');
            },
            'docker/containers/made/start' => static function () use (&$asked): PromiseInterface {
                $asked['start']++;

                throw_if($asked['start'] < 3, new ConnectionException('cURL error 28: Operation timed out'));

                return Http::response(status: 304);
            },
            'docker/containers/*' => Http::response(['message' => 'No such container'], 404),
        ]);

        $client = $this->app->make(DockerClient::class);
        $start = ContainerStart::shortLived('journal-checkout', new EnvironmentVariableBag(), []);

        $this->assertThrows(static fn (): string => $client->createContainer($start), ConnectionException::class);

        $client->startContainer('made');

        $this->assertSame([
            'create' => 3,
            'start' => 3,
        ], $asked);
    }

    /**
     * What Docker says of a container that was made and never started.
     *
     * @param  array<string, string>  $labels
     * @return array<string, mixed>
     */
    private static function madeContainer(array $labels): array
    {
        $never = '0001-01-01T00:00:00Z';

        return [
            'Id' => 'made-first',
            'State' => [
                'Status' => 'created',
                'Running' => false,
                'ExitCode' => 0,
                'StartedAt' => $never,
                'FinishedAt' => $never,
            ],
            'Config' => [
                'Image' => 'journal',
                'Cmd' => null,
                'WorkingDir' => '/',
                'Labels' => $labels,
            ],
            'Mounts' => [],
        ];
    }

    public function test_a_container_an_earlier_start_left_unstarted_is_used_and_one_of_another_start_is_not(): void
    {
        $start = ContainerStart::shortLived('journal-checkout', new EnvironmentVariableBag(), [])->withDigestLabel();
        $made = self::madeContainer($start->labels);

        Http::fake([
            'docker/containers/create*' => Http::response(['message' => 'The container name is already in use'], 409),
            'docker/containers/*/json*' => Http::sequence()
                ->push($made)
                ->push(self::madeContainer(['journal.digest' => 'another'])),
        ]);

        $client = $this->app->make(DockerClient::class);

        $this->assertSame('made-first', $client->createContainer($start));
        $this->assertThrows(static fn (): string => $client->createContainer($start), RequestException::class);
    }

    public function test_a_container_a_busy_docker_made_between_two_requests_is_the_one_that_is_used(): void
    {
        $asked = 0;
        $made = self::madeContainer([]);

        Http::fake([
            'docker/containers/create*' => static function () use (&$asked): PromiseInterface {
                $asked++;

                throw_if($asked === 1, new ConnectionException('cURL error 28: Operation timed out'));

                return Http::response(['message' => 'The container name is already in use'], 409);
            },
            'docker/containers/*/json*' => Http::sequence()
                ->push(['message' => 'No such container'], 404)
                ->push(['message' => 'No such container'], 404)
                ->push($made),
        ]);

        Sleep::fake();

        $start = ContainerStart::shortLived('journal-checkout', new EnvironmentVariableBag(), []);

        $this->assertSame('made-first', $this->app->make(DockerClient::class)->createContainer($start));
        $this->assertSame(2, $asked);
        Sleep::assertSleptTimes(1);
    }

    public function test_a_build_hands_on_what_it_printed_and_ends_with_its_image(): void
    {
        Http::fake([
            'docker/build*' => Http::response($this->recording('build-succeeded.jsonl')),
            'docker/images/*' => Http::response($this->recording('image-found.json')),
        ]);

        $printed = [];

        $this->docker()->buildWithOutput($this->image(), $this->deadline(), static function (
            string $piece,
        ) use (&$printed): void {
            $printed[] = $piece;
        });

        $this->assertContains("built-ok\n", $printed);
    }

    public function test_a_receiver_that_throws_while_docker_still_builds_ends_the_build(): void
    {
        Http::fake([
            'docker/build*' => static function (Request $request, array $options): PromiseInterface {
                // Curl calls it about each second, with what it sent and got so far.
                $options['progress'](0, 0, 0, 0);

                return Http::response();
            },
        ]);

        $stopped = new RuntimeException('The worker has to stop.');
        $receive = static fn (): never => throw $stopped;
        $build = fn () => $this->docker()->buildWithOutput($this->image(), $this->deadline(), $receive);

        // Other tests build at the same moment, so this one looks in a folder of its own.
        $storage = sys_get_temp_dir().'/docker-builds-'.Str::random(8);

        $this->app->useStoragePath($storage);

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($storage));

        $this->assertThrows($build, RuntimeException::class, $stopped->getMessage());
        $this->assertSame([], File::directories("{$storage}/framework/docker-contexts"));
    }

    public function test_a_build_keeps_the_build_cache_under_its_ceiling_with_its_compiled_libraries(): void
    {
        Http::fake([
            'docker/build/prune*' => Http::response($this->recording('build-prune.json')),
            'docker/build*' => Http::response($this->recording('build-succeeded.jsonl')),
            'docker/images/*' => Http::response($this->recording('image-found.json')),
        ]);
        $this->measureDisk(100);

        $this->docker()->buildImage($this->image());

        Http::assertSent(static fn (Request $request): bool => str_contains($request->url(), 'docker/build?') && ! str_contains($request->url(), 'version=2'));
        Http::assertSent(static fn (Request $request): bool => str_contains($request->url(), 'docker/build/prune')
            && str_contains($request->url(), 'max-used-space='.(10240 * 1048576))
            && str_contains($request->url(), 'keep-storage='.(10240 * 1048576))
            && str_contains(urldecode($request->url()), '"until":["1h"]'));
    }

    public function test_a_build_that_fails_trims_the_build_cache_too_and_stays_the_failure(): void
    {
        Http::fake([
            'docker/build/prune*' => Http::response(status: 500),
            'docker/build*' => Http::response($this->recording('build-failed-inside.jsonl')),
            'docker/images/*' => Http::response($this->recording('image-missing.json'), 404),
        ]);
        $this->measureDisk(40);

        $this->assertThrows(fn () => $this->docker()->buildImage($this->image()), ImageBuildFailed::class);

        Http::assertSent(static fn (Request $request): bool => str_contains($request->url(), 'max-used-space='.(5120 * 1048576)));
    }

    public function test_the_images_are_listed_with_the_room_each_shares_and_a_trim_says_what_came_back(): void
    {
        Http::fake([
            'docker/images/json*' => Http::response($this->recording('images-list.json')),
            'docker/build/prune*' => Http::response($this->recording('build-prune.json')),
        ]);

        [$nameless, $fetched] = $this->docker()->images();

        $this->assertSame([[], 120200000], [$nameless->names(), $nameless->ownBytes()]);
        $this->assertSame(2, count($fetched->names()));
        $this->assertSame(1048576, $this->docker()->pruneBuildCache(1000));

        Http::assertSent(static fn (Request $request): bool => str_contains($request->url(), 'docker/images/json?shared-size=1'));
    }

    public function test_a_build_takes_along_the_files_of_the_journal_its_dockerfile_shares(): void
    {
        $context = '';

        Http::fake([
            'docker/build/prune*' => Http::response([]),
            'docker/images/*' => Http::response($this->recording('image-found.json')),
            'docker/build?*' => function (Request $request) use (&$context): PromiseInterface {
                $context = $request->body();

                return Http::response($this->recording('build-succeeded.jsonl'));
            },
        ]);

        $folder = sys_get_temp_dir().'/shared-build-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        File::put("{$folder}/Dockerfile", "FROM scratch\n# Shares: app/Engine/Options/Some.php\nCOPY shared /\n");

        $this->docker()->buildImage(new DockerImage('journal-test', "{$folder}/Dockerfile"));

        File::deleteDirectory($folder);

        $this->assertStringContainsString('shared/app/Engine/Options/Some.php', $context);
        $this->assertStringContainsString('final class Some extends Option', $context);
    }

    public function test_a_build_asks_docker_to_remove_the_containers_of_its_steps_also_when_it_fails(): void
    {
        Http::fake([
            'docker/build*' => Http::response($this->recording('build-failed-inside.jsonl')),
            'docker/images/*' => Http::response($this->recording('image-found.json')),
        ]);

        $this->assertThrows(fn () => $this->docker()->buildImage($this->image()), ImageBuildFailed::class);

        Http::assertSent(static fn (Request $request): bool => str_contains($request->url(), 'forcerm=true'));
    }

    public function test_a_build_that_fails_inside_a_successful_response_fails_and_is_logged_as_an_error(): void
    {
        Http::fake([
            'docker/build*' => Http::response($this->recording('build-failed-inside.jsonl')),
            'docker/images/*' => Http::response($this->recording('image-missing.json'), 404),
        ]);

        $log = Log::spy();

        $this->assertThrows(fn () => $this->docker()->buildImage($this->image()), ImageBuildFailed::class);

        $log->shouldHaveReceived('error')->once();
    }

    public function test_a_build_whose_response_stops_inside_a_line_fails(): void
    {
        Http::fake([
            'docker/build*' => Http::response($this->recording('build-cut.jsonl')),
            'docker/images/*' => Http::response($this->recording('image-missing.json'), 404),
        ]);

        $this->assertThrows(fn () => $this->docker()->buildImage($this->image()), ImageBuildFailed::class);
    }

    public function test_a_build_that_leaves_no_image_fails(): void
    {
        Http::fake([
            'docker/build*' => Http::response($this->recording('build-succeeded.jsonl')),
            'docker/images/*' => Http::response($this->recording('image-missing.json'), 404),
        ]);

        $this->assertThrows(fn () => $this->docker()->buildImage($this->image()), ImageBuildFailed::class);
    }

    public function test_a_new_build_removes_the_one_it_took_the_name_of(): void
    {
        $older = $this->inspectionNamed('sha256:older', []);

        $this->fakeBuildReplacing($older);

        $this->docker()->buildImage($this->image());

        Http::assertSent(static fn (Request $request): bool => self::isRemovalOf($request, 'sha256:older'));
    }

    public function test_an_image_is_built_again_only_once_its_files_changed_or_it_is_gone(): void
    {
        $folder = sys_get_temp_dir().'/journal-image-'.Str::random(8);
        $image = new DockerImage('journal-record-ok:1', "{$folder}/Dockerfile");
        $held = $this->inspectionNamed('sha256:built', ['journal-record-ok:1']);

        File::ensureDirectoryExists($folder);

        File::put($image->dockerfile(), "FROM alpine:3.21\n");

        $this->fakeBuildReplacing($held);

        $this->docker()->buildImage($image);
        $this->docker()->buildImage($image);

        $this->assertSame(1, $this->countBuilds());

        $installation = $this->app->make(InstallationId::class)->value();
        $labelled = rawurlencode((string) json_encode(['journal.installation' => $installation]));

        $this->assertSame(1, Http::recorded(static fn (Request $request): bool => str_contains($request->url(), $labelled))->count());

        File::put("{$folder}/start.sh", "echo one\n");

        $this->docker()->buildImage($image);
        $this->docker()->buildImage($image);

        $this->assertSame(2, $this->countBuilds());

        $this->app->make(Repository::class)->forever('docker.image-build:journal-record-ok:1', 'sha256:another@older');

        $this->docker()->buildImage($image);

        $this->assertSame(3, $this->countBuilds());

        File::deleteDirectory($folder);
    }

    public function test_the_files_of_a_build_are_packed_readable_by_everybody(): void
    {
        $folder = sys_get_temp_dir().'/journal-image-'.Str::random(8);
        $archive = "{$folder}.tar";

        File::ensureDirectoryExists("{$folder}/lib");

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder) && File::delete($archive));

        $modes = ['Dockerfile' => 0o600, 'lib/paths.sh' => 0o600, 'start.sh' => 0o700, 'open.sh' => 0o644];

        foreach ($modes as $name => $mode) {
            File::put("{$folder}/{$name}", "FROM alpine:3.21\n");

            File::chmod("{$folder}/{$name}", $mode);
        }

        Http::fake([
            'docker/build?*' => function (Request $request) use ($archive): PromiseInterface {
                File::put($archive, $request->body());

                return Http::response($this->recording('build-succeeded.jsonl'));
            },
            'docker/build/prune*' => Http::response([]),
            'docker/images/*' => Http::response($this->recording('image-found.json')),
        ]);

        $this->docker()->buildWithOutput(
            new DockerImage('journal-record-ok:1', "{$folder}/Dockerfile"),
            $this->deadline(),
            static function (): void {},
        );

        $packed = new PharData($archive);

        $this->assertSame(0o644, $packed['Dockerfile']->getPerms() & 0o777);
        $this->assertSame(0o644, $packed['lib/paths.sh']->getPerms() & 0o777);
        $this->assertSame(0o755, $packed['start.sh']->getPerms() & 0o777);
        $this->assertSame(0o644, $packed['open.sh']->getPerms() & 0o777);
    }

    public function test_a_replaced_build_that_has_another_name_stays(): void
    {
        $older = $this->inspectionNamed('sha256:older', ['alpine:3.20']);

        $this->fakeBuildReplacing($older);

        $this->docker()->buildImage($this->image());

        Http::assertNotSent(static fn (Request $request): bool => $request->method() === 'DELETE');
    }

    public function test_a_removed_container_takes_its_volumes_without_a_name(): void
    {
        Http::fake(['docker/containers/*' => Http::response(status: 204)]);

        $this->docker()->removeContainer('c1');

        Http::assertSent(static fn (Request $request): bool => $request->method() === 'DELETE'
            && str_contains($request->url(), 'v=true'));
    }

    public function test_the_size_of_each_volume_comes_by_its_name_without_those_docker_could_not_measure(): void
    {
        Http::fake(['docker/system/df*' => Http::response($this->recording('volume-sizes.json'))]);

        $this->assertSame([
            'journal-one' => 1393551,
            'journal-two' => 0,
        ], $this->docker()->volumeSizes());

        Http::assertSent(static fn (Request $request): bool => $request['type'] === 'volume');
    }

    public function test_a_wait_gives_the_exit_code_docker_reported(): void
    {
        Http::fake(['docker/containers/*/wait' => Http::response($this->recording('wait-exited.json'))]);

        $this->assertSame(3, $this->docker()->waitForExit('c1', 10));
    }

    public function test_a_wait_without_an_exit_code_is_incomplete_and_never_success(): void
    {
        Http::fake(['docker/containers/*/wait' => Http::response($this->recording('wait-without-status.json'))]);

        $this->assertThrows(fn () => $this->docker()->waitForExit('c1', 10), IncompleteDockerReply::class);
    }

    /**
     * The Docker service that talks to the faked Docker Engine API.
     */
    private function measureDisk(int $gigabytes): void
    {
        $this->app->make(Repository::class)->put(VolumeDiskReader::KEPT_KEY, [
            'totalBytes' => $gigabytes * 1073741824,
            'freeBytes' => 1073741824,
        ]);
    }

    private function docker(): DockerService
    {
        return $this->app->make(DockerService::class);
    }

    /**
     * How many builds Docker was asked for so far.
     */
    private function countBuilds(): int
    {
        return Http::recorded(static fn (Request $request): bool => $request->method() === 'POST'
            && str_contains($request->url(), 'docker/build?'))->count();
    }

    /**
     * Answers a build whose name the older image had, whose removal Docker refuses because it is still in use.
     *
     * @param  array<string, mixed>  $older
     */
    private function fakeBuildReplacing(array $older): void
    {
        $found = Http::response($this->recording('image-found.json'));

        Http::fake([
            'docker/build*' => Http::response($this->recording('build-succeeded.jsonl')),
            'docker/images/sha256%3Aolder/json' => Http::response($older),
            'docker/images/sha256%3Aolder' => Http::response(['message' => 'conflict'], 409),
            'docker/images/*' => Http::sequence([$older])->whenEmpty($found),
        ]);
    }

    /**
     * What Docker reports of an image of the id under the names.
     *
     * @param  string  $id
     * @param  list<string>  $names
     * @return array<string, mixed>
     */
    private function inspectionNamed(string $id, array $names): array
    {
        return [
            ...json_decode($this->recording('image-found.json'), true, flags: JSON_THROW_ON_ERROR),
            'Id' => $id,
            'RepoTags' => $names,
        ];
    }

    /**
     * Whether the request removes the image of the id.
     */
    private static function isRemovalOf(Request $request, string $id): bool
    {
        return $request->method() === 'DELETE' && str_ends_with($request->url(), rawurlencode($id));
    }

    /**
     * An image of a Dockerfile the project ships.
     */
    private function image(): DockerImage
    {
        return new DockerImage('journal-record-ok:1', base_path(self::DOCKERFILE));
    }

    /**
     * The time a build in a test has to end by.
     */
    private function deadline(): CarbonImmutable
    {
        return CarbonImmutable::now()->addMinutes(5);
    }

    /**
     * The answer Docker gave, as recorded.
     */
    private function recording(string $name): string
    {
        return (string) file_get_contents(base_path("tests/Recordings/DockerApi/{$name}"));
    }
}
