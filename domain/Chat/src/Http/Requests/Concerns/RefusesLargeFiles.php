<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests\Concerns;

use App\Engine\Files\FileSizeLimit;
use Override;

/**
 * Says why the files sent with a message are refused.
 */
trait RefusesLargeFiles
{
    /**
     * What a file that is too large is refused with, also when it did not come in at all.
     *
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        $tooLarge = __('chat.message_request.file_too_large', ['megabytes' => FileSizeLimit::MEGABYTES]);

        return [
            'files.*.max' => $tooLarge,
            'files.*.uploaded' => $tooLarge,
            'files.max' => __('chat.message_request.too_many_files'),
        ];
    }
}
