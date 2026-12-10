<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

/**
 * The fixed operations the credential service answers, each at its own path; there is no operation that gives a
 * credential back.
 *
 * @deprecated
 */
enum CredentialServiceOperation: string
{
    case Seal = 'seal';
    case Erase = 'erase';
    case Repositories = 'repositories';
    case VerifyRepository = 'verify-repository';
    case Advertisement = 'advertisement';
    case UploadPack = 'upload-pack';

    /**
     * The path the operation is posted to on the service's socket.
     */
    public function path(): string
    {
        return "credentials/{$this->value}";
    }
}
