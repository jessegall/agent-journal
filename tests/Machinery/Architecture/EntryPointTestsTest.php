<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Drivers\Contracts\DriverAdapterRegistry;
use App\Mcp\Support\McpCatalogue;
use App\States\Contracts\StateTypeCatalogue;
use App\Support\CommandRegistry;
use Illuminate\Routing\Router;
use SimpleXMLElement;
use Tests\Architecture\Support\EntryPoints\CommandEntryList;
use Tests\Architecture\Support\EntryPoints\EntryAttributeReader;
use Tests\Architecture\Support\EntryPoints\EntryPoint;
use Tests\Architecture\Support\EntryPoints\EntryTestFault;
use Tests\Architecture\Support\EntryPoints\EntryTestResult;
use Tests\Architecture\Support\EntryPoints\EntryType;
use Tests\Architecture\Support\EntryPoints\HookEntryList;
use Tests\Architecture\Support\EntryPoints\LoaderEntryList;
use Tests\Architecture\Support\EntryPoints\McpToolEntryList;
use Tests\Architecture\Support\EntryPoints\MiddlewareEntryList;
use Tests\Architecture\Support\EntryPoints\NamedEntry;
use Tests\Architecture\Support\EntryPoints\PageRecordingReader;
use Tests\Architecture\Support\EntryPoints\RouteEntryList;
use Tests\Architecture\Support\EntryPoints\StateEntryList;
use Tests\Architecture\Support\MachineryTestScan;
use Tests\Architecture\TestCase;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every way into the journal is read from the booted code and compared with the entries the tests name in their Tests
 * attributes: a test names only existing entries, from its kind's place in a suite's folder, and every entry has one
 * test class. The routes of other controllers are listed here.
 */
#[TimeLimit(seconds: 60, reason: 'It reads the attributes of every test class of core and the domains.')]
final class EntryPointTestsTest extends TestCase
{
    use RefreshHookDatabase;

    /**
     * The routes of controllers outside the journal, such as Fortify's, the MCP server's and the broadcast auth, by
     * method and address.
     */
    private const array VENDOR_ROUTES = [
        'DELETE agent/mcp/boost',
        'DELETE agent/mcp/v1',
        'DELETE user/two-factor-authentication',
        'GET agent/mcp/boost',
        'GET agent/mcp/v1',
        'GET broadcasting/auth',
        'GET storage/{path}',
        'GET up',
        'GET user/confirmed-password-status',
        'GET user/two-factor-qr-code',
        'GET user/two-factor-recovery-codes',
        'GET user/two-factor-secret-key',
        'POST agent/mcp/boost',
        'POST agent/mcp/v1',
        'POST broadcasting/auth',
        'POST login',
        'POST logout',
        'POST two-factor-challenge',
        'POST user/confirm-password',
        'POST user/confirmed-two-factor-authentication',
        'POST user/two-factor-authentication',
        'POST user/two-factor-recovery-codes',
        'PUT storage/{path}',
    ];

    private const string SUITE = 'Entry';

    public function test_every_entry_a_test_names_exists(): void
    {
        $entries = $this->entries();
        $missing = array_filter(
            $this->named(),
            fn (NamedEntry $named) => array_filter($entries, $named->isFor(...)) === [],
        );

        $this->assertNoResults([
            ...array_map(
                fn (NamedEntry $named) => "{$named->file} names the {$named->type->value} {$named->name}, which does "
                    .'not exist: delete the test, or name what it tests.',
                $missing,
            ),
            ...$this->attributes()->unloadable(),
        ]);
    }

    public function test_a_command_state_tool_or_middleware_test_names_one_of_its_type(): void
    {
        $counts = [];

        foreach ($this->named() as $named) {
            if ($named->type->isOnePerTest()) {
                $key = "{$named->file} names more than one {$named->type->value}: give each its own test.";
                $counts[$key] = ($counts[$key] ?? 0) + 1;
            }
        }

        $this->assertNoResults(array_keys(array_filter($counts, fn (int $count) => $count > 1)));
    }

