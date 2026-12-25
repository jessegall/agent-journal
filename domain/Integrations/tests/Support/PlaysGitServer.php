<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Http\Contracts\DnsHostResolver;
use App\Engine\Options\Some;
use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Dto\SignInDetails;
use Domain\Integrations\Commands\ConnectGitServer\ConnectGitServerCommand;
use Domain\Integrations\Models\IntegrationAccount;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Support\NamedHostResolver;

/**
 * Plays a Git server of a user's own, on a port of its own: one user name with a key, a repository it pushes to, one it
 * only reads, and one that anyone reads. It makes no difference between capitals and small letters, as most do.
 */
trait PlaysGitServer
{
    private const string SERVER = 'git.example.com:3000';

    private const string HOME_SERVER = 'git.home.example';

    private const string SERVER_USER = 'ada';

    private const string SERVER_KEY = 'a-fake-server-key';

    private const string WRITABLE = 'Team/sub/Site';

    private const string READABLE = 'Team/tools';

    private const string PUBLIC = 'open/library';

    /**
     * Answers as the server, at an address on the internet; the one at home leads to a private address.
     */
    private function playGitServer(): void
    {
        $this->app->instance(DnsHostResolver::class, new NamedHostResolver([
            'api.github.com' => ['93.184.215.14'],
            'git.example.com' => ['93.184.215.15'],
            self::HOME_SERVER => ['192.168.1.20'],
        ]));

        Http::fake([
            'https://'.self::SERVER.'/*' => static fn (Request $request): PromiseInterface => self::answerTo($request),
        ]);
    }

    /**
     * The account of the actor at the server.
     */
    private function accountOnServer(Actor $actor, string $key = self::SERVER_KEY): IntegrationAccount
    {
        $details = new SignInDetails(new Some(self::SERVER_USER), new Some(self::SERVER));

        $account = $this->asActor($actor, fn () => $this->dispatch(
            new ConnectGitServerCommand(new SignIn($key, $details)),
        ));

        return IntegrationAccount::query()->findOrFail($account->id);
    }

    /**
     * What the server answers to a request of Git.
     */
    private static function answerTo(Request $request): PromiseInterface
    {
        $path = Str::before(Str::after($request->url(), self::SERVER.'/'), '?');
        $repository = mb_strtolower(Str::before(Str::before($path, '/info/refs'), '/git-'));
        $isPush = str_contains($request->url(), 'git-receive-pack');
        $isUser = $request->hasHeader('Authorization', 'Basic '.base64_encode(self::SERVER_USER.':'.self::SERVER_KEY));

        $isOpen = match ($repository) {
            'team/sub/site.git', 'team/sub/site' => $isUser,
            'team/tools.git' => $isUser && ! $isPush,
            self::PUBLIC.'.git' => ! $isPush,
            default => false,
        };

        if ($isOpen) {
            $service = $isPush ? 'git-receive-pack' : 'git-upload-pack';

            return Http::response('refs', 200, ['Content-Type' => "application/x-{$service}-advertisement"]);
        }

        return Http::response('<html></html>', $isUser ? 404 : 401, ['Content-Type' => 'text/html']);
    }
}
