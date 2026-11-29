<?php

declare(strict_types=1);

namespace App\Connections;

use App\Connections\Exceptions\InvitationCodeMalformed;
use App\Connections\Exceptions\ReleaseMissing;
use App\Connections\Exceptions\ServerOriginInvalid;
use App\Files\Contracts\Files;
use App\Files\Enums\Place;
use App\Values\FilePath;

/**
 * The shell script an install line pipes into sh: resources/connections/install.sh with this server's canonical origin, the
 * current release, the digest of its second-stage installer and the one-time invitation code filled in.
 */
final readonly class InstallScript
{
    private const string TEMPLATE = 'resources/connections/install.sh';

    private const string SECOND_STAGE = 'scripts/install-relay.sh';

    public function __construct(
        private Files $files,
        private PublishedReleases $releases,
        private ServerOrigin $origin,
    ) {}

    /**
     * @throws InvitationCodeMalformed
     * @throws ReleaseMissing
     * @throws ServerOriginInvalid
     */
    public function render(string $invitationCode): string
    {
        if (preg_match('/\A[A-Za-z0-9_-]+\z/', $invitationCode) !== 1) {
            throw InvitationCodeMalformed::outsideBase64Url();
        }

        $release = $this->releases->current();

        return strtr($this->files->codeFile(FilePath::in(Place::Project, self::TEMPLATE)), [
            '@@ORIGIN@@' => $this->origin->canonical(),
            '@@VERSION@@' => $release->version,
            '@@RELAY_SHA256@@' => $release->sharedDigestOf(self::SECOND_STAGE),
            '@@INVITATION_CODE@@' => $invitationCode,
        ]);
    }
}
