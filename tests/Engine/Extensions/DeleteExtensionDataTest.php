<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\DomainSwitches\Dto\CreateDomainSwitchData;
use App\Engine\DomainSwitches\Models\DomainSwitch;
use App\Engine\Extensions\Commands\DeleteExtensionData\DeleteExtensionDataCommand;
use App\Engine\Extensions\Commands\DeleteKeptData\DeleteKeptDataCommand;
use App\Engine\Extensions\Commands\HandOverExtensionRemoval\HandOverExtensionRemovalCommand;
use App\Engine\Extensions\Commands\KeepExtensionData\KeepExtensionDataCommand;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Exceptions\ExtensionRemovalRefused;
use App\Engine\Extensions\Exceptions\ExtensionYesRefused;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Records\Events\RecordTypesDeleted;
use App\Engine\Settings\Models\SettingValue;
use App\Engine\Setups\Commands\RecordSetupProgress\RecordSetupProgressCommand;
use App\Engine\Setups\Data\RecordSetupProgressData;
use App\Engine\Setups\Enums\SetupRunChange;
use App\Engine\Extensions\Models\PendingExtensionChange;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsRowsOfTables;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(DeleteExtensionDataCommand::class)]
final class DeleteExtensionDataTest extends EngineTestCase
{
    use CountsRowsOfTables;
    use SeedsExtensionData;
    use WritesUpdaterReports;

    #[WritesRecords('rows an installed extension left, which no command makes without its code')]
    public function test_it_deletes_the_tables_and_rows_of_the_extension_and_no_others(): void
    {
        $facts = ExtensionFacts::from([
            'tables' => ['box_things', 'box_things_id_seq', 'setting_values'],
            'migrations' => ['2030_01_01_000000_create_box_things', '2026_12_10_100300_create_setting_values_table'],
            'settings' => ['box.colour'],
            'recordTypes' => ['box_thing'],
        ]);

        $extension = $this->extensionWithData('box', $facts, ['box_things' => 2]);

        $this->tableWithRows('boxes_things', 1);
        DB::table('migrations')->insert([
            'migration' => '2030_01_01_000000_create_box_things',
            'batch' => 1,
        ]);

        DB::table('setting_values')->insert([
            'id' => '01hzzzzzzzzzzzzzzzzzzzzzz1',
            'key' => 'box.colour',
            'value' => '"red"',
        ]);

        $others = DB::table('migrations')->count();

        $this->reportFolder();
        $this->actingOwner();
        $this->dispatch(new KeepExtensionDataCommand($extension->id, CarbonImmutable::now()));

        $before = $this->rowsOfTables();

        $this->deleteKept($extension);

        $after = $this->rowsOfTables();
        // The yes to the deletion takes the one place for a change.
        $gone = ['box_things', 'migrations', 'pending_extension_changes', 'setting_values'];

        $this->assertSame(
            array_intersect_key(array_diff_key($before, array_flip($gone)), $after),
            array_intersect_key(array_diff_key($after, array_flip($gone)), $before),
        );

        $this->assertFalse(Schema::hasTable('box_things'));
        $this->assertTrue(Schema::hasTable('boxes_things'));
        $this->assertTrue(Schema::hasTable('setting_values'));
        $this->assertSame($others - 1, DB::table('migrations')->count());
        $this->assertNull(SettingValue::query()->withKey('box.colour')->first());
        $this->assertFalse($extension->refresh()->hasKeptData());
    }

    #[WritesRecords('a setting of an extension whose code is not here')]
    public function test_what_another_extension_declares_too_stays(): void
    {
        $extension = $this->extensionWithData('box', ExtensionFacts::from(['settings' => ['box.colour', 'crate.size']]), []);

        $this->extensionWithData('crate', ExtensionFacts::from(['settings' => ['crate.size']]), []);

        foreach (['box.colour', 'crate.size'] as $place => $key) {
            DB::table('setting_values')->insert([
                'id' => "01hzzzzzzzzzzzzzzzzzzzzzz{$place}",
                'key' => $key,
                'value' => '"red"',
            ]);
        }

        $this->deleteData($extension);

        $this->assertNull(SettingValue::query()->withKey('box.colour')->first());
        $this->assertNotNull(SettingValue::query()->withKey('crate.size')->first());
    }

    public function test_it_tells_the_other_parts_which_record_types_are_gone(): void
    {
        $extension = $this->extensionWithData('box', ExtensionFacts::from(['recordTypes' => ['box_thing', 'task']]), []);

        $this->recordEvents();

        $this->deleteData($extension);

        $this->assertRaised(RecordTypesDeleted::class);
    }

