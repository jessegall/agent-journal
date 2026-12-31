<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

use App\Engine\DomainSwitches\Models\DomainSwitch;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Dto\ExtensionRelations;
use App\Engine\Extensions\Exceptions\ExtensionYesRefused;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Reading\ExtensionName;
use App\Engine\Records\Models\Link;
use App\Engine\Records\Models\RecordShare;
use App\Engine\Records\Models\RecordTransfer;
use App\Engine\Settings\Models\SettingValue;
use App\Engine\Settings\SettingDeclarationRegistry;
use App\Engine\Setups\Models\SetupRun;
use App\Engine\Setups\SetupRegistry;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\StateTypeRegistry;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Migrations\Migrator;

/**
 * Deletes what an extension that is not installed left in the database. Whatever the running journal declares itself
 * stays, whatever the kept facts of the extension say.
 */
final readonly class ExtensionDataDeleter
{
    public function __construct(
        private DatabaseManager $database,
        private Migrator $migrator,
        private ExtensionDataReader $data,
        private SettingDeclarationRegistry $settings,
        private StateTypeRegistry $states,
        private ExtensionRemovalCheck $check,
    ) {}

    /**
     * Deletes it and gives the types of the records that are gone with it; refused while it is installed, and
     * without a yes to deleting it.
     *
     * @param  Extension  $extension
     * @return list<string>
     */
    public function delete(Extension $extension): array
    {
        $this->check->assertNotInstalled($extension);

        if (! $extension->mayBeDeleted()) {
            throw ExtensionYesRefused::noOpenYes();
        }

        $facts = $this->ownFactsOf($extension);
        $types = $this->typesOf($facts);

        $this->dropRelations($extension);

        $this->forgetMigrations($facts);
        $this->forgetSettings($facts);
        $this->forgetSwitches($extension, $facts);
        $this->forgetSetup($extension);
        $this->forgetStates($facts);
        $this->forgetRecordRows($types);
        $this->forgetFailedJobs($extension);

        return $types;
    }

    /**
     * Its facts without what another extension declares too, also one that is switched off in this program.
     */
    private function ownFactsOf(Extension $extension): ExtensionFacts
    {
        $facts = $extension->installedFacts()->getOrElse(new ExtensionFacts());

        foreach (Extension::query()->whereKeyNot($extension->id)->get(['id', 'facts']) as $other) {
            foreach ($other->installedFacts() as $theirs) {
                $facts = $facts->without($theirs);
            }
        }

        return $facts;
    }

    /**
     * Drops the tables and sequences the extension has in the database.
     */
    private function dropRelations(Extension $extension): void
    {
        $relations = $this->data->relationsOf([$extension])[$extension->id] ?? new ExtensionRelations();

        $connection = $this->database->connection();

        foreach ([
            'TABLE' => $relations->tables,
            'SEQUENCE IF EXISTS' => $relations->sequences,
        ] as $type => $names) {
            if ($names === []) {
                continue;
            }

            $list = implode(', ', array_map(static fn (string $name): string => "public.\"{$name}\"", $names));

            // Never with CASCADE: what leans on one of these is not the extension's to lose.
            $connection->statement("DROP {$type} {$list}");
        }
    }

    /**
     * Removes the rows of the extension's own migrations.
     */
    private function forgetMigrations(ExtensionFacts $facts): void
    {
        $folders = [database_path('migrations'), ...$this->migrator->paths()];
        $ours = array_keys($this->migrator->getMigrationFiles($folders));
        $names = array_values(array_diff($facts->migrations, $ours));

        $this->database->connection()->table('migrations')->whereIn('migration', $names)->delete();
    }

    /**
     * Removes the settings the extension declared.
     */
    private function forgetSettings(ExtensionFacts $facts): void
    {
        $keys = array_values(array_filter(
            $facts->settings,
            fn (string $key): bool => $this->settings->find($key)->isEmpty(),
        ));

        SettingValue::query()->whereIn('key', $keys)->delete();
    }

    /**
     * Forgets the switch of each domain it declared, and of the one it had before it was split.
     */
    private function forgetSwitches(Extension $extension, ExtensionFacts $facts): void
    {
        foreach (ExtensionName::of($extension->package) as $name) {
            $domains = [...$facts->domains, $name->domainClass()];

            DomainSwitch::query()->forDomains($domains)->delete();
        }
    }

    /**
     * Forgets how far its users came through its setup, whose key is that of the extension.
     */
    private function forgetSetup(Extension $extension): void
    {
        if (in_array($extension->key, SetupRegistry::OWN_KEYS, true)) {
            return;
        }

        SetupRun::query()->where('setup', $extension->key)->delete();
    }

    /**
     * Removes the states of the extension's types.
     */
    private function forgetStates(ExtensionFacts $facts): void
    {
        $names = array_values(array_filter(
            $facts->states,
            fn (string $name): bool => ! $this->states->isDeclared($name),
        ));

        ActorFrame::query()->whereIn('type', $names)->delete();
    }

    /**
     * @param  list<string>  $types
     */
    private function forgetRecordRows(array $types): void
    {
        if ($types === []) {
            return;
        }

        Link::query()->whereIn('source_type', $types)->orWhereIn('target_type', $types)->delete();
        RecordShare::query()->whereIn('record_type', $types)->delete();
        RecordTransfer::query()->whereIn('record_type', $types)->delete();
    }

    /**
     * Removes the failed jobs of the extension.
     */
    private function forgetFailedJobs(Extension $extension): void
    {
        foreach (ExtensionName::of($extension->package) as $name) {
            foreach ($name->namespaces() as $each) {
                // The payload is JSON, so each backslash of the namespace stands there twice.
                $namespace = trim((string) json_encode($each), '"');

                $this->database->connection()->table('failed_jobs')
                    ->whereRaw('strpos(payload, ?) > 0', ["\"displayName\":\"{$namespace}"])
                    ->delete();
            }
        }
    }

    /**
     * The record types of the extension that no part of the running journal has.
     *
     * @param  ExtensionFacts  $facts
     * @return list<string>
     */
    private function typesOf(ExtensionFacts $facts): array
    {
        return array_values(array_filter(
            $facts->recordTypes,
            static fn (string $type): bool => Relation::getMorphedModel($type) === null,
        ));
    }
}
