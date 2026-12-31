<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Reflection\Reflector;
use App\Http\Actions\PageCommandAccess;
use App\Http\Actions\ReaderActionAddress;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Routing\Router;
use Illuminate\Support\Str;
use Symfony\Component\Finder\Finder;
use Tests\Support\Attributes\TestSubject;
use Tests\Fixtures\KeptAgents\KeptAgentGuard;
use Tests\Fixtures\KeptAgents\KeptAgentsDomain;
use Tests\Support\EngineTestCase;

#[TestSubject(PageCommandAccess::class)]
final class PageCommandAccessTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * What makes the address of a command, or the button, form or dialog with it.
     */
    private const string ACTION = 'ReaderActionAddress|PageActionData|CreationFormData|EditorCommandSet'
        .'|deleteThrough|withDelete';

    public function test_a_policy_or_a_guard_decides_about_every_command_a_page_runs_on_records(): void
    {
        $access = $this->app->make(PageCommandAccess::class);

        $undecided = array_filter(
            $this->pageCommands(),
            static fn (PageAccess $who, string $command): bool => $who === PageAccess::Records
                && ! $access->isDecided($command),
            ARRAY_FILTER_USE_BOTH,
        );

        $this->assertSame([], array_keys($undecided), 'Name the policy with #[Policy], or who may with PageAccess.');
    }

    public function test_a_command_open_to_every_user_names_no_record_with_a_policy(): void
    {
        $open = [];

        foreach ($this->pageCommands() as $command => $who) {
            if ($who === PageAccess::Everyone) {
                $open = [...$open, ...$this->decidedRecordsOf($command)];
            }
        }

        $this->assertSame([], $open, 'Name the policy of the record on the command with #[Policy].');
    }

    public function test_a_command_only_the_journal_dispatches_is_not_for_pages(): void
    {
        $commands = array_keys($this->pageCommands());

        $both = array_filter(
            $commands,
            static fn (string $command): bool => Reflector::of($command)->hasAttribute(InternalCommand::class),
        );

        $this->assertSame([], $both);
    }

    public function test_every_command_behind_a_button_or_form_is_for_pages(): void
    {
        $known = [];

        foreach ($this->app->make(Journal::class)->commands()->names() as $command) {
            if (! Reflector::of($command)->hasAttribute(InternalCommand::class)) {
                $known[class_basename($command)] = $command;
            }
        }

        $routes = array_map(
            static fn ($route): string => $route->uri(),
            $this->app->make(Router::class)->getRoutes()->getRoutes(),
        );

        $withOwnRoute = array_filter(
            array_keys($known),
            static fn (string $name): bool => array_any(
                $routes,
                static fn (string $uri): bool => str_contains("{$uri}/", "actions/{$name}/"),
            ),
        );

        $open = array_map(class_basename(...), array_keys($this->pageCommands()));
        $closed = [];
        $pattern = '/(?:'.self::ACTION.')\b[^;]*?\b(\w+Command)::class/s';

        foreach ($this->filesWithActions() as $path => $code) {
            $named = Str::matchAll($pattern, $code);

            foreach ($named->intersect(array_keys($known))->diff($open)->diff($withOwnRoute) as $name) {
                $closed[] = "{$path}: {$name}";
            }
        }

        $this->assertSame([], $closed, 'Mark the command with #[PageCommand].');
    }

    public function test_a_guard_of_another_domain_holds_each_way_a_page_takes_an_agent_or_its_chat_away(): void
    {
        $this->actor();
        $agent = Agent::query()->where('actor_id', $this->agentActor()->actorId())->sole();
        $chat = $this->inboxWith($this->current()->actor());

        config(['journal.domains' => [...config('journal.domains'), KeptAgentsDomain::class]]);

        $this->restartDomains();
        $this->app->forgetInstance(CommandBus::class);

        config([KeptAgentGuard::KEPT => [$agent->id, $chat->id]]);

        $takingAway = [
            ReaderActionAddress::of(ArchiveInboxCommand::class, $chat->id),
            ReaderActionAddress::of(DeleteInboxCommand::class, $chat->id),
            ReaderActionAddress::of(DeleteAgentCommand::class, $agent->id),
        ];

        foreach ($takingAway as $address) {
            $this->withExceptionHandling()->post($address);
        }

        $this->assertDatabaseHas('agents', ['id' => $agent->id]);
        $this->assertFalse(Inbox::query()->findOrFail($chat->id)->is_archived);

        config([KeptAgentGuard::KEPT => []]);

        foreach ($takingAway as $address) {
            $this->post($address)->assertRedirect();
        }

        $this->assertDatabaseMissing('agents', ['id' => $agent->id]);
        $this->assertDatabaseMissing('inboxes', ['id' => $chat->id]);
    }

    /**
     * Every command a page may run by its name, with who may.
     *
     * @return array<class-string<Command>, PageAccess>
     */
    private function pageCommands(): array
    {
        $commands = [];

        foreach ($this->app->make(Journal::class)->commands()->names() as $command) {
            foreach (Reflector::of($command)->findAttribute(PageCommand::class) as $page) {
                $commands[$command] = $page->access;
            }
        }

        return $commands;
    }

    /**
     * The records the command names that have a policy, each as a line.
     *
     * @param  class-string<Command>  $command
     * @return list<string>
     */
    private function decidedRecordsOf(string $command): array
    {
        $gate = $this->app->make(Gate::class);
        $lines = [];

        foreach (Reflector::of($command)->properties() as $property) {
            $marks = [...$property->findAttribute(Target::class), ...$property->findAttribute(Child::class)];

            foreach ($marks as $mark) {
                if ($gate->getPolicyFor($mark->class) !== null) {
                    $lines[] = class_basename($command).': '.class_basename($mark->class);
                }
            }
        }

        return $lines;
    }

    /**
     * The code of every file that makes the address of a command, by its path.
     *
     * @return iterable<string, string>
     */
    private function filesWithActions(): iterable
    {
        $files = Finder::create()
            ->files()
            ->in([base_path('app/Http'), base_path('domain')])
            ->exclude(['tests', 'Commands', 'resources', 'node_modules'])
            ->name('*.php')
            ->contains('/(?:'.self::ACTION.')(?:::|\()/');

        foreach ($files as $path => $file) {
            yield Str::after($path, base_path('/')) => $file->getContents();
        }
    }
}
