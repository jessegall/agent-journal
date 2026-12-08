<?php

declare(strict_types=1);

namespace App\Messages\Commands\AttachUploads;

use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Models\Inbox;
use App\Messages\Exceptions\UploadUnavailable;
use App\Messages\Models\Upload;
use App\Resolvers\Inboxes\InboxResolver;
use App\Resolvers\Messages\UploadResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection;

/**
 * Gives each upload to the message; an upload of another actor, or one a message carries already, is refused.
 */
final readonly class AttachUploadsHandler implements CommandHandler
{
    /**
     * @param  InboxResolver<Inbox>  $inbox
     * @param  UploadResolver<Collection<int, Upload>>  $uploads
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private InboxResolver $inbox,

        #[Many, Lock, Scoped(UploadResolver::UNSENT_AMONG, 'uploadIds')]
        private UploadResolver $uploads,

    ) {}

    /**
     * @throws UploadUnavailable
     */
    public function handle(AttachUploadsCommand $command): void
    {
        $uploads = $this->uploads->resolve();

        $message = $this->inbox->resolve()->getMessage($command->messageId);
        $found = $uploads->map(fn (Upload $upload) => $upload->id);

        foreach (collect($command->uploadIds)->diff($found) as $missing) {
            throw UploadUnavailable::forId($missing);
        }

        foreach ($uploads as $upload) {
            $upload->attachTo($message->id);
        }
    }
}
