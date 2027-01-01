<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Engine\Files\FileSizeLimit;
use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Closure;
use Domain\Chat\Http\Requests\Concerns\RefusesLargeFiles;
use Domain\Chat\Support\ChatComposerTops;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;

/**
 * A message written in a chat.
 */
#[Scoped]
final class WriteChatMessageRequest extends ChatRequest
{
    use ParsesOptionalInput;
    use RefusesLargeFiles;

    /**
     * The rules of the message: a body, which may be left out when files come with it, and the files.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'body' => ['required_without:files', 'nullable', 'string'],
            'repliesToMessageId' => ['nullable', 'ulid'],
            'key' => ['nullable', 'string', 'max:64'],
            'revision' => ['nullable', 'integer', 'min:0'],
            'files' => ['array', 'max:10'],
            'files.*' => ['file', FileSizeLimit::MAX_RULE],
            'seen' => ['array'],
            'seen.*' => ['string', 'max:64'],
        ];
    }

    /**
     * Refuses the message while something stands above the box that the sender has not seen.
     *
     * @param  ChatComposerTops  $tops
     * @return list<Closure(Validator): void>
     */
    public function after(ChatComposerTops $tops): array
    {
        return [$this->refuseUnseen(?, $tops)];
    }

    /**
     * What the sender saw above the box.
     *
     * @return list<string>
     */
    public function seen(): array
    {
        return array_values(Arr::wrap($this->input('seen')));
    }

    /**
     * Adds what the sender still has to see.
     */
    private function refuseUnseen(Validator $validator, ChatComposerTops $tops): void
    {
        foreach ($tops->refusalsFor($this->inboxId(), $this->seen()) as $refusal) {
            $validator->errors()->add('seen', $refusal);
        }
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
