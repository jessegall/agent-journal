<?php

declare(strict_types=1);

namespace Domain\Screenshots\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Utils\Contracts\SharedSignals;
use App\Http\Support\WaitingRequests;
use App\Mcp\Attributes\WholeOutput;
use App\Mcp\JournalTool;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Screenshots\Commands\RequestBrowser\RequestBrowserCommand;
use Domain\Screenshots\Commands\TakeScreenshots\TakeScreenshotsCommand;
use Domain\Screenshots\Contracts\PageSource;
use Domain\Screenshots\Dto\Page;
use Domain\Screenshots\Dto\Picture;
use Domain\Screenshots\Dto\Shot;
use Domain\Screenshots\Jobs\TakeScreenshots;
use Domain\Screenshots\Support\BrowserImage;
use Domain\Screenshots\Support\ContainerOwner;
use Domain\Screenshots\Support\PageCamera;
use Domain\Screenshots\Support\PendingRuns;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use JsonException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Gives an agent pictures of pages, and keeps each as a file of its chat.
 */
#[WholeOutput]
#[Name('screenshots_create')]
#[Description('screenshots.mcp.tools.create.description')]
final class CreateScreenshotsTool extends JournalTool
{
    private const int PICTURES_LIMIT = 8;

    private const int PHONE_WIDTH = 390;

    private const int PHONE_HEIGHT = 844;

    /**
     * The seconds a call waits for its pictures; a place of the web server is held for no longer than that.
     */
    private const int WAIT_SECONDS = 40;

    public function __construct(
        private readonly Journal $journal,
        private readonly CurrentActor $current,
        private readonly CurrentInbox $currentInbox,
        private readonly BrowserImage $browser,
        private readonly PageCamera $camera,
        private readonly InboxesApi $inboxes,
        private readonly CommandBus $commands,
        private readonly WaitingRequests $waiting,
        private readonly SharedSignals $signals,
        private readonly PendingRuns $pending,
        private readonly ContainerOwner $owner,
        private readonly Filesystem $files,
    ) {}

    /**
     * Takes the pictures, or says what stands in the way.
     *
     * @param  Request  $request
     * @return Response|list<Response>
     *
     * @throws JsonException when the answer cannot be written as JSON
     */
    public function handle(Request $request): Response|array
    {
        $actor = $this->current->actor();

        foreach ($this->currentInbox->id() as $inboxId) {
            return $this->picturesFor($actor, $inboxId, $request);
        }

        return Response::error(__('screenshots.mcp.tools.create.refused.no_chat'));
    }

    /**
     * The pictures kept in the chat, or what stands in the way of them. A call with the same arguments as one that
     * still runs gets the pictures of that one.
     *
     * @param  Actor  $actor
     * @param  string  $inboxId
     * @param  Request  $request
     * @return Response|list<Response>
     *
     * @throws JsonException
     */
    private function picturesFor(Actor $actor, string $inboxId, Request $request): Response|array
    {
        $call = hash('sha256', json_encode($request->all(), JSON_THROW_ON_ERROR));

        foreach ($this->pending->of($actor->actorId()) as [$earlier, $run]) {
            if ($earlier === $call && $this->camera->isKept($run)) {
                return $this->delivered($actor, $inboxId, $run);
            }

            if ($this->camera->isKept($run) && ! $this->camera->isDone($run)) {
                return Response::error(__('screenshots.mcp.tools.create.refused.busy'));
            }

            $this->pending->forget($actor->actorId());
        }

        return $this->started($actor, $inboxId, $call, $request);
    }

    /**
     * Puts a new run on the queue and waits for it.
     *
     * @param  Actor  $actor
     * @param  string  $inboxId
     * @param  string  $call
     * @param  Request  $request
     * @return Response|list<Response>
     *
     * @throws JsonException
     */
    private function started(Actor $actor, string $inboxId, string $call, Request $request): Response|array
    {
        $pages = $this->pagesOf($actor, $request);
        $shots = $this->shotsOf($request, $pages);

        if ($shots === []) {
            return Response::error(__('screenshots.mcp.tools.create.refused.no_page'));
        }

        if (count($shots) > self::PICTURES_LIMIT) {
            return Response::error(__('screenshots.mcp.tools.create.refused.too_many', [
                'count' => count($shots),
                'limit' => self::PICTURES_LIMIT,
            ]));
        }

        foreach ($this->browser->installedId() as $imageId) {
            $run = $this->camera->prepare($shots);

            if (! $this->pending->claim($actor->actorId(), $call, $run)) {
                return Response::error(__('screenshots.mcp.tools.create.refused.busy'));
            }

            $names = array_map(static fn (Shot $shot): string => $shot->name, $shots);
            $actorId = $this->owner->idOf($actor);
            $command = new TakeScreenshotsCommand($run, $names, $imageId, $actorId, $shots[0]->networkOf);

            $this->commands->dispatch($command);

            return $this->delivered($actor, $inboxId, $run);
        }

        $this->commands->dispatch(new RequestBrowserCommand($inboxId));

        return Response::error(__('screenshots.mcp.tools.create.refused.not_installed'));
    }

