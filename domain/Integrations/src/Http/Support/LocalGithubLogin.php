<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Deprecated\Installation\Contracts\AppContext;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\Time\Contracts\ServerClock;
use SensitiveParameter;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * @deprecated
 */
final readonly class LocalGithubLogin
{
    private const string FOLDER = 'storage/installation/github-cli';

    private const int AVAILABILITY_SECONDS = 40;

    public function __construct(
        private FileService $files,
        private AppContext $installation,
        private ServerClock $clock,
    ) {}

    public function isAvailable(): bool
    {
        if ($this->installation->isHosted()) {
            return false;
        }

        $mark = $this->files->readWhenPresent(FilePath::in(RootFolder::Project, self::FOLDER.'/available'));

        return $mark->filter(fn (string $timestamp) => (int) $timestamp + self::AVAILABILITY_SECONDS > $this->clock->now()->getTimestamp())->isDefined();
    }

    public function assertAvailable(): void
    {
        if (! $this->isAvailable()) {
            throw new ServiceUnavailableHttpException(null, 'The local GitHub CLI is not signed in.');
        }
    }

    public function requestConnection(#[SensitiveParameter] string $code): void
    {
        $this->files->write(FilePath::in(RootFolder::Project, self::FOLDER.'/requested'), $code."\n");
    }
}
