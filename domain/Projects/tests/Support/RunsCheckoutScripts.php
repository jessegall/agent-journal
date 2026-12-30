<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Override;

/**
 * Stands in for the containers of the checkout and transfer images: it runs their real scripts on folders that stand for
 * the volumes and folders they mount.
 */
final class RunsCheckoutScripts implements ShortLivedContainerRunner
{
    private const string TRANSFER_IMAGE = 'journal-file-transfer';

    /**
     * What each container was started for, by its image and mode.
     *
     * @var list<string>
     */
    public array $runs = [];

    public function __construct(private readonly string $root) {}

    /**
     * The folder that stands for the volume or folder of the machine.
     */
    public function folderOf(string $source): string
    {
        $folder = "{$this->root}/".md5($source);

        File::ensureDirectoryExists($folder);

        return $folder;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function run(ShortLivedContainer $container): ContainerResult
    {
        $isTransfer = $container->start->image === self::TRANSFER_IMAGE;
        $folders = [];

        foreach ($container->start->mounts as $mount) {
            $folders[$mount->target] = $this->folderOf($mount->source->get());
        }

        $environment = $isTransfer ? [] : [
            'SOURCE' => '/source',
            'COPY' => '/copy',
            'AGENT_OWNER' => posix_geteuid().':'.posix_getegid(),
        ];

        foreach ($container->start->environment->entries() as $entry) {
            [$name, $value] = explode('=', $entry, 2);
            $environment[$name] = $value;
        }

        $this->runs[] = ($isTransfer ? 'transfer ' : 'checkout ').$environment['MODE'];

        $script = $isTransfer ? 'file-transfer/transfer.sh' : 'checkout/prepare.sh';

        $result = Process::env(array_map(static fn (string $value): string => strtr($value, $folders), $environment))
            ->run(['sh', base_path("domain/Projects/resources/{$script}")]);

        return new ContainerResult(new Some($result->exitCode()), $result->output(), new Some($result->errorOutput()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function probeImage(ContainerStart $start, int $seconds, Closure $receive): Option
    {
        return new None();
    }
}
