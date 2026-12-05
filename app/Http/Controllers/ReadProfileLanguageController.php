<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Pages\Profiles\Script\ProfileLanguage;
use App\Profiles\Data\ProfileLanguageData;
use App\Profiles\Dtos\ReadProfileLanguagePayload;

/**
 * Answers the script language as it stands, for editors to highlight and complete from.
 */
final readonly class ReadProfileLanguageController
{
    public function __invoke(ReadProfileLanguagePayload $call, ProfileLanguage $language): ProfileLanguageData
    {
        return $language->language();
    }
}
