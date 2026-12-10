<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\ConsumeUpload;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Resolvers\TextUploadResolver;

/**
 * Consumes the upload.
 */
final readonly class ConsumeUploadHandler extends DocumentCommandHandler
{
    /**
     * @param  TextUploadResolver<TextUpload>  $upload
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private TextUploadResolver $upload,

    ) {}

    public function handle(ConsumeUploadCommand $command): void
    {
        $upload = $this->upload->resolve();

        $upload->consume($command->type, $upload->body);
    }
}
