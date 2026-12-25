<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What Git does with a repository over HTTP: to fetch from it or to push to it.
 */
enum GitService: string
{
    use ComparesSelf;

    case UploadPack = 'git-upload-pack';
    case ReceivePack = 'git-receive-pack';

    /**
     * What a server calls the list of branches it answers with, by which it is told from a page of a website.
     */
    public function listType(): string
    {
        return "application/x-{$this->value}-advertisement";
    }
}
