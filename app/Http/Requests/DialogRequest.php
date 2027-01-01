<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The read of an open dialog: it names the dialog and the record it is about in its headers.
 */
#[Scoped]
final class DialogRequest extends FormRequest
{
    use ParsesOptionalInput;

    /**
     * The header that names the dialog.
     */
    public const string DIALOG = 'X-Journal-Dialog';

    /**
     * The header that names the record the dialog is about.
     */
    public const string RECORD = 'X-Journal-Record';

    /**
     * The name in the session of the dialog whose read was just refused.
     */
    public const string REFUSED = 'dialog.refused';

    /**
     * The key of the open dialog; none for a read of something else, and for the page a refused read goes back to.
     *
     * @return Option<string>
     */
    public function dialogKey(): Option
    {
        return Option::fromValue($this->header(self::DIALOG))->filterNot($this->isRefused(...));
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
     * The words searched for in the open dialog; empty while none are typed.
     */
    public function searchWords(): string
    {
        return $this->string('words')->trim()->toString();
    }

    /**
     * The words searched for in the open dialog; none while none are typed.
     *
     * @return Option<string>
     */
    public function findSearchWords(): Option
    {
        return Option::fromValue($this->searchWords());
    }

    /**
     * What was chosen in a searched field of the open dialog; none while nothing is sent.
     *
     * @return Option<string>
     */
    public function findChosen(): Option
    {
        return $this->optionalString('chosen');
    }

    /**
     * The agent whose file is opened in a review; not found when the read names none.
     */
    public function reviewedActorId(): string
    {
        return $this->optionalString('reviewedActorId')->getOrCall(static fn (): never => abort(404));
    }

    /**
     * Where the file that is opened in a review goes; not found when the read names none.
     */
    public function reviewedFile(): string
    {
        return $this->optionalString('reviewedFile')->getOrCall(static fn (): never => abort(404));
    }

    /**
     * Whether the read before this one asked for the dialog and was refused.
     */
    private function isRefused(string $key): bool
    {
        return $this->hasSession() && $this->session()->get(self::REFUSED) === $key;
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
