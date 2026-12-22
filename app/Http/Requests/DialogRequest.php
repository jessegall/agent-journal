<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The read of an open dialog: it names the dialog and the record it is about in its headers.
 */
#[Scoped]
final class DialogRequest extends FormRequest
{
    /**
     * The header that names the dialog.
     */
    public const string DIALOG = 'X-Journal-Dialog';

    /**
     * The header that names the record the dialog is about.
     */
    public const string RECORD = 'X-Journal-Record';

    /**
     * The key of the open dialog; none for a read of something else.
     *
     * @return Option<string>
     */
    public function dialogKey(): Option
    {
        return Option::fromValue($this->header(self::DIALOG));
    }

    /**
     * The id of the record the dialog is about; none for a dialog about no record.
     *
     * @return Option<string>
     */
    public function findRecordId(): Option
    {
        return Option::fromValue($this->header(self::RECORD));
    }

    /**
     * The id of the record the dialog is about; not found when the read names none.
     */
    public function recordId(): string
    {
        return $this->findRecordId()->getOrCall(static fn (): never => abort(404));
    }

    /**
     * The read holds nothing to validate: a record that is gone is not found.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
