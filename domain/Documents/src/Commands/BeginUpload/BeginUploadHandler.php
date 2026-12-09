<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\BeginUpload;

use App\Sessions\Concerns\RecordsSessionOrigins;
use App\Sessions\Contracts\CurrentSession;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Exceptions\UploadLimitReached;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Resolvers\TextUploadResolver;
use Illuminate\Database\Eloquent\Collection;

final readonly class BeginUploadHandler extends DocumentCommandHandler
{
    use RecordsSessionOrigins;

    /**
     * The most uploads a session keeps open at once.
     */
    private const int ACTIVE_UPLOAD_LIMIT = 4;

    /**
     * @param  TextUploadResolver<Collection<int, TextUpload>>  $uploads
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock, Scoped(TextUploadResolver::IN_PROGRESS)]
        private TextUploadResolver $uploads,

        // ----------[ Dependencies ]----------

        private CurrentSession $currentSession,

    ) {}

    /**
     * @throws UploadLimitReached
     */
    public function handle(BeginUploadCommand $command): TextUpload
    {
        $uploads = $this->uploads->resolve();

        if ($uploads->count() >= self::ACTIVE_UPLOAD_LIMIT) {
            throw UploadLimitReached::forSession();
        }

        $upload = TextUpload::create($command->type, $command->bytes, $command->digest, $command->owner());

        $this->recordSessionOrigin($upload);

        return $upload;
    }
}
