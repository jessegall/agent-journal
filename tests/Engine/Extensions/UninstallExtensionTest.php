<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Commands\HandOverExtensionRemoval\HandOverExtensionRemovalCommand;
use App\Engine\Extensions\Commands\InstallExtension\InstallExtensionCommand;
use App\Engine\Extensions\Commands\KeepExtensionData\KeepExtensionDataCommand;
use App\Engine\Extensions\Commands\KeepExtensionTables\KeepExtensionTablesCommand;
use App\Engine\Extensions\Commands\UninstallExtension\UninstallExtensionCommand;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Exceptions\ExtensionRemovalRefused;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\PendingExtensionChange;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Domain\Documents\DocumentsDomain;
use Illuminate\Support\Str;
use Tests\Support\SeedsSharedLinks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(UninstallExtensionCommand::class)]
final class UninstallExtensionTest extends EngineTestCase
{
    use SeedsExtensions;
    use SeedsSharedLinks;
    use WritesUpdaterReports;

    private const string MIGRATION = '2030_01_01_000000_create_boxlabels_labels';

    public function test_it_keeps_the_yes_and_asks_the_updater_to_keep_the_data(): void
    {
        $this->reportFolder();

        $owner = $this->actingOwner();
        $version = $this->keptVersion('box-labels');

        $this->installsList(['box-labels' => $version]);

        $extension = Extension::query()->sole();

        $this->dispatch(new UninstallExtensionCommand($extension->id, false, true));

        $this->assertSame($owner->actorId(), $extension->refresh()->removal_approved_by_actor_id);

        $this->assertSame(
            "uninstall-keep {$extension->id} ".PendingExtensionChange::query()->sole()->id,
            trim(File::get(config('journal.updates.folder').'/requests/extension-request')),
        );
    }

    public function test_the_public_links_to_records_of_the_extension_end_with_it(): void
    {
        $this->reportFolder();
        $this->actingOwner();
        $this->installsList(['box-labels' => $this->keptVersion('box-labels')], domains: [
            'box-labels' => [DocumentsDomain::class],
        ]);
        $seeded = $this->seededLink((string) Str::ulid());

        $this->dispatch(new UninstallExtensionCommand(Extension::query()->sole()->id, false, true));

        $this->assertLinkEnded($seeded['link'], 'switched_off');
    }

    #[WritesRecords('rows the extension wrote, which no command makes without its code')]
    public function test_data_kept_by_an_uninstall_is_all_there_after_installing_again(): void
    {
        $this->reportFolder();

        $this->actingOwner();

        $migrations = $this->migrationFolder();
        $facts = ExtensionFacts::from([
            'tables' => ['boxlabels_labels'],
            'migrations' => [self::MIGRATION],
        ]);
        $version = $this->keptVersion('box-labels', $facts);

        $this->migrate($migrations);

        DB::table('boxlabels_labels')->insert([['name' => 'Screws'], ['name' => 'Nails']]);

        $this->installsList(['box-labels' => $version]);

        $extension = Extension::query()->sole()->keepInstalled($facts);
        $written = DB::table('boxlabels_labels')->orderBy('id')->get()->all();

        $this->dispatch(new UninstallExtensionCommand($extension->id, false, true));
        $this->dispatch(new HandOverExtensionRemovalCommand($extension->id, PendingExtensionChange::query()->sole()->id, CarbonImmutable::now()));

        $this->installsList([]);

        $this->dispatch(new KeepExtensionDataCommand($extension->id, CarbonImmutable::now()));

        $this->dispatch(new InstallExtensionCommand($version->id));

        $this->migrate($migrations);
        $this->dispatch(new KeepExtensionTablesCommand($version->id, ['boxlabels_labels']));

        $this->assertEquals($written, DB::table('boxlabels_labels')->orderBy('id')->get()->all());
        $this->assertNull($extension->refresh()->data_kept_at);
        $this->assertSame(1, DB::table('migrations')->where('migration', self::MIGRATION)->count());
    }

    public function test_one_that_another_needs_stays(): void
    {
        $this->reportFolder();

        $this->actingOwner();

        $needed = $this->keptVersion('box-labels');
        $facts = ExtensionFacts::from(['requiredDomains' => ['Domain\\BoxLabels\\BoxLabelsDomain']]);
        $needer = $this->keptVersion('label-printer', $facts);

        Extension::query()->forPackage('acme/label-printer')->firstOrFail()->keepInstalled($facts);

        $this->installsList([
            'box-labels' => $needed,
            'label-printer' => $needer,
        ]);

        $extension = Extension::query()->forPackage('acme/box-labels')->firstOrFail();

        $this->expectException(ExtensionRemovalRefused::class);

        $this->dispatch(new UninstallExtensionCommand($extension->id, true, true));
    }

    public function test_one_that_is_not_installed_cannot_be_uninstalled(): void
    {
        $this->reportFolder();
        $this->actingOwner();
        $this->keptVersion('box-labels');

        $this->expectException(ExtensionRemovalRefused::class);

        $this->dispatch(new UninstallExtensionCommand(Extension::query()->sole()->id, false, true));
    }

    /**
     * A folder that holds the migration of the extension.
     */
    private function migrationFolder(): string
    {
        $folder = storage_path('framework/testing/'.Str::ulid());

        File::ensureDirectoryExists($folder);

        File::put("{$folder}/".self::MIGRATION.'.php', <<<'PHP'
            <?php

            use Illuminate\Database\Migrations\Migration;
            use Illuminate\Database\Schema\Blueprint;
            use Illuminate\Support\Facades\Schema;

            return new class extends Migration
            {
                public function up(): void
                {
                    Schema::create('boxlabels_labels', static function (Blueprint $table): void {
                        $table->id();
                        $table->string('name');
                    });
                }
            };
            PHP);

        return $folder;
    }

    /**
     * Runs the migrations of the folder that did not run yet.
     */
    private function migrate(string $folder): void
    {
        $this->assertSame(0, Artisan::call('migrate', [
            '--path' => $folder,
            '--realpath' => true,
            '--force' => true,
        ]));
    }
}
