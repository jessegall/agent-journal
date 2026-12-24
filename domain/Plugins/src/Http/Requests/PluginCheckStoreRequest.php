<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests;

use Domain\Plugins\Enums\CheckReach;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Validation\Rule;

/**
 * Starts a check over the changes of a project, unless the whole project is asked for.
 */
#[Scoped]
final class PluginCheckStoreRequest extends PluginRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['reach' => ['sometimes', Rule::enum(CheckReach::class)]];
    }

    /**
     * What the check reads.
     */
    public function reach(): CheckReach
    {
        return $this->enum('reach', CheckReach::class) ?? CheckReach::Changes;
    }
}
