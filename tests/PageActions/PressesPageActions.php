<?php

declare(strict_types=1);

namespace Tests\PageActions;

use App\Http\AppContext\Resolvers\MenuReplyResolver;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Inboxes\Enums\Reaction;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\PageSwitches\PageTestCase;

/**
 * Presses every action the pages a test opens offer, and proves that its response brings what it changed and not the
 * whole page. With PAGE_ACTIONS_FILE set it also writes there what each action brought, one line of JSON for each.
 *
 * @phpstan-require-extends PageTestCase
 */
trait PressesPageActions
{
    /**
     * The most bytes one live prop may take that comes back unchanged. One that is not live never does.
     */
    private const int MOST_UNCHANGED_BYTES = 6_600;

    /**
     * The props that may come back bigger than that without a change.
     *
     * @var array<string, string>
     */
    private const array BIG_PROPS = [
        'profile' => 'The editor of a profile is that one value, and a copy of it is made on the same page.',
        'reader' => 'The record the action was pressed on. A change of its account or a comment shows elsewhere in it.',
        'vocabulary' => 'The words a script knows follow the domains that are on, which no event of a script says.',
    ];

    /**
     * The props Inertia puts in every answer, whatever was asked for.
     *
     * @var array<string, string>
     */
    private const array ALWAYS_SENT = [
        'errors' => 'A form reads its refusals from every answer.',
        'chatId' => 'The chat beside a script is checked against its script at every reload.',
    ];

    /**
     * The lists that take in their changes from another prop, which has to come in their place.
     */
    private const array FOLLOWED_LISTS = ['entries' => 'newestEntries'];

    /**
     * The sorts of actions pressed so far, by the address they were pressed on and their name.
     *
     * @var array<string, string>
     */
    private static array $pressed = [];

    /**
     * How many addresses were opened to press their actions.
     */
    private static int $opened = 0;

    /**
     * The names of the props live updates gave a new value since the action was pressed.
     *
     * @var list<string>
     */
    private array $sentLive = [];

    #[DataProvider('addresses')]
    public function test_an_action_brings_back_what_it_changes(string $address): void
    {
        $this->openJournal($address);
        $this->withExceptionHandling();
        $this->keepSentValues();

        $records = [];
        $shown = $this->addressWith($address, $records);
        $chatId = array_find($records, static fn (string $id, string $address): bool => str_ends_with($address, '{inbox}'));

        // A step that is over, or one for who is signed in, shows no page to press on.
        if ($this->get($shown)->isRedirect()) {
            $this->assertTrue(true);

            return;
        }

        if ($chatId !== null) {
            $this->fillChat($chatId);
        }

        // The first visit may still make what a page keeps, such as the place of a tab.
        $this->openWhole($shown);

        $before = $this->openWhole($shown);
        $findings = $this->findingsOfActions($before, $shown, $address, $chatId);

        self::$opened++;

        $this->assertSame([], $findings);
    }

    /**
     * Makes a chat of the page as full as a chat in use; nothing for a test whose chats stay as they are made.
     */
    protected function fillChat(string $chatId): void {}

    /**
     * The names of the actions this test leaves unpressed.
     *
     * @return list<string>
     */
    protected function unpressed(): array
    {
        return UnpressedActionRegistry::ofNoPage();
    }

    /**
     * Presses each action of the page not pressed before, and gives what its response lacked.
     *
     * @param  array<string, mixed>  $before
     * @param  string  $shown
     * @param  string  $address
     * @param  string|null  $chatId
     * @return list<string>
     */
    private function findingsOfActions(array $before, string $shown, string $address, string|null $chatId): array
    {
        $findings = [];

        foreach ([...self::writtenIn($before, $chatId), ...$this->actionsOf($before)] as $action) {
            $name = $action->name($this->router());
            $sort = "{$address} {$name}";

            if (isset(self::$pressed[$sort]) || in_array($name, $this->unpressed(), true) || ! $this->presses($name)) {
                continue;
            }

            self::$pressed[$sort] = $name;

            $found = $this->findingsAfterPressing($action, $before);

            if ($found !== []) {
                // One before it may have left something outside the database, so it is pressed on a page read anew.
                $before = $this->openWhole($shown);
                $found = $this->findingsAfterPressing($action, $before);
            }

            foreach ($found as $finding) {
                $findings[] = "{$name} on {$address}: {$finding}";
            }
        }

        return $findings;
    }