    public function test_no_two_test_classes_name_one_entry(): void
    {
        $this->assertNoResults(self::messagesOf($this->findings()->doubles()));
    }

    public function test_each_test_sits_where_its_types_tests_belong(): void
    {
        $this->assertNoResults(self::messagesOf($this->findings()->misplaced()));
    }

    public function test_every_test_class_is_of_a_type(): void
    {
        $this->assertNoResults(self::messagesOf($this->attributes()->ofNoType()));
    }

    public function test_every_machinery_test_names_the_engine_class_it_proves(): void
    {
        $this->assertNoResults(self::messagesOf(new MachineryTestScan(base_path())->faults()));
    }

    public function test_every_entry_has_a_test_naming_it(): void
    {
        $this->assertNoResults(self::messagesOf($this->findings()->untested()));
    }

    public function test_every_folder_of_entry_tests_is_in_a_test_suite(): void
    {
        $configuration = new SimpleXMLElement((string) file_get_contents(base_path('phpunit.xml')));
        $listed = array_map(
            fn (SimpleXMLElement $folder) => (string) $folder,
            $configuration->xpath('//testsuites/testsuite/directory') ?: [],
        );
        $unlisted = [];

        foreach (EntryType::cases() as $type) {
            $folders = $type->hasDomainFolder()
                ? [
                    "tests/{$type->folder()}",
                    "domain/*/tests/{$type->folder()}",
                ]
                : ["tests/{$type->folder()}"];

            foreach (array_diff($folders, $listed) as $folder) {
                $unlisted[] = "Add {$folder} to the ".self::SUITE.' suite of phpunit.xml.';
            }
        }

        $this->assertNoResults($unlisted);
    }

    public function test_every_recorded_page_request_is_loaded_by_its_route_test(): void
    {
        $recordings = new PageRecordingReader(base_path(), $this->app->make(Router::class));

        $this->assertNoResults($recordings->unloaded($this->named()));
    }

    public function test_every_journal_route_is_named(): void
    {
        $this->assertNoResults(array_map(
            fn (string $route) => "Name the route {$route}.",
            $this->routes()->unnamed(),
        ));
    }

    public function test_every_native_hook_event_has_its_hook_event(): void
    {
        $this->assertNoResults(array_map(
            fn (string $event) => "The protocol and event {$event} has no case: add the case to HookEvent.",
            $this->hooks()->unknownEvents(),
        ));
    }

    public function test_the_routes_of_other_controllers_are_the_listed_ones(): void
    {
        $this->assertSame(self::VENDOR_ROUTES, $this->routes()->vendor());
    }

    /**
     * @return list<EntryPoint>
     */
    private function entries(): array
    {
        return [
            ...new CommandEntryList($this->app->make(CommandRegistry::class))->entries(),
            ...new StateEntryList($this->app->make(StateTypeCatalogue::class))->entries(),
            ...$this->routes()->entries(),
            ...new McpToolEntryList($this->app->make(McpCatalogue::class))->entries(),
            ...$this->hooks()->entries(),
            ...new MiddlewareEntryList($this->app->make(CommandRegistry::class))->entries(),
            ...new LoaderEntryList()->entries(),
        ];
    }

    private function findings(): EntryTestResult
    {
        return new EntryTestResult($this->entries(), $this->named(), $this->attributes()->files());
    }

    /**
     * @return list<NamedEntry>
     */
    private function named(): array
    {
        return $this->attributes()->named();
    }

    private function attributes(): EntryAttributeReader
    {
        return new EntryAttributeReader(base_path());
    }

    /**
     * The hook moments, read from every driver's adapter.
     */
    private function hooks(): HookEntryList
    {
        return new HookEntryList($this->app->make(DriverAdapterRegistry::class));
    }

    private function routes(): RouteEntryList
    {
        return new RouteEntryList($this->app->make(Router::class));
    }

    /**
     * The line the gate shows for each fault.
     *
     * @param  list<EntryTestFault>  $faults
     * @return list<string>
     */
    private static function messagesOf(array $faults): array
    {
        return array_map(fn (EntryTestFault $fault) => $fault->message, $faults);
    }
}
