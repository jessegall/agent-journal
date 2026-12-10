<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Support;

use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Settings\Commands\SetSetting\SetSettingCommand;
use App\Deprecated\Settings\Dtos\SettingReference;
use App\Deprecated\Settings\Dtos\TextSettingValue;
use App\Deprecated\Settings\Setting\SettingRegistry;
use Illuminate\Database\DatabaseManager;
use Illuminate\Http\Client\StrayRequestException;
use Illuminate\Support\Facades\Http;
use Tests\Deprecated\Support\Exceptions\BusUsedInUnitTest;
use Tests\Deprecated\Support\Exceptions\DatabaseUsedWithoutHookDatabase;
use Tests\Deprecated\Support\Exceptions\HttpUsedInUnitTest;
use Tests\Deprecated\TestCase;

/**
 * A unit test stays isolated: a query, a request into the application, a command on the bus and a call out to the
 * network are each refused before they happen.
 */
final class UnitTestGuardsTest extends TestCase
{
    public function test_a_query_is_refused(): void
    {
        $this->assertThrows(
            fn () => $this->app->make(DatabaseManager::class)->select('select 1'),
            DatabaseUsedWithoutHookDatabase::class,
        );
    }

    public function test_a_request_into_the_application_is_refused(): void
    {
        $this->assertThrows(fn () => $this->get('/'), HttpUsedInUnitTest::class);
    }

    public function test_a_command_on_the_bus_is_refused(): void
    {
        $command = new SetSettingCommand(
            new SettingReference(SettingRegistry::CORE, 'display_name'),
            new TextSettingValue('Renamed'),
            0,
        );

        $this->assertThrows(fn () => $this->app->make(CommandBus::class)->run($command), BusUsedInUnitTest::class);
    }

    public function test_a_call_out_to_the_network_is_refused(): void
    {
        $this->assertThrows(fn () => Http::get('https://example.test'), StrayRequestException::class);
    }
}
