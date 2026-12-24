<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests;

use Domain\Plugins\Data\GiveFindingsData;
use Domain\Plugins\Http\Support\FindingAddress;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request that gives findings of a check to an agent: the filter of the page they were chosen on, the picked files
 * and findings, and what the task is called.
 */
#[Scoped]
final class PluginFindingsGiveRequest extends PluginCheckRunRequest
{
    /**
     * Only the shape is checked here; the task says whether the agent can get it.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'agent' => ['required', 'string', 'max:191'],
            'isPerFile' => ['sometimes', 'boolean'],
            FindingAddress::RULE => ['sometimes', 'array', 'max:250'],
            FindingAddress::RULE.'.*' => ['string', 'max:191'],
            FindingAddress::FOLDER => ['nullable', 'string', 'max:1000'],
            FindingAddress::NAME => ['nullable', 'string', 'max:255'],
            FindingAddress::ONLY_NEW => ['sometimes', 'boolean'],
            'paths' => ['sometimes', 'array', 'max:500'],
            'paths.*' => ['string', 'max:4096'],
            'findings' => ['sometimes', 'array', 'max:500'],
            'findings.*' => ['string', 'max:26'],
        ];
    }

    /**
     * What is given, and to whom.
     */
    public function given(): GiveFindingsData
    {
        return GiveFindingsData::new(
            $this->string('title')->trim()->toString(),
            $this->string('agent')->toString(),
            $this->boolean('isPerFile'),
            FindingAddress::filterIn($this),
            array_values($this->array('paths')),
            array_values($this->array('findings')),
        );
    }
}
