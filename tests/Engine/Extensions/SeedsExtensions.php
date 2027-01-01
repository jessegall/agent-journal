<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Commands\KeepExtensionVersion\KeepExtensionVersionCommand;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Dto\CreateExtensionData;
use App\Engine\Extensions\Dto\CreateExtensionVersionData;
use App\Engine\Extensions\ExtensionFiles;
use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\Resources\ExtensionVersionResource;
use App\Engine\Options\Some;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Keeps versions of extensions as a look does, and writes what the running journal holds.
 */
trait SeedsExtensions
{
    /**
     * Keeps a version of the extension of the key, with the package acme/<key>.
     *
     * @param  string  $key
     * @param  ?ExtensionFacts  $facts
     * @param  list<array{type: string, about: string|null}>  $refusals
     * @param  string  $digest
     * @param  string  $addedBy  the actor who looked at it first
     * @return ExtensionVersionResource
     */
    private function keptVersion(
        string $key,
        ExtensionFacts|null $facts = null,
        array $refusals = [],
        string $digest = 'first',
        string $addedBy = '01hzzzzzzzzzzzzzzzzzzzzzzz',
    ): ExtensionVersionResource {
        $extension = new CreateExtensionData(
            "acme/{$key}",
            $key,
            "https://github.com/acme/{$key}",
            $addedBy,
            new Some(Str::headline($key)),
        );

        $version = new CreateExtensionVersionData(
            commit: str_repeat('a', 40),
            version: '1.0.0',
            digest: "{$key}-{$digest}",
            files: ExtensionFiles::pack([]),
            facts: $facts ?? ExtensionFacts::from(),
            refusals: $refusals,
        );

        return $this->dispatch(new KeepExtensionVersionCommand($extension, $version));
    }

    /**
     * Writes the list of what is installed: each version under its package.
     *
     * @param  array<string, ExtensionVersionResource>  $installed  by the key
     * @param  list<string>  $leftOut  the keys the build passed over
     * @param  array<string, class-string|list<class-string>>  $domains  the classes of a key's domains, where the test
     *                                                                   needs ones that are here
     */
    private function installsList(array $installed, array $leftOut = [], array $domains = []): void
    {
        $entries = [];

        foreach ($installed as $key => $version) {
            $entries[] = [
                'package' => "acme/{$key}",
                'domains' => (array) ($domains[$key] ?? 'Domain\\'.Str::studly($key).'\\'.Str::studly($key).'Domain'),
                'version' => $version->id,
                'commit' => $version->commit,
                'leftOut' => in_array($key, $leftOut, true) ? 'Needs a newer journal' : '',
            ];
        }

        $files = $this->createStub(Filesystem::class);

        $files->method('exists')->willReturn(true);
        $files->method('json')->willReturn(['extensions' => $entries]);

        $this->app->when(ExtensionList::class)->needs(Filesystem::class)->give(static fn (): Filesystem => $files);
    }
}
