<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\BeginUpload;

use App\Sessions\Concerns\RecordsSessionOrigins;
use App\Sessions\Contracts\CurrentSession;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Exceptions\UploadLimitReached;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Resolvers\TextUploadResolver;

final readonly class BeginUploadHandler extends DocumentCommandHandler
{
    use RecordsSessionOrigins;

    /**
     * The most uploads a session keeps open at once.
     */
    private const int ACTIVE_UPLOAD_LIMIT = 4;

    public function __construct(private CurrentSession $currentSession) {}

    /**
     * @throws UploadLimitReached
     */
    public function handle(BeginUploadCommand $command): TextUpload
    {
        if (TextUploadResolver::countActive()->locked()->resolve() >= self::ACTIVE_UPLOAD_LIMIT) {
            throw UploadLimitReached::forSession();
        }

        $upload = TextUpload::create($command->type, $command->bytes, $command->digest, $command->owner());

        $this->recordSessionOrigin($upload);

        return $upload;
    }
}
