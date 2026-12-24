<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Requests;

use App\Engine\Options\Option;
use Domain\JournalLinks\Support\ContractVersion;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A question of another journal, as JSON. Its version is looked at first: another version may have other fields.
 */
abstract class ContractRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * What was sent, by a journal this one shares a version with; a field this one does not know is left alone.
     *
     * @return array<string, mixed>
     */
    protected function values(): array
    {
        $values = $this->json()->all();

        ContractVersion::assertShared(Option::fromArraysValue($values, 'speaks')->getOrElse(ContractVersion::SPOKEN));

        return $values;
    }
}
