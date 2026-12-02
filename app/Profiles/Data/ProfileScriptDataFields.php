<?php

declare(strict_types=1);

namespace App\Profiles\Data;

use App\Http\Creation\Exceptions\MissingFields;

final class ProfileScriptDataFields
{
    private ProfileDraftData $draft;

    private ProfileLanguageData $language;

    public function draft(ProfileDraftData $draft): self
    {
        $this->draft = $draft;

        return $this;
    }

    public function language(ProfileLanguageData $language): self
    {
        $this->language = $language;

        return $this;
    }

    public function finish(): ProfileScriptData
    {
        if (! isset($this->draft)) {
            throw MissingFields::forType(ProfileScriptData::class, 'draft');
        }

        if (! isset($this->language)) {
            throw MissingFields::forType(ProfileScriptData::class, 'language');
        }

        return new ProfileScriptData(
            draft: $this->draft,
            language: $this->language,
        );
    }
}
