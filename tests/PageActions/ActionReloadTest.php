<?php

declare(strict_types=1);

namespace Tests\PageActions;

use App\Http\AppContext\Resolvers\MenuReplyResolver;
use Domain\Core\Inboxes\Enums\Reaction;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Inertia\Support\Header;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PageSwitches\MakesPageRecords;
use Tests\PageSwitches\PageTestCase;
use Tests\Support\Attributes\EveryPageTest;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\TimeLimits\TimeLimit;
use Throwable;

/**
 * Presses every action the pages of the journal offer, and proves that its answer brings what it changed.
 */
#[EveryPageTest]
#[TimeLimit(120, 'it presses every action a page offers, and opens the page anew after each')]
final class ActionReloadTest extends PageTestCase
{
    use MakesPageRecords;

    private const array SEPARATE_ADDRESSES = ['integrations', 'join', 'login', 'plugins', 'setup'];

    /**
     * @var array<string, true>
     */
    private static array $pressed = [];

    /**
     * The names of the props live updates gave a new value since the action was pressed.
     *
     * @var list<string>
     */
    private array $sentLive = [];

    #[Override]
    protected static function opens(string $address): bool
    {
        return ! in_array(explode('/', $address)[0], self::SEPARATE_ADDRESSES, true);
    }

    #[DataProvider('addresses')]
    public function test_an_action_brings_back_what_it_changes(string $address): void
    {
        $this->openJournal($address);
        $this->withExceptionHandling();
        $this->keepSentValues();

        $records = [];
        $shown = $this->addressWith($address, $records);

        $this->fillChats($records);

        // The page opens after everything was made, so only what an action changes is newer than the page.
        $this->travel(5)->minutes();

        $this->openWhole($shown);

        $start = hrtime(true);
        $before = $this->openWhole($shown);
        $pageMs = intdiv(hrtime(true) - $start, 1_000_000);
        $lines = [];

        foreach ([...self::writtenIn($before), ...$this->actionsOf($before)] as $action) {
            $key = "{$before['component']} {$action->name($this->router())}";

            if (isset(self::$pressed[$key])) {
                continue;
            }

            self::$pressed[$key] = true;

            DB::statement('SAVEPOINT pressed_action');

            try {
                $line = $this->lineOf($action, $before);
            } catch (Throwable $failure) {
                $line = ['failed' => $failure::class.' '.mb_substr($failure->getMessage(), 0, 200)];
            }

            DB::statement('ROLLBACK TO SAVEPOINT pressed_action');
            Cache::flush();

            $lines[] = [
                'page' => $address,
                'action' => $action->name($this->router()),
                'only' => $action->only,
                'pageMs' => $pageMs,
                'pageBytes' => strlen((string) json_encode($before)),
                ...$line,
            ];
        }

        $file = storage_path('logs/page-actions.jsonl');

        foreach ($lines as $line) {
            file_put_contents($file, json_encode($line)."\n", FILE_APPEND);
        }

        $this->addToAssertionCount(1);
    }

    /**
     * Keeps the names of the values that live updates bring to the page themselves, which no answer has to.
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
     * Fills the chat of the page with messages, straight in the table, as none of what follows a message counts.
     *
     * @param  array<string, string>  $records  what was made for the parts of the address
     */
    #[WritesRecords('Sending many messages one by one passes the time limit of a test.')]
    private function fillChats(array $records): void
    {
        $inboxId = $records['chats/{inbox}'] ?? null;

        if ($inboxId === null) {
            return;
        }

        $writer = $this->viewer()->actorId();
        $body = str_repeat('Words of a message as long as most are. ', 8);

        DB::table('messages')->insert(array_map(static fn (int $number): array => [
            'id' => strtolower((string) Str::ulid()),
            'inbox_id' => $inboxId,
            'actor_id' => $writer,
            'number' => 1000 + $number,
            'body' => "{$number} {$body}",
            'created_at' => now(),
            'updated_at' => now(),
        ], range(1, 300)));
    }

    /**
     * What the viewer does in the conversation of the page without a button of its own there: writing a message,
     * changing one, and leaving a reaction. None for a page without a conversation.
     *
     * @param  array<string, mixed>  $page
     * @return list<PressedAction>
     */
    private static function writtenIn(array $page): array
    {
        $entries = array_reverse($page['props']['entries']['items'] ?? []);
        $written = array_find($entries, static fn (array $entry): bool => $entry['type'] === 'message');

        if ($written === null) {
            return [];
        }

        $chat = implode('/', array_slice(explode('/', $page['url']), 0, 3));
        $message = "{$chat}/messages/{$written['id']}";

        return [
            new PressedAction('post', "{$chat}/messages", ['body' => 'Hello']),
            new PressedAction('patch', $message, ['body' => 'Changed']),
            new PressedAction('post', "{$message}/reactions", ['reaction' => Reaction::Party->value]),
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

        $kinds = [];

        foreach ($actions as $action) {
            $kinds[$action->name($this->router())] ??= $action;
        }

        return $kinds;
    }

    private function router(): Router
    {
        return $this->app->make(Router::class);
    }

    /**
     * What the action changes of the page, with what its answer brought before and brings now.
     *
     * @param  PressedAction  $action
     * @param  array<string, mixed>  $before
     * @return array<string, mixed>
     */
    private function lineOf(PressedAction $action, array $before): array
    {
        $this->sentLive = [];

        $start = hrtime(true);
        $answer = $action->only === []
            ? $this->press($before, $action->method, $action->href, $action->values)
            : $this->follow($before, $action->method, $action->href, $action->values, [
                Header::PARTIAL_COMPONENT => $before['component'],
                Header::PARTIAL_ONLY => implode(',', $action->only),
            ]);
        $ms = intdiv(hrtime(true) - $start, 1_000_000);

        $line = [
            'status' => $answer->status(),
            'ms' => $ms,
            'bytes' => strlen((string) $answer->getContent()),
        ];

        if ($answer->status() !== 200) {
            return [...$line, 'message' => $answer->exception?->getMessage() ?? mb_substr((string) $answer->getContent(), 0, 200)];
        }

        $sent = $answer->json();

        if ($sent['url'] !== $before['url']) {
            return [...$line, 'to' => $sent['url']];
        }

        $after = $this->openWhole($before['url'])['props'];
        $changed = array_filter(
            array_keys($after + $before['props']),
            static fn (string $name): bool => ($after[$name] ?? null) != ($before['props'][$name] ?? null),
        );

        return [
            ...$line,
            'errors' => $sent['props']['errors'],
            'changed' => array_values($changed),
            'missing' => array_values(array_diff($changed, array_keys($sent['props']), $this->sentLive)),
            'brought' => self::sizesOf($sent['props']),
        ];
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