    #[WritesRecords('switches and failed jobs of domains whose code is gone')]
    public function test_it_forgets_the_switches_and_failed_jobs_of_every_domain_it_declared(): void
    {
        $domains = ['Box\\Shelves\\ShelvesDomain', 'Box\\Loans\\LoansDomain'];

        $extension = $this->extensionWithData('box', ExtensionFacts::from(['domains' => $domains]), []);

        foreach ([...$domains, 'Domain\\Box\\BoxDomain', 'Domain\\Boxes\\BoxesDomain'] as $domain) {
            DomainSwitch::create(new CreateDomainSwitchData($domain));
        }

        foreach (['Box\\Loans\\Jobs\\Lend', 'Domain\\Boxes\\Jobs\\Lend'] as $job) {
            DB::table('failed_jobs')->insert([
                'uuid' => (string) Str::uuid(),
                'connection' => 'redis',
                'queue' => 'default',
                'payload' => json_encode(['displayName' => $job]),
                'exception' => '',
            ]);
        }

        $this->deleteData($extension);

        $this->assertSame(['Domain\\Boxes\\BoxesDomain'], DomainSwitch::query()->pluck('domain')->all());
        $this->assertSame(1, DB::table('failed_jobs')->count());
    }

    public function test_it_forgets_how_far_users_came_through_its_setup(): void
    {
        $extension = $this->extensionWithData('box', ExtensionFacts::from(), []);

        $this->reportFolder();
        $this->actingOwner();

        $this->dispatch(new RecordSetupProgressCommand('box', RecordSetupProgressData::new(SetupRunChange::Skip, 1)));
        $this->dispatch(new RecordSetupProgressCommand('welcome', RecordSetupProgressData::new(SetupRunChange::Skip, 1)));
        $this->dispatch(new KeepExtensionDataCommand($extension->id, CarbonImmutable::now()));

        $this->deleteKept($extension);

        $this->assertDatabaseMissing('setup_runs', ['setup' => 'box']);
        $this->assertDatabaseHas('setup_runs', ['setup' => 'welcome']);
    }

    public function test_data_that_was_deleted_is_not_noted_as_kept_again(): void
    {
        $extension = $this->extensionWithData('box', ExtensionFacts::from(['tables' => ['box_things']]), [
            'box_things' => 1,
        ]);

        $this->deleteData($extension);
        $this->dispatch(new KeepExtensionDataCommand($extension->id, CarbonImmutable::now()));

        $this->assertFalse($extension->refresh()->hasKeptData());
    }

    public function test_data_that_a_yes_has_not_deleted_yet_is_noted_as_kept(): void
    {
        $extension = $this->extensionWithData('box', ExtensionFacts::from(['tables' => ['box_things']]), [
            'box_things' => 1,
        ]);

        $this->reportFolder();
        $this->actingOwner();
        $this->dispatch(new KeepExtensionDataCommand($extension->id, CarbonImmutable::now()));
        $this->dispatch(new DeleteKeptDataCommand($extension->id, false));
        $this->handOverRemoval($extension);
        $this->dispatch(new KeepExtensionDataCommand($extension->id, CarbonImmutable::now()));

        $this->assertTrue($extension->refresh()->hasKeptData());
        $this->assertTrue(Schema::hasTable('box_things'));
    }

    public function test_without_a_yes_nothing_is_deleted(): void
    {
        $extension = $this->extensionWithData('box', ExtensionFacts::from(['tables' => ['box_things']]), [
            'box_things' => 1,
        ]);

        try {
            $this->dispatch(new DeleteExtensionDataCommand($extension->id));

            $this->fail('It deleted without a yes.');
        } catch (ExtensionYesRefused) {
            $this->assertTrue(Schema::hasTable('box_things'));
        }
    }

    public function test_an_installed_extension_keeps_its_data(): void
    {
        $extension = $this->extensionWithData('box', ExtensionFacts::from(['tables' => ['box_things']]), [
            'box_things' => 1,
        ]);

        $this->installsList(['box' => $this->keptVersion('box', digest: 'second')]);

        $this->expectException(ExtensionRemovalRefused::class);

        $this->dispatch(new DeleteExtensionDataCommand($extension->id));
    }

    public function test_a_delete_that_fails_leaves_everything(): void
    {
        $facts = ExtensionFacts::from(['tables' => ['box_things']]);
        $extension = $this->extensionWithData('box', $facts, ['box_things' => 1]);

        DB::statement('CREATE VIEW leans_on_box AS SELECT id FROM box_things');

        try {
            $this->deleteData($extension);

            $this->fail('It dropped a table something leans on.');
        } catch (QueryException) {
            $this->assertTrue($extension->refresh()->hasKeptData());
        }
    }

    /**
     * Says yes to deleting, hands the yes over as the updater does, and deletes.
     */
    private function deleteData(Extension $extension): void
    {
        $this->reportFolder();
        $this->actingOwner();
        $this->dispatch(new KeepExtensionDataCommand($extension->id, CarbonImmutable::now()));
        $this->deleteKept($extension);
    }

    /**
     * Says yes to deleting kept data, hands the yes over and deletes.
     */
    private function deleteKept(Extension $extension): void
    {
        $this->dispatch(new DeleteKeptDataCommand($extension->id, false));
        $this->handOverRemoval($extension);
        $this->dispatch(new DeleteExtensionDataCommand($extension->id));
    }

    /**
     * Has the updater take over the removal that was approved last.
     */
    private function handOverRemoval(Extension $extension): void
    {
        $changeId = PendingExtensionChange::query()->sole()->id;

        $this->dispatch(new HandOverExtensionRemovalCommand($extension->id, $changeId, CarbonImmutable::now()));
    }
}
