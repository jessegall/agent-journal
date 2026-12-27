<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Engine\Files\FileSizeLimit;
use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Override;

/**
 * A message written in a chat.
 */
#[Scoped]
final class WriteChatMessageRequest extends ChatRequest
{
    use ParsesOptionalInput;

    /**
     * The rules of the message: a body, which may be left out when files come with it, and the files.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'body' => ['required_without:files', 'nullable', 'string'],
            'repliesToMessageId' => ['nullable', 'string', 'size:26'],
            'key' => ['nullable', 'string', 'max:64'],
            'revision' => ['nullable', 'integer', 'min:0'],
            'files' => ['array', 'max:10'],
            'files.*' => ['file', FileSizeLimit::RULE],
        ];
    }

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

    /**
     * The name the browser gave the message, the same each time it sends it; none for a message without one.
     *
     * @return Option<string>
     */
    public function sendKey(): Option
    {
        return $this->optionalString('key');
    }

    /**
     * Which version of the message this is: each change the browser makes to a message it sends again counts one up.
     */
    public function revision(): int
    {
        return $this->integer('revision');
    }

    /**
     * The text of the message.
     */
    public function body(): string
    {
        return $this->string('body')->toString();
    }

    /**
     * The message the new one answers; none for a message that answers nothing.
     *
     * @return Option<string>
     */
    public function repliesToMessageId(): Option
    {
        return $this->optionalString('repliesToMessageId');
    }

    /**
     * The files given with the message; none for a message without files.
     *
     * @return list<UploadedFile>
     */
    public function files(): array
    {
        $files = Arr::wrap($this->file('files'));

        return array_values($files);
    }

    /**
     * The id of the inbox the message is written in.
     */
    public function inboxId(): string
    {
        return (string) $this->route('inbox');
    }
}
