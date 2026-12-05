<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\View\Factory;
use SensitiveParameter;

/**
 * The script a GitHub handover's one line fetches by its one-time code and runs: it finds the GitHub CLI on the
 * machine, names the login it is signed in as, asks once, and hands that login to the journal with the code.
 */
final readonly class GithubHandoverScript
{
    public function __construct(private Factory $views, private UrlGenerator $urls) {}

    public function text(#[SensitiveParameter] string $code): string
    {
        $values = [
            'code' => $code,
            'handoverAddress' => $this->urls->route('integrations.github-handover'),
        ];

        return $this->views->make('integrations::github-handover-script', $values)->render();
    }
}
