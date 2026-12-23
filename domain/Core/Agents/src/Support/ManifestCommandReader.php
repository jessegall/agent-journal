<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\ManifestReader;
use Domain\Core\Agents\Manifests\CargoManifestReader;
use Domain\Core\Agents\Manifests\ComposerManifestReader;
use Domain\Core\Agents\Manifests\JustfileReader;
use Domain\Core\Agents\Manifests\MakefileReader;
use Domain\Core\Agents\Manifests\PackageManifestReader;
use Domain\Core\Agents\Manifests\PyprojectReader;

/**
 * Reads the commands a project declares from the manifests it has.
 */
final readonly class ManifestCommandReader
{
    /**
     * A command an agent may be shown: plain words, so no text of a manifest reads as an instruction.
     */
    private const string PLAIN_COMMAND = '/^[\w:.\/@+-]{1,60}( [\w:.\/@+-]{1,60}){0,3}$/D';

    /**
     * The readers, one for each type of manifest.
     *
     * @return list<ManifestReader>
     */
    public static function readers(): array
    {
        return [
            new ComposerManifestReader(),
            new PackageManifestReader(),
            new MakefileReader(),
            new JustfileReader(),
            new PyprojectReader(),
            new CargoManifestReader(),
        ];
    }

    /**
     * The commands of the manifests, each as one runs it in the project.
     *
     * @param  array<string, string>  $manifests  the texts, by the name of the file
     * @return list<string>
     */
    public function commandsIn(array $manifests): array
    {
        $commands = [];

        foreach (self::readers() as $reader) {
            $manifest = Option::fromArraysValue($manifests, $reader->fileName());

            foreach ($manifest as $text) {
                array_push($commands, ...$reader->commandsIn($text));
            }
        }

        $plain = array_filter($commands, self::isPlain(...));

        return array_values(array_unique($plain));
    }

    /**
     * Whether the command is made of plain words only.
     */
    private static function isPlain(string $command): bool
    {
        return preg_match(self::PLAIN_COMMAND, $command) === 1;
    }
}
