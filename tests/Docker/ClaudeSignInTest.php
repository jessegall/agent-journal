<?php

declare(strict_types=1);

namespace Tests\Docker;

use App\Drivers\AgentImageService;
use App\Drivers\Claude\ClaudeDriver;
use App\Drivers\Claude\ClaudeSignIn;
use App\Drivers\Contracts\ContainerSignIn;
use App\Support\Docker\Data\Container;
use App\Support\Docker\Data\ContainerStart;
use App\Support\Docker\Data\Mount;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Data\Depth;
use App\Support\Files\Data\FilePath;
use App\Support\Files\Enums\Permissions;
use App\Support\Files\Enums\Place;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\TimeLimits\TimeLimit;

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

    private FilePath $answers;

    protected function tearDown(): void
    {
        $this->app->make(Files::class)->deleteFolder($this->answers->parent(), Depth::levels(2));

        parent::tearDown();
    }

    #[Test]
    public function the_pasted_code_reaches_the_login_and_the_login_ends(): void
    {
        $files = $this->app->make(Files::class);
        $this->answers = FilePath::in(Place::Accounts, 'sign-ins/test-'.Str::lower(Str::random(8)).'/answer');
        $files->makeFolder($this->answers, Permissions::Shared);

        $answerMount = new Mount(
            config('journal.accounts.root').'/'.$this->answers->relative,
            dirname(ContainerSignIn::ANSWER_FILE),
            true,
        );
        $image = $this->app->make(AgentImageService::class)->prepare(new ClaudeDriver());
        $this->docker()->buildImage($image);
        $container = $this->docker()->startContainer(new ContainerStart(
            $image->name(),
            'journal-docker-test-'.Str::lower(Str::random(8)),
            new ClaudeSignIn()->command(),
            [],
            [],
            [$answerMount],
        ));
        $this->started($container);
        $this->waitForLink($container);
        $files->write($this->answers->child('code'), self::REFUSED_CODE, Permissions::Shared);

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
