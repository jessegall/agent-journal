<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Scenario;

use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Drivers\Contracts\PastedSignIn;
use App\Deprecated\Drivers\Dtos\SignInCard;
use App\Deprecated\Drivers\Scenario\ScenarioDriver;

/**
 * @deprecated
 */
final readonly class ScenarioSignIn implements PastedSignIn
{
    public function method(): SignInMethod
    {
        return SignInMethod::ApiKey;
    }

    public function card(): SignInCard
    {
        return new SignInCard(
            'Local replay',
            'Enter scenario to create a replay account.',
            'Scenario replay does not contact a model provider.',
            'Enter the word scenario below.',
        );
    }

    public function loginFilesOf(string $secret): array
    {
        return [ScenarioDriver::CREDENTIALS_FILE => '{}'];
    }
}
