<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Concerns;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;

/**
 * Seeds Claude accounts whose long-lived token signs in on any machine.
 */
trait SignsInOnMachines
{
    use SeedsAccounts;

    /**
     * A Claude account of the journal with such a token, or with other values in its login, by its id.
     *
     * @param  string  $label
     * @param  array<string, string>  $login
     * @return string
     */
    private function claudeAccount(string $label, array $login = []): string
    {
        $provider = new ClaudeAccountProvider();
        $accountId = $this->heldAccount($provider, $label);
        $values = ['accessToken' => 'sk-ant-oat01-FAKEFAKEFAKEFAKE_fake-0001', ...$login];

        $this->app->make(LoginFileWriter::class)->write(
            $accountId,
            $provider,
            json_encode(['claudeAiOauth' => $values], JSON_THROW_ON_ERROR),
        );

        return $accountId;
    }
}
