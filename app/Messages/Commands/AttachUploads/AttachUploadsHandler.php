<?php

declare(strict_types=1);

namespace App\Messages\Commands\AttachUploads;

use App\Bus\Contracts\CommandHandler;
use App\Messages\Exceptions\UploadUnavailable;
use App\Messages\Models\Upload;
use App\Resolvers\Messages\UploadResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Illuminate\Database\Eloquent\Collection;

// ----------[ Scopes ]----------

#[Scoped(Upload::class, new PredicateScope('unsentAmong', new Bind('uploadIds')))]

/**
 * Gives each upload to the message; an upload of another actor, or one a message carries already, is refused.
 */
final readonly class AttachUploadsHandler implements CommandHandler
{
    /**
     * @param  UploadResolver<Collection<int, Upload>>  $uploads
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION), Lock]
        private UploadResolver $uploads,

    ) {}

    /**
     * @throws UploadUnavailable
     */
    public function handle(AttachUploadsCommand $command): void
    {
        $uploads = $this->uploads->resolve();

        $found = $uploads->map(fn (Upload $upload) => $upload->id);

        foreach (collect($command->uploadIds)->diff($found) as $missing) {
            throw UploadUnavailable::forId($missing);
        }

        foreach ($uploads as $upload) {
            $upload->attachTo($command->messageId);
        }
    }
}
