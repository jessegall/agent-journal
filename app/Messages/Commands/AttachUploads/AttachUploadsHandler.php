<?php

declare(strict_types=1);

namespace App\Messages\Commands\AttachUploads;

use App\Bus\Contracts\CommandHandler;
use App\Messages\Exceptions\UploadUnavailable;
use App\Messages\Models\Upload;
use App\Resolvers\Messages\UploadResolver;
use App\Support\Resolver\Attributes\Locked;

/**
 * Gives each upload to the message; an upload of another actor, or one a message carries already, is refused.
 */
final readonly class AttachUploadsHandler implements CommandHandler
{
    /**
     * @param  UploadResolver<Upload>  $upload
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private UploadResolver $upload,

    ) {}

    /**
     * @throws UploadUnavailable
     */
    public function handle(AttachUploadsCommand $command): void
    {
        $uploads = $this->upload->unsentAmong($command->uploadIds)->many()->resolve();
        $found = $uploads->map(fn (Upload $upload) => $upload->id);

        foreach (collect($command->uploadIds)->diff($found) as $missing) {
            throw UploadUnavailable::forId($missing);
        }

        foreach ($uploads as $upload) {
            $upload->attachTo($command->messageId);
        }
    }
}
