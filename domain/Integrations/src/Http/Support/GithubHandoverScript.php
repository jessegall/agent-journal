<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Http\Exceptions\ConnectionAddressMissing;
use App\Http\Handover\OneTimeCode;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Integrations\Resolvers\GithubHandoverResolver;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\View\Factory;
use SensitiveParameter;

/**
 * The script a GitHub handover's one line fetches by its one-time code and runs: it finds the GitHub CLI on the
 * machine, names the login it is signed in as, asks once, and hands that login to the journal with the code.
 */
final readonly class GithubHandoverScript
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private GithubHandoverResolver $handover,

        // ----------[ Dependencies ]----------

        private Factory $views,
        private UrlGenerator $urls,
        private OneTimeCode $codes,

    ) {}

    /**
     * @throws ConnectionAddressMissing when no live handover waits on the code
     */
    public function text(#[SensitiveParameter] string $code): string
    {
        if (! $this->handover->isWaitingFor($this->codes->digestOf($code))->resolve()) {
            throw ConnectionAddressMissing::oneTimeCode();
        }

        $values = [
            'code' => $code,
            'handoverAddress' => $this->urls->route('integrations.github-handover'),
        ];

        return $this->views->make('integrations::github-handover-script', $values)->render();
    }
}
