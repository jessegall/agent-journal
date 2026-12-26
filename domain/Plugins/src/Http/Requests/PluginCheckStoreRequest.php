<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests;

use Domain\Plugins\Enums\RunReach;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Validation\Rule;
use Override;

/**
 * Starts a check over the changes of a project, unless the whole project is asked for.
 */
#[Scoped]
final class PluginCheckStoreRequest extends PluginRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    #[Override]
    public function rules(): array
    {
        return ['reach' => ['sometimes', Rule::enum(RunReach::class)->only(RunReach::CHECKS)]];
    }

    /**
     * What the check reads.
     */
    public function reach(): RunReach
    {
        return $this->enum('reach', RunReach::class, RunReach::Changes);
    }
}
