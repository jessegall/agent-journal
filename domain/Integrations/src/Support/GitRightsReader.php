<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Dto\GitLogin;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Enums\GitServerReply;
use Domain\Integrations\Enums\GitService;
use Domain\Integrations\Enums\RepositoryRights;
use SensitiveParameter;

/**
 * Reads what a login may do with a repository from what its server lets Git do.
 */
final readonly class GitRightsReader
{
    public function __construct(private GitServerClient $server) {}

    /**
     * What the login may do; none when the server does not show it the repository.
     *
     * @param  RepositoryAddress  $address
     * @param  GitLogin  $login
     * @return Option<RepositoryRights>
     */
    public function rightsOf(RepositoryAddress $address, #[SensitiveParameter] GitLogin $login): Option
    {
        if ($this->server->replyFor($address, GitService::ReceivePack, $login)->is(GitServerReply::Open)) {
            return new Some(RepositoryRights::Write);
        }

        if ($this->server->replyFor($address, GitService::UploadPack, $login)->is(GitServerReply::Open)) {
            return new Some(RepositoryRights::Read);
        }

        return new None();
    }
}
