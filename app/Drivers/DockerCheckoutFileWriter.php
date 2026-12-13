<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Dtos\CheckoutFileOutput;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Dtos\Mount;
use App\Engine\Projects\Contracts\CheckoutFileWriter;
use App\Engine\Projects\Dtos\WorkingFolder;
use App\Engine\Projects\Exceptions\CheckoutFileRefused;
use App\Engine\Projects\WorkingFolderReader;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Override;

/**
 * Replaces one file of an agent's folder in a short-lived container, as the agent's user, from a text the journal hands
 * it in a folder of its own.
 */
final readonly class DockerCheckoutFileWriter implements CheckoutFileWriter
{
    private const string INCOMING_FOLDER = '/incoming';

    public function __construct(
        private CheckoutFileRunner $runner,
        private WorkingFolderReader $folders,
        private Filesystem $files,
        #[Config('journal.accounts.driver_stdio_root')]
        private string $sharedRoot,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function replace(Actor $actor, string $path, string $seenHash, string $text): void
    {
        $folder = $this->folders->readableFolderOf($actor)->getOrThrow(CheckoutFileRefused::noFolder());
        $incoming = $this->incomingFolderWith($text);

        try {
            $output = $this->replaceIn($folder, $incoming, $path, $seenHash);
        } finally {
            $this->files->deleteDirectory($incoming);
        }

        $output->assertWritten($path);
    }

    /**
     * A new folder of its own that holds the text, which the container sees read only.
     */
    private function incomingFolderWith(string $text): string
    {
        $incoming = "{$this->sharedRoot}/checkout-files/".Str::lower((string) Str::ulid());

        $this->files->ensureDirectoryExists($incoming);

        $this->files->put("{$incoming}/text", $text);

        return $incoming;
    }

    /**
     * What the script printed replacing the file with the incoming text, seeing the agent's folder writable.
     */
    private function replaceIn(
        WorkingFolder $folder,
        string $incoming,
        string $path,
        string $seenHash,
    ): CheckoutFileOutput {
        return $this->runner->run([
            ...$folder->mountsAt(CheckoutFileRunner::CHECKOUT_FOLDER),
            Mount::readOnly($incoming, self::INCOMING_FOLDER),
        ], [
            'MODE' => 'replace',
            'FILE' => $path,
            'SEEN_HASH' => $seenHash,
            'INCOMING' => self::INCOMING_FOLDER.'/text',
        ]);
    }
}