    /**
     * Whether the action with the name is one this test presses.
     */
    protected function presses(string $name): bool
    {
        return true;
    }

    /**
     * Keeps the names of the values that live updates bring to the page themselves, which no response has to.
     */
    private function keepSentValues(): void
    {
        Event::listen('*', function (string $name, array $payload): void {
            $event = $payload[0] ?? null;

            if ($event instanceof ShouldBroadcast) {
                $values = $event->broadcastWith()['__inertia']['props'] ?? [];

                $this->sentLive = [...$this->sentLive, ...array_keys($values)];
            }
        });
    }

    /**
     * What the viewer does in the conversation of the page without a button of its own there: writing a message,
     * changing one, leaving a reaction, and choosing in the chat. None for a page without a conversation.
     *
     * @param  array<string, mixed>  $page
     * @param  string|null  $chatId
     * @return list<PressedAction>
     */
    private static function writtenIn(array $page, string|null $chatId): array
    {
        $entries = array_reverse($page['props']['entries']['items'] ?? []);
        $written = array_find($entries, static fn (array $entry): bool => $entry['type'] === 'message');

        if ($written === null || $chatId === null) {
            return [];
        }

        $chat = "/chats/{$chatId}";
        $message = "{$chat}/messages/{$written['id']}";
        $href = $page['props']['conversation']['changeMessageHref'];
        $only = ['newestEntries'];

        $values = [
            'message' => $written['id'],
            'body' => 'Changed',
        ];

        return [
            new PressedAction('post', "{$chat}/messages", ['body' => 'Hello'], $only),
            new PressedAction('post', $href, $values, $only),
            new PressedAction('post', "{$message}/reactions", ['reaction' => Reaction::Party->value], $only),
            new PressedAction('delete', "{$message}/reactions", ['reaction' => Reaction::Party->value], $only),
            new PressedAction('post', "{$chat}/settings", ['notifiesWhenBehind' => false]),
        ];
    }

    /**
     * @param  array<string, mixed>  $page
     * @return array<string, PressedAction>
     */
    private function actionsOf(array $page): array
    {
        $actions = PageActionReader::actionsIn($page['props']);

        foreach (PageActionReader::menuMarksIn($page['props']) as $mark) {
            $address = $page['url'].'?'.http_build_query([
                MenuReplyResolver::TARGET => $mark,
                MenuReplyResolver::OPENING => 'opening',
            ]);

            $reply = $this->reload($page, 'menuReply', $address)->json('props.menuReply') ?? [];

            $actions = [...PageActionReader::actionsIn($reply), ...$actions];
        }

        $named = [];

        foreach ($actions as $action) {
            $named[$action->name($this->router())] ??= $action;
        }

        return $named;
    }

    /**
     * @return Router
     */
    private function router(): Router
    {
        return $this->app->make(Router::class);
    }

    /**
     * What is wrong with the response to the action, which is undone after it.
     *
     * @param  PressedAction  $action
     * @param  array<string, mixed>  $before
     * @return list<string>
     */
    private function findingsAfterPressing(PressedAction $action, array $before): array
    {
        DB::statement('SAVEPOINT pressed_action');

        $findings = $this->findingsOf($action, $before);

        DB::statement('ROLLBACK TO SAVEPOINT pressed_action');

        Cache::flush();

        return $findings;
    }

