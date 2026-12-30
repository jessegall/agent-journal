<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use App\Engine\Actors\Contracts\Actor;
use Domain\Artifacts\Http\Requests\ArtifactPreviewsRequest;
use Domain\Artifacts\Http\Resolvers\ArtifactPreviewsResolver;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Tests\Support\PublishesArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Inertia\Support\Header;
use Inertia\Testing\AssertableInertia;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\SwitchesPages;

#[TestSubject(ArtifactPreviewsResolver::class)]
final class ArtifactPreviewsTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use PublishesArtifacts;
    use SeedsAccounts;
    use SwitchesPages;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');

        $this->actor();
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function screenCounts(): array
    {
        return [
            'one screen' => [1, 1],
            'three screens' => [3, 3],
            'four screens' => [4, 3],
            'twelve screens' => [12, 3],
        ];
    }

    #[DataProvider('screenCounts')]
    public function test_an_open_card_reads_the_first_screens_of_all_of_them(int $count, int $shown): void
    {
        [, $id] = $this->designOf($count);

        $page = $this->previewsOf("{$id}_1");

        $this->assertSame($count, $page['total']);
        $this->assertSame($this->titles(1, $shown), array_column($page['screens'], 'title'));
        $this->assertStringContainsString('/artifact-screens/', $page['screens'][0]['frame']['address']);
    }

    public function test_the_next_three_follow_in_the_order_of_the_artifact(): void
    {
        [, $id] = $this->designOf(4);

        $this->assertSame($this->titles(4, 1), array_column($this->previewsOf("{$id}_4")['screens'], 'title'));
    }

    public function test_a_press_opens_the_artifact_on_that_screen(): void
    {
        [, $id] = $this->designOf(12);

        $screen = $this->previewsOf("{$id}_4")['screens'][1];

        $this->assertSame(route('artifacts.version', [
            $id,
            1,
            'screen' => 5,
        ]), $screen['href']);

        $this->get($screen['href'])->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('sheet.screen.title', 'S5'));
    }

    #[WritesRecords('a screen that was given up, which only a lost worker does')]
    public function test_a_screen_that_failed_says_so_in_its_place(): void
    {
        [, $id] = $this->designOf(1);

        ArtifactScreen::query()->update([
            'state' => 'not_shown',
            'rules' => null,
            'file_digest' => null,
            'reason' => 'page_too_large',
        ]);

        $screen = $this->previewsOf("{$id}_1")['screens'][0];
        $reason = __('artifacts.not_shown.page_too_large');

        $this->assertNull($screen['frame']);
        $this->assertSame(__('artifacts.screen.not_shown_because', ['reason' => $reason]), $screen['line']);
    }

    public function test_a_closed_card_asks_nothing(): void
    {
        $this->designOf(3);

        $queries = $this->queriesOn('artifact_screens', fn () => $this->get('/tasks')->assertInertia(
            static fn (AssertableInertia $page) => $page->missing('artifactPreviews'),
        ));

        $this->assertSame([], $queries);
    }

    public function test_a_new_version_shows_in_an_open_card_by_itself(): void
    {
        [$agent, $id] = $this->designOf(1);
        $name = "artifactPreviews.{$id}_1";

        $live = $this->tabRead($name)['liveProps'];

        $this->assertSame([$name], array_keys($live));
        $this->assertStringContainsString('ArtifactVersionEvent', (string) json_encode($live));

        $this->publish($agent, $id, 1, [[
            'path' => 'screens/s1.html',
            'text' => '<h1>Changed</h1>',
        ]]);

        $this->assertStringContainsString('/versions/2', $this->previewsOf("{$id}_1")['screens'][0]['href']);
    }

    public function test_a_reader_who_may_not_see_the_artifact_and_one_that_is_gone_get_nothing(): void
    {
        [, $id] = $this->designOf(1);
        $key = "{$id}_1";
        $gone = '01aaaaaaaaaaaaaaaaaaaaaaaa_1';

        $this->assertNull($this->previewsOf($gone));
        $this->assertNotNull($this->previewsOf($key));
        $this->assertNull($this->resolvedFor($this->agentActor(), $key));
    }

    /**
     * A design of an agent with screens named s1 and on.
     *
     * @param  int  $count
     * @return array{Actor, string}
     */
    private function designOf(int $count): array
    {
        $agent = $this->agentActor();
        $id = $this->artifactOf($agent)->id;
        $names = array_map(static fn (int $number): string => "s{$number}", range(1, $count));

        $files = array_map(static fn (string $name): array => [
            'path' => "screens/{$name}.html",
            'text' => "<h1>{$name}</h1>",
        ], $names);

        $this->publish($agent, $id, 0, [$this->index(...$names), ...$files]);

        return [$agent, $id];
    }

    /**
     * @param  int  $first
     * @param  int  $count
     * @return list<string>
     */
    private function titles(int $first, int $count): array
    {
        return array_map(static fn (int $number): string => "S{$number}", range($first, $first + $count - 1));
    }

    /**
     * What a tab reads of the names, apart from any page.
     *
     * @param  string  $names
     * @return array<string, mixed>
     */
    private function tabRead(string $names): array
    {
        $shown = $this->openWhole(route('settings'));

        return $this->reload($shown, $names, route('tab.read'))->assertOk()->json();
    }

    /**
     * @param  string  $key
     * @return array<string, mixed>|null
     */
    private function previewsOf(string $key): array|null
    {
        return $this->tabRead("artifactPreviews.{$key}")['props']['artifactPreviews'][$key];
    }

    /**
     * What the value of the key holds for the actor.
     */
    private function resolvedFor(Actor $viewer, string $key): mixed
    {
        $request = ArtifactPreviewsRequest::create('/', server: [
            'HTTP_'.str_replace('-', '_', strtoupper(Header::PARTIAL_ONLY)) => "artifactPreviews.{$key}",
        ]);

        $this->app->instance(ArtifactPreviewsRequest::class, $request);

        return $this->asActor($viewer, function () use ($key): mixed {
            $this->forgetSharedServices();

            return $this->app->make(ArtifactPreviewsResolver::class)->resolve()[$key]();
        });
    }
}
