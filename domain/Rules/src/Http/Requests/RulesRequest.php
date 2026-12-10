<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Requests;

use App\Http\Requests\Web\TargetFormRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * A rule's page route: the rule read beside the list, named by its id.
 *
 * @deprecated
 */
#[Scoped]
final class RulesRequest extends TargetFormRequest
{
    protected function targetParameter(): string
    {
        return 'rule';
    }
}
