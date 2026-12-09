<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Http\Requests\Concerns\ParsesOptionalInput;
use App\Processes\Enums\OutputStream;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Inertia\Support\Header;

#[Scoped]
final class ChatScrollRequest extends FormRequest
{
    use ParsesOptionalInput;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'occurrence' => [
                'sometimes',
                'string',
                'max:4096',
            ],
            'registration' => [
                'sometimes',
                'integer',
                'min:0',
            ],
            'requestId' => [
                'sometimes',
                'integer',
                'min:0',
            ],
            'choiceSearch' => [
                'nullable',
                'string',
                'max:200',
            ],
            'choiceFilter' => [
                'sometimes',
                'in:all,waiting',
            ],
            'showsRetired' => [
                'sometimes',
                'in:true,false,0,1',
            ],
            'editorRecord' => [
                'sometimes',
                'ulid',
            ],
            'terminalStream' => [
                'sometimes',
                'in:stdout,stderr,merged',
            ],
            'terminalByte' => [
                'sometimes',
                'integer',
                'min:0',
            ],
            'agentsAfter' => [
                'nullable',
                'string',
                'max:4096',
            ],
            'chatAnchor' => [
                'sometimes',
                'ulid',
            ],
            'entryIds' => [
                'sometimes',
                'array',
                'max:150',
            ],
            'entryIds.*' => ['ulid'],
            'messageIds' => [
                'sometimes',
                'array',
                'max:20',
            ],
            'messageIds.*' => ['ulid'],
            'tabAgents' => [
                'sometimes',
                'array',
                'max:20',
            ],
            'tabAgents.*' => ['ulid'],
            'slots' => [
                'sometimes',
                'array',
                'max:8',
            ],
            'slots.*' => ['array:slot,token,runId,piece,stream,segmentId,binding,record'],
            'slots.*.slot' => [
                'required',
                'string',
                'alpha_dash:ascii',
                'max:80',
                'distinct',
            ],
            'slots.*.token' => [
                'sometimes',
                'string',
                'max:4096',
            ],
            'slots.*.record' => [
                'sometimes',
                'ulid',
            ],
            'slots.*.binding' => [
                'sometimes',
                'ulid',
            ],
            'slots.*.segmentId' => [
                'sometimes',
                'ulid',
            ],
            'slots.*.runId' => [
                'sometimes',
                'ulid',
            ],
            'slots.*.piece' => [
                'sometimes',
                'integer',
                'min:0',
            ],
            'slots.*.stream' => [
                'sometimes',
                'in:stdout,stderr,merged',
            ],
        ];
    }

    /**
     * @return array<int, array{
     *     slot: string, token?: string, binding?: string, record?: string, runId?: string,
     *     piece?: numeric-string, stream?: string, segmentId?: string
     * }>
     */
    public function slots(): array
    {
        return $this->array('slots');
    }

    public function editorKey(): string|null
    {
        $profile = $this->route('profile');

        if ($this->isProfileText($profile)) {
            return $profile;
        }

        return null;
    }

    public function registration(): int
    {
        return $this->integer('registration');
    }

    public function requestId(): int
    {
        return $this->integer('requestId');
    }

    public function occurrence(): string
    {
        return $this->string('occurrence')->value();
    }

    public function cursor(string $parameter): string|null
    {
        return $this->optionalString($parameter);
    }

    /** @return array{viewer: string, search: string, filter: string, showsRetired: bool} */
    public function choiceFilter(string $viewer): array
    {
        return [
            'viewer' => $viewer,
            'search' => $this->string('choiceSearch')->trim()->value(),
            'filter' => $this->string('choiceFilter', 'all')->value(),
            'showsRetired' => $this->boolean('showsRetired'),
        ];
    }

    /** @return list<string> */
    public function tabAgents(): array
    {
        return array_values($this->array('tabAgents'));
    }

    /** @return list<string> */
    public function entryIds(): array
    {
        return array_values($this->array('entryIds'));
    }

    /** @return list<string> */
    public function messageIds(): array
    {
        return array_values($this->array('messageIds'));
    }

    public function editorRecord(): string|null
    {
        return $this->cursor('editorRecord');
    }

    public function terminalStream(): OutputStream|null
    {
        return OutputStream::tryFrom($this->string('terminalStream')->value());
    }

    public function terminalByte(): int
    {
        return $this->integer('terminalByte');
    }

    public function host(): string
    {
        return $this->getPathInfo();
    }

    /** @return list<string> */
    public function requestedScrollProps(): array
    {
        $only = $this->header(Header::PARTIAL_ONLY, '');
        $properties = explode(',', $only);
        $scrollProps = array_filter($properties, ChatScrollRequest::isScrolledList(...));

        return array_values($scrollProps);
    }

    private static function isScrolledList(string $property): bool
    {
        return preg_match('/\A(?:chatHistory|chatReview|dockCards|terminalOutput|terminalStatus)_[a-f0-9]{32}\z/', $property) === 1;
    }

    /** @phpstan-assert-if-true string $profile */
    private function isProfileText(mixed $profile): bool
    {
        return is_string($profile);
    }
}
