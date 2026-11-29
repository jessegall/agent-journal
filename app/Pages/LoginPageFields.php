<?php

declare(strict_types=1);

namespace App\Pages;

use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Exceptions\MissingFields;

final class LoginPageFields
{
    private DeclaredLayoutData $shown;

    public function shown(DeclaredLayoutData $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): LoginPage
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(LoginPage::class, 'shown');
        }

        return new LoginPage(shown: $this->shown);
    }
}