    /**
     * The pictures of the run, waited for a while; else that the next call gives them.
     *
     * @param  Actor  $actor
     * @param  string  $inboxId
     * @param  string  $run
     * @return Response|list<Response>
     *
     * @throws JsonException
     */
    private function delivered(Actor $actor, string $inboxId, string $run): Response|array
    {
        if (! $this->camera->isDone($run)) {
            $signal = TakeScreenshots::signalOf($run);

            $this->waiting->run(fn () => $this->signals->wait($signal, self::WAIT_SECONDS));
        }

        if (! $this->camera->isDone($run)) {
            return Response::text(__('screenshots.mcp.tools.create.still_running'));
        }

        $pictures = $this->camera->collect($run);

        $this->pending->forget($actor->actorId());

        return $this->answerOf($inboxId, $pictures);
    }

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $fields = [];

        foreach ($this->sources() as $source) {
            $fields = [...$fields, ...$source->fields($schema)];
        }

        return [
            ...$fields,
            'widths' => $schema->array()->items($schema->string()->enum(['wide', 'phone']))
                ->description(__('screenshots.mcp.tools.create.widths.description')),
            'themes' => $schema->array()->items($schema->string()->enum(['light', 'dark']))
                ->description(__('screenshots.mcp.tools.create.themes.description')),
            'element' => $schema->string()->description(__('screenshots.mcp.tools.create.element.description')),
        ];
    }

    /**
     * Where pages come from, of the domains that are on.
     *
     * @return iterable<PageSource>
     */
    private function sources(): iterable
    {
        return $this->journal->extensions()->implementing(PageSource::class)->make();
    }

    /**
     * The pages of the first source the arguments name.
     *
     * @param  Actor  $actor
     * @param  Request  $request
     * @return list<Page>
     */
    private function pagesOf(Actor $actor, Request $request): array
    {
        foreach ($this->sources() as $source) {
            $pages = $source->pagesOf($actor, $request);

            if ($pages !== []) {
                return $pages;
            }
        }

        return [];
    }

    /**
     * Each page in each width and theme that is asked for.
     *
     * @param  Request  $request
     * @param  list<Page>  $pages
     * @return list<Shot>
     */
    private function shotsOf(Request $request, array $pages): array
    {
        $windows = self::chosen($request->array('widths'), ['wide', 'phone']);
        $themes = self::chosen($request->array('themes'), ['light', 'dark']);
        $element = Option::when($request->filled('element'), fn (): string => $request->string('element')->toString());
        $shots = [];

        foreach ($pages as $page) {
            foreach ($windows as $window) {
                foreach ($themes as $theme) {
                    $shots[] = self::shotOf($page, $window, $theme, $element);
                }
            }
        }

        return $shots;
    }

    /**
     * @param  Page  $page
     * @param  string  $window
     * @param  string  $theme
     * @param  Option<string>  $element
     * @return Shot
     */
    private static function shotOf(Page $page, string $window, string $theme, Option $element = new None()): Shot
    {
        $isPhone = $window === 'phone';

        $width = $isPhone ? self::PHONE_WIDTH : $page->width;
        $height = $isPhone ? self::PHONE_HEIGHT : $page->height;

        return new Shot(
            "{$page->name}-{$window}-{$theme}",
            $page->content,
            $width,
            $height,
            $theme === 'dark',
            $element,
            $page->networkOf,
        );
    }

    /**
     * The choices that were asked for, or the first.
     *
     * @param  array<mixed>  $asked
     * @param  non-empty-list<string>  $choices
     * @return list<string>
     */
    private static function chosen(array $asked, array $choices): array
    {
        $chosen = array_values(array_intersect($choices, $asked));

        if ($chosen === []) {
            return [$choices[0]];
        }

        return $chosen;
    }

    /**
     * What the agent gets: what was kept and what went wrong, and the pictures themselves.
     *
     * @param  string  $inboxId
     * @param  list<Picture>  $pictures
     * @return list<Response>
     *
     * @throws JsonException
     */
    private function answerOf(string $inboxId, array $pictures): array
    {
        $lines = [];
        $images = [];

        foreach ($pictures as $picture) {
            $line = [
                'picture' => $picture->name,
                'problems' => $picture->problems,
                'pageSays' => $picture->pageSays,
            ];

            foreach ($picture->png as $png) {
                $line['upload'] = $this->keep($inboxId, "{$picture->name}.png", $png);

                $images[] = Response::image($png, 'image/png');
            }

            $lines[] = $line;
        }

        return [self::textResponseOf($lines), ...$images];
    }

    /**
     * Keeps the picture as a file of the chat, and gives its id.
     */
    private function keep(string $inboxId, string $name, string $png): string
    {
        $path = storage_path('framework/'.Str::ulid().'.png');

        $this->files->put($path, $png);

        try {
            $file = new UploadedFile($path, Str::slug(Str::beforeLast($name, '.')).'.png', 'image/png', test: true);

            return $this->inboxes->keepUpload($inboxId, $file)->id;
        } finally {
            $this->files->delete($path);
        }
    }
}
