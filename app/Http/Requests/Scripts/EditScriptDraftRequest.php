<?php

declare(strict_types=1);

namespace App\Http\Requests\Scripts;

use App\Http\Requests\DataFormRequest;
use App\Profiles\Dtos\DraftReplacement;

/**
 * @extends DataFormRequest<DraftReplacement>
 */
final class EditScriptDraftRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return DraftReplacement::class;
    }
}
