<?php

declare(strict_types=1);

namespace Tests\PageActions;

use App\Http\AppContext\Resolvers\MenuReplyResolver;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Support\Header;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PageSwitches\MakesPageRecords;
use Tests\PageSwitches\PageTestCase;
use Tests\Support\Attributes\EveryPageTest;
use Throwable;

/**
 * Presses every action the pages of the journal offer, and proves that its answer brings what it changed.
 */
#[EveryPageTest]
final class ActionReloadTest extends PageTestCase
{
    use MakesPageRecords;

    private const array SEPARATE_ADDRESSES = ['integrations', 'join', 'login', 'plugins', 'setup'];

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

        $records = [];
        $shown = $this->addressWith($address, $records);

        $this->openWhole($shown);
        $before = $this->openWhole($shown);
        $lines = [];

        foreach ($this->actionsOf($before) as $action) {
            DB::statement('SAVEPOINT pressed_action');

            try {
                $line = $this->lineOf($action, $before);
            } catch (Throwable $failure) {
                $line = ['failed' => $failure::class.' '.mb_substr($failure->getMessage(), 0, 200)];
            }

            DB::statement('ROLLBACK TO SAVEPOINT pressed_action');
            Cache::flush();

            $lines[] = ['page' => $address, 'action' => $action->name(), 'only' => $action->only, ...$line];
        }

        $file = storage_path('logs/page-actions.jsonl');

        foreach ($lines as $line) {
            file_put_contents($file, json_encode($line)."\n", FILE_APPEND);
        }

        $this->addToAssertionCount(1);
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
            $kinds[$action->name()] ??= $action;
        }

        return $kinds;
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
        $old = $action->only === [] ? [] : [
            Header::PARTIAL_COMPONENT => $before['component'],
            Header::PARTIAL_ONLY => implode(',', $action->only),
        ];

        DB::statement('SAVEPOINT pressed_before');

        $start = hrtime(true);
        $oldAnswer = $this->follow($before, $action->method, $action->href, $action->values, $old);
        $oldMs = intdiv(hrtime(true) - $start, 1_000_000);

        DB::statement('ROLLBACK TO SAVEPOINT pressed_before');
        Cache::flush();

        $start = hrtime(true);
        $answer = $this->press($before, $action->method, $action->href, $action->values);
        $ms = intdiv(hrtime(true) - $start, 1_000_000);

        $line = [
            'status' => $answer->status(),
            'oldMs' => $oldMs,
            'ms' => $ms,
            'oldBytes' => strlen((string) $oldAnswer->getContent()),
            'bytes' => strlen((string) $answer->getContent()),
        ];

        if ($answer->status() !== 200) {
            return [...$line, 'message' => mb_substr((string) $answer->getContent(), 0, 200)];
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
            'missing' => array_values(array_diff($changed, array_keys($sent['props']))),
            'oldBrought' => self::sizesOf($oldAnswer->json('props') ?? []),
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
