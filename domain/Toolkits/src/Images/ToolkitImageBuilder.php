<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Engine\Docker\Contracts;
use App\Engine\Docker\Dto\DockerImage;
use App\Engine\Docker\ImageSealReader;
use App\Engine\Files\Contracts\TemporaryFolderSource;
use App\Engine\Files\Dto\TemporaryFolder;
use App\Engine\Files\JournalFilesystem;
use App\Engine\Files\RelativePath;
use App\Engine\Sessions\Dto\SourceImage;
use Domain\Toolkits\Dto\StagedFile;
use Domain\Toolkits\Exceptions\ImageContextRefused;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Str;
use Override;

/**
 * The images of a toolkit: one of an install step with the files it copies, and one of an agent with the folders of its
 * steps, each written with its recipe into a build folder named after what it holds.
 */
final readonly class ToolkitImageBuilder implements TemporaryFolderSource
{
    /**
     * A command name an export may have: letters, digits, dots, dashes, pluses and underscores.
     */
    private const string COMMAND_NAME = '/^[A-Za-z0-9][A-Za-z0-9._+-]*$/';

    /**
     * The start of the command names the journal keeps for its own scripts.
     */
    private const string RESERVED_PREFIX = 'journal-';

    /**
     * An absolute path of plain segments.
     */
    private const string ABSOLUTE_PATH = '#^(/[A-Za-z0-9._+-]+)+$#';

    /**
     * The folder of the images that holds the context of each recipe.
     */
    private const string CONTEXTS = 'contexts';

    /**
     * The folder of the images that a context is staged in.
     */
    private const string STAGING = 'staging';

    /**
     * How long, in seconds, a context stays after its last use. Every change of an image makes another one.
     */
    private const int CONTEXT_KEPT_SECONDS = 86_400;

    /**
     * The mode of the private folder files are staged in.
     */
    private const int PRIVATE_FOLDER_MODE = 0700;

    /**
     * The folder in which the protected paths of the provider image are gathered, to be laid down together.
     */
    private const string GATHERED_FOLDER = '/journal-sealed';

    public function __construct(
        private JournalFilesystem $files,
        #[Config('journal.docker.agent_images_root')]
        private string $imagesRoot,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function temporaryFolders(): array
    {
        $contexts = TemporaryFolder::in($this->imagesFolder(self::CONTEXTS));

        return [
            TemporaryFolder::in($this->imagesFolder(self::STAGING)),
            $contexts->keptFor(self::CONTEXT_KEPT_SECONDS)->sinceWritten('Dockerfile'),
        ];
    }

    /**
     * An image of one recipe and the files it copies, written into a context of its own: every file a regular one,
     * staged into a private folder, checked against its digest and its mode, and refused when it leaves the context
     * or is named twice.
     *
     * @param  string  $tag
     * @param  string  $recipe
     * @param  list<StagedFile>  $files
     * @return Contracts\DockerImage
     *
     * @throws ImageContextRefused
     */
    public function installImage(string $tag, string $recipe, array $files): Contracts\DockerImage
    {
        $folder = $this->publishContext($recipe, $files);

        return new DockerImage($tag, "{$folder}/Dockerfile");
    }

    /**
     * An agent image of the provider with each block of Dockerfile lines run as root, the folder of each part copied in,
     * and the named programs of the parts linked into /opt/exports on the PATH; the provider image as it is when there
     * are no lines, no parts and no exports.
     *
     * @param  string  $tag
     * @param  SourceImage  $provider
     * @param  list<SourceImage>  $sources
     * @param  array<string, string>  $exports  each command name with the absolute path of its program
     * @param  list<string>  $baseCommands  the commands the provider image already has
     * @param  list<string>  $lines  the blocks of Dockerfile lines, in the order they run
     * @return Contracts\DockerImage
     *
     * @throws ImageContextRefused
     */
    public function assembledImage(
        string $tag,
        SourceImage $provider,
        array $sources,
        array $exports,
        array $baseCommands,
        array $lines,
    ): Contracts\DockerImage {
        $this->assertExports($sources, $exports, $baseCommands);

        $stageLines = self::stageLinesOf($sources);
        $rootLines = self::rootLinesOf($lines);
        $copyLines = self::copyLinesOf($sources);
        $exportLines = implode(self::exportSteps($exports));

        $recipe = <<<DOCKERFILE
            {$stageLines}FROM {$provider->reference}
            {$rootLines}{$copyLines}{$exportLines}USER agent
            WORKDIR /home/agent

            DOCKERFILE;

        return $this->installImage($tag, $recipe, []);
    }

    /**
     * The built image with the protected paths of the provider image laid over it in one layer, as Docker takes at most
     * 125. A recipe of its own, so nothing in what was built can change how they are laid.
     *
     * @param  string  $tag
     * @param  SourceImage  $provider
     * @param  SourceImage  $built
     * @param  list<string>  $paths
     * @return Contracts\DockerImage
     *
     * @throws ImageContextRefused
     */
    public function sealedImage(
        string $tag,
        SourceImage $provider,
        SourceImage $built,
        array $paths,
    ): Contracts\DockerImage {
        $user = ImageSealReader::AGENT_USER;
        $gathered = self::GATHERED_FOLDER;
        // The cp of the agent image looks for the folders above a path from where it stands, so it starts at the root.
        $named = implode(' ', array_map(ltrim(?, '/'), $paths));

        $recipe = <<<DOCKERFILE
            FROM {$provider->reference} AS journal
            USER root
            RUN mkdir {$gathered} && cd / && cp --archive --parents {$named} {$gathered}/
            FROM {$built->reference}
            USER root
            COPY --from=journal {$gathered}/ /
            USER {$user}
            WORKDIR /home/agent

            DOCKERFILE;

        return $this->installImage($tag, $recipe, []);
    }

    /**
     * The recipe lines that start a stage from each source, named by its position.
     *
     * @param  list<SourceImage>  $sources
     * @return string
     */
    private static function stageLinesOf(array $sources): string
    {
        $lines = [];

        foreach ($sources as $index => $source) {
            $lines[] = "FROM {$source->reference} AS part{$index}\n";
        }

        return implode($lines);
    }

    /**
     * The blocks of Dockerfile lines as recipe lines run as root, each block ending in its line break; none without
     * blocks.
     *
     * @param  list<string>  $lines
     * @return string
     */
    private static function rootLinesOf(array $lines): string
    {
        if ($lines === []) {
            return '';
        }

        $blocks = array_map(static fn (string $block): string => rtrim($block)."\n", $lines);

        return "USER root\n".implode($blocks);
    }

    /**
     * The recipe lines that copy the folder of each source out of its stage.
     *
     * @param  list<SourceImage>  $sources
     * @return string
     */
    private static function copyLinesOf(array $sources): string
    {
        $lines = [];

        foreach ($sources as $index => $source) {
            $lines[] = "COPY --from=part{$index} {$source->folder}/ {$source->folder}/\n";
        }

        return implode($lines);
    }

    /**
     * The recipe lines, each ending in its line break, that link every exported program into /opt/exports, one step as each costs a container, and put
     * that folder last on the PATH; none without exports.
     *
     * @param  array<string, string>  $exports
     * @return list<string>
     */
    private static function exportSteps(array $exports): array
    {
        if ($exports === []) {
            return [];
        }

        ksort($exports);

        $steps = ['mkdir -p /opt/exports'];

        foreach ($exports as $alias => $absolute) {
            $steps[] = "ln -s {$absolute} /opt/exports/{$alias}";
        }

        $links = implode(" \\\n && ", $steps);

        return ["USER root\n", "RUN {$links}\n", "ENV PATH=\$PATH:/opt/exports\n"];
    }

    /**
     * Refuses an export that is no plain name, that the journal keeps, that the base image or another export already
     * has, or whose program does not lie inside a copied part.
     *
     * @param  list<SourceImage>  $sources
     * @param  array<string, string>  $exports
     * @param  list<string>  $baseCommands
     * @return void
     *
     * @throws ImageContextRefused
     */
    private function assertExports(array $sources, array $exports, array $baseCommands): void
    {
        $seen = [];

        foreach ($exports as $alias => $absolute) {
            $alias = (string) $alias;

            $isPlainName = preg_match(self::COMMAND_NAME, $alias) === 1 && ! str_starts_with(
                $alias,
                self::RESERVED_PREFIX,
            );

            if (! $isPlainName) {
                throw ImageContextRefused::exportName($alias);
            }

            $name = strtolower($alias);

            if (in_array($alias, $baseCommands, true) || isset($seen[$name])) {
                throw ImageContextRefused::exportTaken($alias);
            }

            $seen[$name] = true;

            if (! self::liesInSource($sources, $absolute)) {
                throw ImageContextRefused::exportOutside($alias, $absolute);
            }
        }
    }

    /**
     * Whether the path names a program inside the folder of one of the parts, never the folder itself or its bin.
     *
     * @param  list<SourceImage>  $sources
     * @param  string  $path
     * @return bool
     */
    private static function liesInSource(array $sources, string $path): bool
    {
        $isProgramPath = preg_match(self::ABSOLUTE_PATH, $path) === 1
            && ! str_contains("{$path}/", '/../')
            && ! str_ends_with($path, '/bin');

        if (! $isProgramPath) {
            return false;
        }

        return array_any(
            $sources,
            static fn (SourceImage $source): bool => str_starts_with($path, "{$source->folder}/"),
        );
    }

    /**
     * Writes the recipe and the files into the context folder named after them, staging them in a private folder that
     * is removed whatever happens; a context written before is used as it is, and marked as used now.
     *
     * @param  string  $recipe
     * @param  list<StagedFile>  $files
     * @return string
     *
     * @throws ImageContextRefused
     */
    private function publishContext(string $recipe, array $files): string
    {
        $this->assertDestinations($files);

        $folder = $this->imagesFolder(self::CONTEXTS.'/'.self::contextDigestOf($recipe, $files));

        if ($this->files->exists("{$folder}/Dockerfile")) {
            $this->files->touch("{$folder}/Dockerfile");

            return $folder;
        }

        $staging = $this->imagesFolder(self::STAGING.'/'.Str::ulid());

        try {
            $this->files->ensureDirectoryExists($staging, self::PRIVATE_FOLDER_MODE);

            foreach ($files as $file) {
                $this->stage($file, $staging);
            }

            $this->files->put("{$staging}/Dockerfile", $recipe);
            $this->files->ensureDirectoryExists(dirname($folder));
            $this->files->moveDirectory($staging, $folder);
        } finally {
            $this->files->deleteDirectory($staging);
        }

        return $folder;
    }

    /**
     * Copies one regular file into the staging folder with its mode, and refuses it when its bytes or its mode are
     * not what was expected.
     *
     * @param  StagedFile  $file
     * @param  string  $staging
     *
     * @throws ImageContextRefused
     */
    private function stage(StagedFile $file, string $staging): void
    {
        if ($this->files->type($file->source) !== 'file') {
            throw ImageContextRefused::notRegular($file->source);
        }

        if (! in_array($file->mode, StagedFile::MODES, true)) {
            throw ImageContextRefused::mode($file->destination, $file->mode);
        }

        $target = "{$staging}/{$file->destination}";

        $this->files->ensureDirectoryExists(dirname($target));
        $this->files->copy($file->source, $target);
        $this->files->chmod($target, (int) octdec($file->mode));

        if (! $this->isIntact($file, $target)) {
            throw ImageContextRefused::changed($file->destination);
        }
    }

    /**
     * Whether the file on the disk is still what was written, with its rights.
     */
    private function isIntact(StagedFile $file, string $target): bool
    {
        return $this->files->hash($target, 'sha256') === $file->digest && $this->files->chmod($target) === $file->mode;
    }

    /**
     * Refuses a destination that is absolute, leaves the context or is named twice.
     *
     * @param  list<StagedFile>  $files
     * @return void
     *
     * @throws ImageContextRefused
     */
    private function assertDestinations(array $files): void
    {
        $seen = [];

        foreach ($files as $file) {
            if (! RelativePath::staysInside($file->destination)) {
                throw ImageContextRefused::escaping($file->destination);
            }

            if (isset($seen[$file->destination]) || $file->destination === 'Dockerfile') {
                throw ImageContextRefused::duplicate($file->destination);
            }

            $seen[$file->destination] = true;
        }
    }

    /**
     * A folder under the one agent images are written in.
     */
    private function imagesFolder(string $path): string
    {
        return "{$this->imagesRoot}/{$path}";
    }

    /**
     * The digest of a context: its recipe and each file by destination, mode and the digest of its bytes.
     *
     * @param  string  $recipe
     * @param  list<StagedFile>  $files
     * @return string
     */
    private static function contextDigestOf(string $recipe, array $files): string
    {
        $lines = ['Dockerfile '.hash('sha256', $recipe)];

        foreach ($files as $file) {
            $lines[] = "{$file->destination} {$file->mode} {$file->digest}";
        }

        sort($lines);

        return hash('sha256', implode("\n", $lines));
    }
}
