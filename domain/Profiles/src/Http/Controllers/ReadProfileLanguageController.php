<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers;

use Domain\Profiles\Data\ProfileLanguageData;
use Domain\Profiles\Dtos\ReadProfileLanguagePayload;
use Domain\Profiles\Http\Profiles\Script\ProfileLanguage;

/**
 * Answers the script language as it stands, for editors to highlight and complete from.
 *
 * @deprecated
 */
final readonly class ReadProfileLanguageController
{
    public function __invoke(ReadProfileLanguagePayload $call, ProfileLanguage $language): ProfileLanguageData
    {
        return $language->language();
    }
}
