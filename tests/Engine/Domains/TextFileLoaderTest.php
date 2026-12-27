<?php

declare(strict_types=1);

namespace Tests\Engine\Domains;

use App\Engine\Domains\TextFileLoader;
use Illuminate\Filesystem\Filesystem;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TextFileLoader::class)]
final class TextFileLoaderTest extends EngineTestCase
{
    /**
     * @var list<string>
     */
    private array $folders = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        foreach ($this->folders as $folder) {
            new Filesystem()->deleteDirectory($folder);
        }

        parent::tearDown();
    }

    public function test_the_prompts_of_an_owner_come_with_its_texts(): void
    {
        $folder = $this->languageFolder([
            'lamps' => ['title' => 'Lamps'],
            'prompts' => ['lit' => 'Lit'],
        ]);

        $texts = new TextFileLoader(new Filesystem(), $folder)->load('en', 'lamps');

        $this->assertSame([
            'title' => 'Lamps',
            'prompts.lit' => 'Lit',
        ], $texts);
    }

    public function test_an_owner_without_prompts_has_only_its_texts(): void
    {
        $folder = $this->languageFolder(['lamps' => ['title' => 'Lamps']]);

        $this->assertSame(['title' => 'Lamps'], new TextFileLoader(new Filesystem(), $folder)->load('en', 'lamps'));
    }

    public function test_the_prompts_of_another_owner_stay_with_that_owner(): void
    {
        $lamps = $this->languageFolder(['lamps' => ['title' => 'Lamps']]);

        $rooms = $this->languageFolder([
            'rooms' => ['title' => 'Rooms'],
            'prompts' => ['dark' => 'Dark'],
        ]);

        $texts = new TextFileLoader(new Filesystem(), [$lamps, $rooms])->load('en', 'lamps');

        $this->assertSame(['title' => 'Lamps'], $texts);
    }

    public function test_the_journal_looks_a_prompt_up_by_its_owner(): void
    {
        $this->assertNotSame('chat.prompts.name', __('chat.prompts.name'));
    }

    /**
     * A folder with these language files in English.
     *
     * @param  array<string, array<string, string>>  $files  the texts of each file by its name
     * @return string
     */
    private function languageFolder(array $files): string
    {
        $disk = new Filesystem();
        $folder = sys_get_temp_dir().'/texts-'.bin2hex(random_bytes(6));

        $this->folders[] = $folder;

        $disk->ensureDirectoryExists("{$folder}/en");

        foreach ($files as $name => $texts) {
            $disk->put("{$folder}/en/{$name}.php", '<?php return '.var_export($texts, true).';');
        }

        return $folder;
    }
}
