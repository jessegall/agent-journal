<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The reload of a dialog that shows one record of a page: it names that record.
 */
final class DialogRecordRequest extends FormRequest
{
    /**
     * The name of the record's id in the reload.
     */
    public const string RECORD = 'record';

    /**
     * The id of the record the dialog shows.
     */
    public function recordId(): string
    {
        return $this->string(self::RECORD)->toString();
    }

    /**
     * The reload holds nothing to validate: a record the page does not hold is not found.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
