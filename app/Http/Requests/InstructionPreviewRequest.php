<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The reload of the preview: it may name the agent to show.
 */
#[Scoped]
final class InstructionPreviewRequest extends FormRequest
{
    use ParsesOptionalInput;

    /**
     * The name of the agent's actor id in the reload.
     */
    public const string AGENT = 'agent';

    /**
     * The actor id of the agent the reload names; none when it names none.
     *
     * @return Option<string>
     */
    public function agentId(): Option
    {
        return $this->optionalString(self::AGENT);
    }

    /**
     * The reload holds nothing to validate: an unknown agent shows the first one.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
