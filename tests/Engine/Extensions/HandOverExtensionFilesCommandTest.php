<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Actors\JournalOwners;
use App\Engine\Extensions\Commands\HandOverExtensionFiles\HandOverExtensionFilesCommand;
use App\Engine\Extensions\Commands\KeepExtensionVersion\KeepExtensionVersionCommand;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Dto\CreateExtensionData;
use App\Engine\Extensions\Dto\CreateExtensionVersionData;
use App\Engine\Extensions\ExtensionFiles;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(HandOverExtensionFilesCommand::class)]
final class HandOverExtensionFilesCommandTest extends EngineTestCase
{
    private User $owner;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
    }

    public function test_an_approved_version_hands_its_files_over_once(): void
    {
        $id = $this->version();

        $this->approve($id, now()->subMinutes(59));

        [$code, $output] = $this->ask($id);

        $this->assertSame(0, $code, $output);
        $this->assertStringContainsString("@package\tacme/box-labels\n", $output);
        $this->assertStringContainsString("@domains\tDomain\\BoxLabels\\BoxLabelsDomain\n", $output);
        $this->assertStringContainsString('@digest'."\t".ExtensionFiles::digestOf(SmallPackage::files()), $output);

        foreach (SmallPackage::files() as $path => $contents) {
            $this->assertStringContainsString("{$path}\t".base64_encode($contents)."\n", $output);
        }

        $this->assertNotSame(0, $this->ask($id)[0]);
    }

    public function test_a_version_without_a_yes_or_with_an_old_one_is_refused(): void
    {
        $id = $this->version();

        $this->assertNotSame(0, $this->ask($id)[0]);

        $this->approve($id, now()->subMinutes(61));

        $this->assertNotSame(0, $this->ask($id)[0]);
    }

    public function test_a_new_yes_holds_after_an_earlier_one_was_used(): void
    {
        $id = $this->version();

        $this->approve($id, now()->subMinutes(10));
        $this->assertSame(0, $this->ask($id)[0]);

        $this->travel(1)->minutes();
        $this->approve($id, now());

        $this->assertSame(0, $this->ask($id)[0]);
    }

    #[WritesRecords('an owner who is one no longer, without a second owner to make the change')]
    public function test_a_yes_of_someone_who_is_no_owner_any_more_is_refused(): void
    {
        $id = $this->version();

        $this->approve($id, now());

        User::query()->whereKey($this->owner->id)->update(['is_owner' => false]);

        $this->app->make(JournalOwners::class)->forget();

        $this->assertNotSame(0, $this->ask($id)[0]);
    }

    public function test_a_version_that_does_not_fit_is_refused(): void
    {
        $id = $this->version([[
            'type' => 'no-domain',
            'about' => null,
        ]]);

        $this->approve($id, now());

        $this->assertNotSame(0, $this->ask($id)[0]);
    }

    /**
     * @param  string  $id
     * @return array{int, string}
     */
    private function ask(string $id): array
    {
        $this->forgetSharedServices();

        $code = Artisan::call('journal:extension-files', ['version' => $id]);

        return [$code, Artisan::output()];
    }

    /**
     * @param  list<array{type: string, about: string|null}>  $refusals
     * @return string
     */
    private function version(array $refusals = []): string
    {
        $files = SmallPackage::files();

        $version = $this->dispatch(new KeepExtensionVersionCommand(
            new CreateExtensionData('acme/box-labels', 'box-labels', 'https://github.com/acme/box-labels', $this->owner->id),
            new CreateExtensionVersionData(
                commit: str_repeat('a', 40),
                version: 'v1.0.0',
                digest: ExtensionFiles::digestOf($files),
                files: ExtensionFiles::pack($files),
                facts: new ExtensionFacts(),
                refusals: $refusals,
            ),
        ));

        return $version->id;
    }

    /**
     * @return void
     */
    #[WritesRecords('a yes is given on the page of the extensions, which no command does yet')]
    private function approve(string $id, \DateTimeInterface $at): void
    {
        ExtensionVersion::query()->whereKey($id)->update([
            'approved_by_actor_id' => $this->owner->id,
            'approved_at' => $at,
        ]);
    }
}
