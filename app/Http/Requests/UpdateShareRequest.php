<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Sharing\Dto\SharedLinkUpdate;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * What a person approves when they show a newer page under the same link.
 */
#[Scoped]
final class UpdateShareRequest extends RecordShareRequest
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'copyId' => ['required', 'ulid'],
            'manifestHash' => ['required', 'string', 'regex:/^[0-9a-f]{64}$/D'],
            'generation' => ['required', 'integer', 'min:1'],
            'operationId' => ['required', 'uuid'],
        ];
    }

    /**
     * What was approved.
     */
    public function update(): SharedLinkUpdate
    {
        return new SharedLinkUpdate(
            $this->string('copyId')->toString(),
            $this->string('manifestHash')->toString(),
            $this->integer('generation'),
            $this->string('operationId')->lower()->toString(),
        );
    }
}
