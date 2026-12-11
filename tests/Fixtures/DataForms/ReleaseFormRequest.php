<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataForms;

use App\Deprecated\Http\Requests\DataFormRequest;

/**
 * The request a release form is posted through, checked by the form's own rules.
 *
 * @extends DataFormRequest<ReleaseForm>
 */
final class ReleaseFormRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return ReleaseForm::class;
    }
}
