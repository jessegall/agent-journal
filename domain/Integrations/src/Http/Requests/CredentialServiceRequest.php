<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Actors\ActorReference;
use Domain\Integrations\Enums\CredentialServiceOperation;
use Domain\Integrations\Enums\GitBodyEncoding;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * One request to the credential service: the operation its path names, and the held credential, token, page or
 * repository that operation reads.
 */
final class CredentialServiceRequest extends FormRequest
{
    /**
     * The most a sent Git body may hold once decoded, as the clone relay allows.
     */
    private const int BODY_BYTE_LIMIT = 8 * 1024 * 1024;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return match ($this->operation()) {
            CredentialServiceOperation::Seal => [
                'token' => [
                    'required',
                    'string',
                    'max:255',
                ],
                'owner' => [
                    'required',
                    'string',
                    'max:128',
                ],
            ],
            CredentialServiceOperation::Erase => $this->heldRules(),
            CredentialServiceOperation::Repositories => [
                ...$this->heldRules(),
                'page' => [
                    'required',
                    'integer',
                    'min:1',
                ],
                'perPage' => [
                    'required',
                    'integer',
                    'min:1',
                    'max:100',
                ],
            ],
            CredentialServiceOperation::VerifyRepository, CredentialServiceOperation::Advertisement => $this->readRules(),
            CredentialServiceOperation::UploadPack => $this->uploadPackRules(),
        };
    }

    public function operation(): CredentialServiceOperation
    {
        return CredentialServiceOperation::from((string) $this->route('operation'));
    }

    /**
     * The reference of the held credential the operation reads.
     */
    public function heldReference(): string
    {
        return $this->string('reference')->toString();
    }

    /**
     * The owner the held credential was sealed for, as text.
     */
    public function heldOwner(): string
    {
        return $this->string('owner')->toString();
    }

    public function token(): string
    {
        return $this->string('token')->toString();
    }

    public function owner(): ActorReference
    {
        return ActorReference::fromText($this->string('owner')->toString());
    }

    public function page(): int
    {
        return $this->integer('page');
    }

    public function perPage(): int
    {
        return $this->integer('perPage');
    }

    public function fullName(): string
    {
        return $this->string('fullName')->toString();
    }

    public function body(): string
    {
        return (string) base64_decode($this->string('body')->toString(), true);
    }

    public function encoding(): GitBodyEncoding
    {
        return GitBodyEncoding::from($this->string('encoding')->toString());
    }

    /**
     * A read of one repository with the held credential.
     *
     * @return array<string, list<string>>
     */
    private function readRules(): array
    {
        $repositoryRules = ['fullName' => [
            'required',
            'string',
            'regex:/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/',
        ]];

        return [
            ...$this->heldRules(),
            ...$repositoryRules,
        ];
    }

    /**
     * A pack read: the repository read with the body Git sent, base64, and how it is encoded.
     *
     * @return array<string, list<mixed>>
     */
    private function uploadPackRules(): array
    {
        $bodyRules = [
            'body' => [
                'required',
                'string',
                'max:'.self::encodedBodyLimit(),
            ],
            'encoding' => [
                'present',
                'nullable',
                Rule::enum(GitBodyEncoding::class),
            ],
        ];

        return [
            ...$this->readRules(),
            ...$bodyRules,
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    private function heldRules(): array
    {
        return [
            'reference' => [
                'required',
                'string',
                'regex:/^k[0-9]+-[0-9a-z]{26}$/',
            ],
            'owner' => [
                'required',
                'string',
                'max:128',
            ],
        ];
    }

    private static function encodedBodyLimit(): int
    {
        return intdiv(self::BODY_BYTE_LIMIT * 4, 3) + 4;
    }
}
