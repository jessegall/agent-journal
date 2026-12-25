<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Integrations\Support\FetchKeyStore;
use Domain\Integrations\Support\GithubRemoteSettings;
use Illuminate\Support\Str;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(GithubRemoteSettings::class)]
final class GithubRemoteSettingsTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_git_reads_github_through_the_journal_with_a_key_of_the_agent(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $agentId = $agent->actorId();

        $this->workInRun($agent, 'work');

        $settings = $this->app->make(GithubRemoteSettings::class)->settingsFor($agentId);
        $login = base64_decode(Str::after($settings['http.http://journal:54700/.extraHeader'], 'Basic '), strict: true);

        $this->assertSame('https://github.com/', $settings['url.http://journal:54700/git/github/.insteadOf']);
        $caller = $this->app->make(FetchKeyStore::class)->callerWith(Str::after((string) $login, ':'))->get();

        $this->assertSame($agentId, $caller->actorId);
        $this->assertSame([InboxSubject::of('work')], $caller->subjects);
    }
}
