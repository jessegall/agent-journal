<?php

declare(strict_types=1);

namespace Tests\Deprecated\Docker;

use App\Engine\Docker\Dtos\Container;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\Mount;
use App\Deprecated\Drivers\AgentImageService;
use App\Deprecated\Drivers\Claude\ClaudeDriver;
use App\Deprecated\Drivers\Claude\ClaudeSignIn;
use App\Deprecated\Drivers\Contracts\ContainerSignIn;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\Depth;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\Permission;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\Docker\DockerTestCase;

/**
 * Claude's own login, run as a sign-in runs it, takes the code the user pastes back: the code goes in with Enter and
 * the login ends, so the container ends with it instead of waiting.
 */
#[TimeLimit(seconds: 300, reason: 'A first run builds the Claude image, and the login asks Claude over the network.')]
final class ClaudeSignInTest extends DockerTestCase
{
    /**
     * A code Claude refuses: the login checks it and ends.
     */
    private const string REFUSED_CODE = 'journal-test-code#journal-test-state';

    /**
     * How often the login's output is read before the test gives up on its sign-in page.
     */
    private const int LOOK_LIMIT = 240;

    private FilePath $replies;

    protected function tearDown(): void
    {
        $this->app->make(FileService::class)->deleteFolder($this->replies->parent(), Depth::levels(2));

        parent::tearDown();
    }

    #[Test]
    public function the_pasted_code_reaches_the_login_and_the_login_ends(): void
    {
        $files = $this->app->make(FileService::class);
        $this->replies = FilePath::in(RootFolder::Accounts, 'sign-ins/test-'.Str::lower(Str::random(8)).'/answer');
        $files->makeFolder($this->replies, Permission::Shared);

        $replyMount = new Mount(
            config('journal.accounts.root').'/'.$this->replies->relative,
            dirname(ContainerSignIn::REPLY_FILE),
            true,
        );
        $image = $this->app->make(AgentImageService::class)->prepare($this->app->make(ClaudeDriver::class));
        $this->docker()->buildImage($image);
        $container = $this->docker()->startContainer(new ContainerStart(
            $image->name(),
            'journal-docker-test-'.Str::lower(Str::random(8)),
            new ClaudeSignIn()->command(),
            [],
            [],
            [$replyMount],
        ));
        $this->started($container);
        $this->waitForLink($container);
        $files->write($this->replies->child('code'), self::REFUSED_CODE, Permission::Shared);

        // The login ends by itself once its code is checked; the sign-in then sees no login file and fails.
        $this->exitCodeOf($container);
        $this->assertStringContainsString(self::REFUSED_CODE, $this->logsOf($container));
    }

    /**
     * The user pastes the code only once the login shows its sign-in page, as the sign-in's challenge does.
     */
    private function waitForLink(Container $container): void
    {
        for ($look = 0; $look < self::LOOK_LIMIT; $look++) {
            if (new ClaudeSignIn()->challengeFrom($this->logsOf($container)) !== null) {
                return;
            }

            usleep(250_000);
        }

        $this->fail('The login never showed its sign-in page.');
    }
}
