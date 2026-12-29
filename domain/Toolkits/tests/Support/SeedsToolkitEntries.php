<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use App\Engine\Http\Contracts\DnsHostResolver;
use Domain\Toolkits\Catalogue\EntryReviewer;
use Domain\Toolkits\Catalogue\ToolkitDrafter;
use Domain\Toolkits\Commands\CreateToolkitEntry\CreateToolkitEntryCommand;
use Domain\Toolkits\Commands\ImportToolkitArchive\ImportToolkitArchiveCommand;
use Domain\Toolkits\Data\CreateToolkitEntryData;
use Domain\Toolkits\Data\VerifyToolkitArchiveData;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Resources\ToolkitEntryResource;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Support\NamedHostResolver;

/**
 * Seeds catalogue entries for toolkit tests: kits through their command with the review their author would see, and
 * tools with their install step through a checked release archive, as a user adds them.
 */
trait SeedsToolkitEntries
{
    use VerifiesArchives;

    /**
     * Creates the Search kit: the tool rg through its install step rg-files.
     */
    protected function seedSearch(): ToolkitEntry
    {
        $this->seedTool('rg', ['rg']);

        return $this->createEntry('search', $this->kitValue(['rg@1']));
    }

    /**
     * Creates a local kit through its command, with the fingerprint of its review.
     *
     * @param  string  $key
     * @param  array<string, list<array{key: string, version: int}>>  $value  the kit's tools and includes
     * @return ToolkitEntry
     */
    protected function createEntry(string $key, array $value): ToolkitEntry
    {
        $data = $this->creation($key, $value);

        return $this->entryOf($this->dispatch(new CreateToolkitEntryCommand($data)));
    }

    /**
     * The saved entry a command answered with.
     */
    protected function entryOf(ToolkitEntryResource $resource): ToolkitEntry
    {
        return ToolkitEntry::query()->findOrFail($resource->id);
    }

    /**
     * The creation of a local kit named after the key, with the fingerprint of its review as the catalogue stands now.
     *
     * @param  string  $key
     * @param  array<string, list<array{key: string, version: int}>>  $value  the kit's tools and includes
     * @return CreateToolkitEntryData
     */
    protected function creation(string $key, array $value): CreateToolkitEntryData
    {
        $contents = array_map(self::pinOf(...), [...$value['tools'], ...$value['includes']]);

        $fields = [
            'name' => ucfirst($key),
            'contents' => $contents,
        ];

        $creation = $this->app->make(ToolkitDrafter::class)->creationOf(
            CreateToolkitEntryData::validateAndCreate($fields),
        );

        $review = $this->app->make(EntryReviewer::class)->creation($creation);

        return CreateToolkitEntryData::validateAndCreate([
            ...$fields,
            'preview' => $review->fingerprint,
        ]);
    }

    /**
     * Saves a local tool for each command through a checked release archive of its own, by an actor of its own, and
     * gives back the tool of the first command. The archive's install step is keyed after its name, as name-files.
     *
     * @param  string  $name
     * @param  list<string>  $commands
     * @return ToolkitEntry
     */
    protected function seedTool(string $name, array $commands): ToolkitEntry
    {
        $files = array_fill_keys($commands, $this->program('linux/arm64'));
        $bytes = (string) file_get_contents($this->zipArchiveOf($files));
        $url = 'https://releases.example/'.Str::slug($name).'.zip';

        $this->app->instance(DnsHostResolver::class, new NamedHostResolver(['releases.example' => ['93.184.215.14']]));

        Http::fake([$url => Http::response($bytes)]);

        $sha256 = hash('sha256', $bytes);
        $programs = array_map(self::archivedProgramOf(...), $commands);

        $data = VerifyToolkitArchiveData::new(
            $name,
            $url,
            $sha256,
            'linux/arm64',
            $programs,
        );

        $this->asActor($this->newActor(), fn () => $this->importArchive($data));

        return ToolkitEntry::query()->available()->forType(EntryType::Tool)->withKeys([$commands[0]])->sole();
    }

    /**
     * Has the archive checked and saves it, as the actor acting now.
     */
    private function importArchive(VerifyToolkitArchiveData $data): void
    {
        $archive = $this->checkedArchive($data);

        $this->dispatch(new ImportToolkitArchiveCommand($archive->id));
    }

    /**
     * The program of an archive that is the file of the command's name, checked by its --version.
     *
     * @param  string  $command
     * @return array{member: string, command: string, arguments: string}
     */
    private static function archivedProgramOf(string $command): array
    {
        return [
            'member' => $command,
            'command' => $command,
            'arguments' => '--version',
        ];
    }

    /**
     * The reference written as key@version.
     *
     * @param  array{key: string, version: int}  $reference
     * @return string
     */
    private static function pinOf(array $reference): string
    {
        return "{$reference['key']}@{$reference['version']}";
    }

    /**
     * The value of a kit of the pinned tools and kits.
     *
     * @param  list<string>  $tools
     * @param  list<string>  $includes
     * @return array<string, mixed>
     */
    protected function kitValue(array $tools, array $includes = []): array
    {
        return [
            'tools' => array_map($this->referenceOf(...), $tools),
            'includes' => array_map($this->referenceOf(...), $includes),
        ];
    }

    /**
     * The reference of a pin written as key@version.
     *
     * @param  string  $pin
     * @return array{key: string, version: int}
     */
    private function referenceOf(string $pin): array
    {
        [$key, $version] = explode('@', $pin);

        return [
            'key' => $key,
            'version' => (int) $version,
        ];
    }
}
