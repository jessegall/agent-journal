<?php

declare(strict_types=1);

namespace Tests\Unit\Tools;

use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\ScreenTextValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Tools\AcceptScreenTexts;

/**
 * The texts check: it names a screen text nobody reviewed yet, and passes once the reviewed list records it.
 */
final class ScreenTextListTest extends TestCase
{
    private const string EXPIRY_TEXT = 'Expires {{ date }}';

    private const string ACCOUNT_STATE_TEXT = 'Account state';

    private const string SIGN_IN_TEXT = 'Sign in again';

    private const string COUNT_TEXT = '{{ count }}';

    private string $folder;

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir().'/screen-texts-'.bin2hex(random_bytes(4));
        mkdir($this->folder);
        file_put_contents($this->folder.'/AccountItem.vue', <<<'VUE'
            <script setup lang="ts">
            const action = { label: 'Sign in again' };
            </script>

            <template>
                <p title="Account state">Expires {{ date }}</p>
                <span>{{ count }}</span>
            </template>
            VUE);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->folder.'/*') ?: []);
        rmdir($this->folder);
    }

    public function test_the_validation_names_each_text_not_reviewed_yet(): void
    {
        $unreviewed = implode("\n", ScreenTextValidator::unreviewedOf($this->facts(), []));

        $this->assertStringContainsString(self::EXPIRY_TEXT.' (', $unreviewed);
        $this->assertStringContainsString(self::ACCOUNT_STATE_TEXT.' (', $unreviewed);
        $this->assertStringContainsString(self::SIGN_IN_TEXT.' (', $unreviewed);
        $this->assertStringNotContainsString(self::COUNT_TEXT.' (', $unreviewed);
    }

    public function test_the_validation_passes_once_the_texts_are_accepted(): void
    {
        $list = $this->folder.'/reviewed-texts.txt';
        $tree = new CodebaseTree([]);

        new AcceptScreenTexts($list, [$this->folder])->run($tree, new Committer(false), new Container());

        $reviewed = explode("\n", trim($tree->textFile($list)->committedCode()));

        $this->assertSame([], ScreenTextValidator::unreviewedOf($this->facts(), $reviewed));
        $this->assertCount(3, $reviewed);
    }

    /**
     * @return array<string, list<string>>
     */
    private function facts(): array
    {
        return ArchitectureTester::findingsInFolders(new ScreenTextValidator(), [$this->folder]);
    }
}
