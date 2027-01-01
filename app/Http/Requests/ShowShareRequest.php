<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request to see the link of a record again.
 */
#[Scoped]
final class ShowShareRequest extends RecordShareRequest
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'generation' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * The generation of the link the person saw.
     */
    public function generation(): int
    {
        return $this->integer('generation');
    }
}
