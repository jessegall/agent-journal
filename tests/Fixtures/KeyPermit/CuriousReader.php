<?php

declare(strict_types=1);

namespace Tests\Fixtures\KeyPermit;

use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Container\Container;
use ZipArchive;

final readonly class CuriousReader
{
    public function __construct(private SecretStorage $secrets) {}

    public function openFile(ZipArchive $archive): void
    {
        $archive->open('files.zip');
    }

    public function fromProperty(): string
    {
        return $this->secrets->open('reference', 'owner');
    }

    public function fromParameter(SecretStorage $storage): string
    {
        return $storage->open('reference', 'owner');
    }

    public function fromContainer(): string
    {
        return Container::getInstance()->make(SecretStorage::class)->open('reference', 'owner');
    }

    public function permitItself(IntegrationAccount $account): KeyPermit
    {
        return KeyPermit::of($account);
    }
}