    /**
     * What is wrong with the response to the action, each in one line: an error, the whole page, a value that changed and
     * did not come, or a big one that came without a change.
     *
     * @param  PressedAction  $action
     * @param  array<string, mixed>  $before
     * @return list<string>
     */
    private function findingsOf(PressedAction $action, array $before): array
    {
        $this->sentLive = [];

        $response = $this->responseTo($action, $before);

        // Leaving a page that is kept apart, the browser loads the next one whole, which brings back all of it.
        if ($response->status() === 409 && $this->keepsApart($before['url'])) {
            return [];
        }

        if ($response->status() !== 200) {
            return ["fails with {$response->status()} {$response->exception?->getMessage()}"];
        }

        $sent = $response->json();
        $isLeaving = $sent['url'] !== $before['url'];

        if ($isLeaving !== isset($sent['props']['childPage']) && $action->only === []) {
            return ['brings the whole page'];
        }

        $after = $this->openWhole($sent['url']);

        $shown = $isLeaving
            ? self::shownAfter($before, $sent)['props']
            : [...$before['props'], ...$sent['props']];

        $changed = self::differencesBetween($before['props'], $after['props']);

        $this->writeLine($action, $before, $after, $sent, $changed);

        $old = array_diff(self::differencesBetween($shown, $after['props']), $this->sentLive, self::followedIn($sent));

        // An action that names its own props leaves the others to the live updates.
        if ($action->only !== []) {
            $old = array_diff($old, array_keys($before['liveProps'] ?? []));
        }

        $unasked = array_flip([...$changed, ...self::followedIn($sent), ...$action->only]);
        $unchanged = self::sizesOf(array_diff_key($sent['props'], $unasked, self::ALWAYS_SENT, self::BIG_PROPS));
        $live = $before['liveProps'] ?? [];

        $big = array_filter(
            $unchanged,
            static fn (int $size, string $name): bool => ! $isLeaving
                && $size > (isset($live[$name]) ? self::MOST_UNCHANGED_BYTES : 0),
            ARRAY_FILTER_USE_BOTH,
        );

        return [
            ...array_map(static fn (string $name): string => "leaves {$name} old", array_values($old)),
            ...array_map(static fn (string $name): string => "brings {$name} unchanged", array_keys($big)),
        ];
    }

    /**
     * What the server sends back for the action, pressed on the page as it was. A chat says with it up to where it has
     * the messages.
     *
     * @param  PressedAction  $action
     * @param  array<string, mixed>  $before
     * @return TestResponse<Response>
     */
    private function responseTo(PressedAction $action, array $before): TestResponse
    {
        $cursor = $before['props']['entries']['changeCursor'] ?? null;
        // A browser says that a press comes from a page of this address, and some addresses take no other.
        $headers = array_filter([ChatRequest::CHANGE_CURSOR_HEADER => $cursor, 'Sec-Fetch-Site' => 'same-origin']);

        if ($action->only !== []) {
            $this->withHeaders($headers);

            $response = $this->pressFor($before, $action->method, $action->href, $action->values, $action->only);

            $this->flushHeaders();

            return $response;
        }

        return $this->press($before, $action->method, $action->href, $action->values, $headers);
    }

    /**
     * The names of the props that differ between two states of a page. The errors and what is read later say nothing.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return list<string>
     */
    private static function differencesBetween(array $before, array $after): array
    {
        $names = array_filter(
            array_keys($after + $before),
            static fn (string $name): bool => ($after[$name] ?? null) != ($before[$name] ?? null),
        );

        return array_values(array_diff($names, ['errors']));
    }

    /**
     * The lists of the page shown that take in what changed from another prop of the response, with that prop: a page
     * opened whole has nothing in it yet.
     *
     * @param  array<string, mixed>  $sent
     * @return list<string>
     */
    private static function followedIn(array $sent): array
    {
        $followed = array_filter(
            self::FOLLOWED_LISTS,
            static fn (string $changes): bool => array_key_exists($changes, $sent['props']),
        );

        return [...array_keys($followed), ...array_values($followed)];
    }

    /**
     * Writes what the action brought to the file that was asked for, to compare the sizes by.
     *
     * @param  PressedAction  $action
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @param  array<string, mixed>  $sent
     * @param  list<string>  $changed
     */
    private function writeLine(PressedAction $action, array $before, array $after, array $sent, array $changed): void
    {
        $file = getenv('PAGE_ACTIONS_FILE');

        if ($file === false) {
            return;
        }

        file_put_contents($file, json_encode([
            'page' => $before['url'],
            'component' => $before['component'],
            'action' => $action->name($this->router()),
            'to' => $sent['url'] === $before['url'] ? '' : $sent['url'],
            'pageBytes' => strlen((string) json_encode($after)),
            'bytes' => strlen((string) json_encode($sent)),
            'changed' => $changed,
            'errors' => $sent['props']['errors'] ?? [],
            'brought' => self::sizesOf($sent['props']),
        ])."\n", FILE_APPEND);
    }

    /**
     * How many bytes each value takes, the biggest first.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, int>
     */
    private static function sizesOf(array $values): array
    {
        $sizes = array_map(static fn (mixed $value): int => strlen((string) json_encode($value)), $values);

        arsort($sizes);

        return $sizes;
    }
}
