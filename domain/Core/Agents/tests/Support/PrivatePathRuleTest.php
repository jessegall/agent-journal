<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Projects\PrivatePathRule;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PrivatePathRule::class)]
final class PrivatePathRuleTest extends EngineTestCase
{
    #[TestWith(['~/.ssh/config'])]
    #[TestWith(['/Users/ada/.*'])]
    #[TestWith(['/Users/ada/.aws'])]
    #[TestWith(['/Users/ada/.npmrc'])]
    #[TestWith(['/home/ada/.pgpass'])]
    #[TestWith(['$HOME/.codex/auth'])]
    #[TestWith(['/Users/ada/*/config'])]
    #[TestWith(['/Users/ada/.SSH/ID_RSA'])]
    #[TestWith(['/Users/ada/.ßh/config'])]
    #[TestWith(['~/.claude/settings.json'])]
    #[TestWith(['/Users/ada/.claude.json'])]
    #[TestWith(['/Users/ada/.zsh_history'])]
    #[TestWith(['/Users/ada/.ſſh/id_rſa'])]
    #[TestWith(['/Users/ada/project/auth.json'])]
    #[TestWith(['/Users/ada/certificates/*.key'])]
    #[TestWith(['/Users/ada/keys/id_ed25519.pub'])]
    #[TestWith(['/Users/ada/other/{.env,x}.local'])]
    #[TestWith(['/Users/ada/backups/today.sql.gz'])]
    #[TestWith(['/Users/ada/.config/gh/hosts.yml'])]
    #[TestWith(['/Users/ada/.config/./gh/hosts.yml'])]
    #[TestWith(['/Users/ada/project/.env.production'])]
    #[TestWith(['/Users/ada/certificates/server.pem'])]
    #[TestWith(['/Users/ada/.cargo/credentials.toml'])]
    #[TestWith(['/Users/ada/project/.journal/localhost'])]
    #[TestWith(['/Users/ada/Library/Keychains/login.keychain-db'])]
    #[TestWith(['/Users/ada/Library/Application Support/Google/Chrome/Default/Login Data'])]
    public function test_keys_sign_ins_and_patterns_that_could_stand_for_them_are_private(string $path): void
    {
        $this->assertTrue($this->app->make(PrivatePathRule::class)->matches($path), $path);
    }

    #[TestWith(['/Users/ada/plans/*.md'])]
    #[TestWith(['/Users/ada/plans/day.md'])]
    #[TestWith(['/Users/ada/project/keyboard.ts'])]
    #[TestWith(['/Users/ada/project/.env.example'])]
    #[TestWith(['/Users/ada/project/.codex/rules.md'])]
    #[TestWith(['/Users/ada/project/.claude/worktrees/next/app/User.php'])]
    public function test_ordinary_files_and_the_folders_a_project_keeps_for_a_driver_are_not(string $path): void
    {
        $this->assertFalse($this->app->make(PrivatePathRule::class)->matches($path), $path);
    }

    public function test_the_private_names_are_those_of_the_program_in_rust(): void
    {
        $kept = File::json(base_path('tests/Fixtures/ToolCards/private-names.json'), JSON_THROW_ON_ERROR);

        $this->assertSame($kept, [
            'names' => PrivatePathRule::NAMES,
            'beginnings' => PrivatePathRule::BEGINNINGS,
            'endings' => PrivatePathRule::ENDINGS,
            'paths' => PrivatePathRule::PATHS,
            'signInHolders' => PrivatePathRule::SIGN_IN_HOLDERS,
            'signInFolders' => PrivatePathRule::SIGN_IN_FOLDERS,
        ]);
    }
}
