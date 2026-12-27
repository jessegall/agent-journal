<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Installers\Dto\InstallerCode;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The request for the script behind one short line, whose code is its only way in.
 */
#[Scoped]
final class InstallerRequest extends FormRequest
{
    /**
     * The code in the address, with what the address says about the end of the script.
     */
    public function code(): InstallerCode
    {
        $code = (string) $this->route('code');
        $opensJournal = $this->boolean(InstallerCode::OPENS_JOURNAL);

        return new InstallerCode($code, $opensJournal);
    }
}
