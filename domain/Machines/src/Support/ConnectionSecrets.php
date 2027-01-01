<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use SensitiveParameter;

/**
 * The two secrets by which PHP and the connection service know each other. The app writes them anew at each of its
 * starts, so they are read from their files each time.
 */
final readonly class ConnectionSecrets
{
    public function __construct(
        private Filesystem $files,
        #[Config('journal.connection_service.secrets')]
        private string $folder,
    ) {}

    /**
     * What PHP shows when it asks the service; none until the app wrote it.
     *
     * @return Option<string>
     */
    public function forService(): Option
    {
        return $this->read('to-service');
    }

    /**
     * Whether this is what the service shows when it asks PHP. Nothing matches while there is no secret.
     */
    public function isOfService(#[SensitiveParameter] string $shown): bool
    {
        return $this->read('to-journal')->filter(hash_equals(?, $shown))->isDefined();
    }

    /**
     * The secret in the file of this name.
     *
     * @param  string  $name
     * @return Option<string>
     */
    private function read(string $name): Option
    {
        $path = "{$this->folder}/{$name}";

        return Option::when($this->files->exists($path), fn (): string => trim($this->files->get($path)))
            ->filter(static fn (string $secret): bool => filled($secret));
    }
}
