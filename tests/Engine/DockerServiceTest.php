<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Docker\DockerService;
use App\Engine\Docker\Dto\DockerImage;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Docker\Exceptions\IncompleteDockerReply;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(DockerService::class)]
final class DockerServiceTest extends EngineTestCase
{
    /**
     * The dockerfile.
     */
    private const string DOCKERFILE = 'domain/Projects/resources/folder-copy/Dockerfile';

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

    public function test_the_machine_names_its_platform_as_an_image_does(): void
    {
        Http::fake(['docker/info' => Http::response($this->recording('info.json'))]);

        $this->assertSame('linux/arm64', $this->docker()->imageMachine()->platform());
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

    public function test_a_build_uses_the_newer_builder_and_keeps_its_cache_within_the_limit(): void
    {
        Http::fake([
            'docker/build*' => Http::response($this->recording('build-succeeded.jsonl')),
            'docker/images/*' => Http::response($this->recording('image-found.json')),
        ]);

        $this->docker()->buildImage($this->image());

        Http::assertSent(static fn (Request $request): bool => str_contains($request->url(), 'docker/build?') && ! str_contains($request->url(), 'version=2'));
        Http::assertSent(static fn (Request $request): bool => str_contains($request->url(), 'docker/build/prune') && str_contains($request->url(), 'keep-storage='));
    }

    public function test_a_build_that_fails_inside_a_successful_response_fails(): void
    {
        Http::fake(['docker/build*' => Http::response($this->recording('build-failed-inside.jsonl'))]);

        $this->assertThrows(fn () => $this->docker()->buildImage($this->image()), ImageBuildFailed::class);
    }

    public function test_a_build_whose_response_stops_inside_a_line_fails(): void
    {
        Http::fake(['docker/build*' => Http::response($this->recording('build-cut.jsonl'))]);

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
    private function docker(): DockerService
    {
        return $this->app->make(DockerService::class);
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
