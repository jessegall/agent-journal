<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\BeginUpload;

use App\Bus\Attributes\Atomic;
use App\Sessions\Commands\LinkSessionOrigin\LinkSessionOriginCommand;
use App\Sessions\Contracts\CurrentSession;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Concerns\RecordsSessionOrigins;
use Domain\Documents\Exceptions\UploadLimitReached;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Resolvers\TextUploadResolver;
use Generator;
use Illuminate\Database\Eloquent\Collection;

#[Atomic]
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
     * @return Generator<int, LinkSessionOriginCommand, mixed, TextUpload>
     *
     * @throws UploadLimitReached
     */
    public function handle(BeginUploadCommand $command): Generator
    {
        $uploads = $this->uploads->resolve();

        if ($uploads->count() >= self::ACTIVE_UPLOAD_LIMIT) {
            throw UploadLimitReached::forSession();
        }

        $upload = TextUpload::create($command->type, $command->bytes, $command->digest, $command->owner());

        foreach ($this->sessionOriginLinksOf($upload) as $link) {
            yield $link;
        }

        return $upload;
    }
}
