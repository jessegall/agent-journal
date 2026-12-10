<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests\Scripts;

use App\Deprecated\Http\Requests\DataFormRequest;
use Domain\Profiles\Dtos\DraftReplacement;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends DataFormRequest<DraftReplacement>
 *
 * @deprecated
 */
#[Scoped]
final class EditScriptDraftRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return DraftReplacement::class;
    }
}
