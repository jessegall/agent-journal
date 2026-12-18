<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Names;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Container\Container;
use Override;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Validators\Wording\ScreenTextValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Writes every screen text the project shows to the reviewed list, after they were read and the odd ones rewritten.
 * ScreenTextValidator finds the texts; the list keeps each once, sorted.
 */
final class ScreenTextAccepter extends RefactorTool
{
    /**
     * The list.
     */
    private const string LIST = 'tools/refactoring/naming/reviewed-texts.txt';

    // ----------[ Steps ]----------

    /**
     * @param  list<string>  $folders  absolute folders to read, the validator's own when none are given
     * @param  Option<string>  $listPath  the list of reviewed texts to write; none for the project's own
     */
    public function __construct(private readonly array $folders = [], private readonly Option $listPath = new None()) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->recordTexts(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function recordTexts(CodebaseTree $tree): void
    {
        $validator = new ScreenTextValidator();
        $folders = $this->folders === [] ? $validator->paths() : $this->folders;
        $projectList = dirname(__DIR__, 5).'/'.self::LIST;
        $path = $this->listPath->getOrElse($projectList);
        $lines = ScreenTextValidator::reviewLines(CodeValidatorRegistry::findingsInFolders($validator, $folders));

        $tree->textFile($path)->rewriteText(implode("\n", $lines)."\n");
    }

    // ----------[ Tests ]----------

    /**
     * The texts check: it names a screen text nobody reviewed yet, and passes once the reviewed list records it.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * The expiry text.
             */
            private const string EXPIRY_TEXT = 'Expires {{ date }}';

            /**
             * The account state text.
             */
            private const string ACCOUNT_STATE_TEXT = 'Account state';

            /**
             * The sign in text.
             */
            private const string SIGN_IN_TEXT = 'Sign in again';

            /**
             * The count text.
             */
            private const string COUNT_TEXT = '{{ count }}';

            private string $folder;

            /**
             * {@inheritDoc}
             */
            #[Override]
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

            /**
             * {@inheritDoc}
             */
            #[Override]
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
                $listPath = $this->folder.'/reviewed-texts.txt';
                $tree = new CodebaseTree([]);
                $tool = new ScreenTextAccepter([$this->folder], new Some($listPath));

                $tool->run($tree, new Committer(false), new Container());

                $reviewed = explode("\n", trim($tree->textFile($listPath)->committedCode()));

                $this->assertSame([], ScreenTextValidator::unreviewedOf($this->facts(), $reviewed));
                $this->assertCount(3, $reviewed);
            }

            /**
             * @return array<string, list<string>>
             */
            private function facts(): array
            {
                return CodeValidatorRegistry::findingsInFolders(new ScreenTextValidator(), [$this->folder]);
            }
        };
    }
}
