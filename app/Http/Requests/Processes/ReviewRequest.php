<?php

declare(strict_types=1);

namespace App\Http\Requests\Processes;

use App\Http\Requests\DataFormRequest;
use App\Shell\Dtos\OwnerReview;
use Illuminate\Container\Attributes\Scoped;

/**
 * An owner's review of a proposal or a rule: the revisions they read, the reader and proof of a check, the earlier
 * revision to restore, a request id for a retry, and their reason.
 *
 * @extends DataFormRequest<OwnerReview>
 *
 * @deprecated
 */
#[Scoped]
final class ReviewRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return OwnerReview::class;
    }
}
