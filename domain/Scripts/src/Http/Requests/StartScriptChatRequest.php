<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Requests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Files\FileSizeLimit;
use Domain\Chat\ChatDomain;
use Domain\Profiles\ProfilesDomain;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Override;

/**
 * The first message of a chat about a script.
 */
#[Scoped]
#[RequiresOptionalDomain(ChatDomain::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final class StartScriptChatRequest extends ScriptRequest
{
    /**
     * The rules the message follows.
     *
     * @return array<string, list<string>>
     */
    #[Override]
    public function rules(): array
    {
        return [
            'body' => ['required', 'string'],
            'files' => ['array', 'max:10'],
            'files.*' => ['file', FileSizeLimit::MAX_RULE],
        ];
    }

    /**
     * The text of the message.
     */
    public function body(): string
    {
        return $this->string('body')->toString();
    }

    /**
     * The files given with the message; none for a message without files.
     *
     * @return list<UploadedFile>
     */
    public function files(): array
    {
        return array_values(Arr::wrap($this->file('files')));
    }
}
