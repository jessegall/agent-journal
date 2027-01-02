<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Terminals/resources/terminal/lib/clean-copy.sh')]
final class CleanCopyScriptTest extends EngineTestCase
{
    /**
     * A repository of one commit, three copies of it at once and one of a later commit, with how folders are cloned in $3.
     */
    private const string SCRIPT = <<<'SH'
        export HOME="$1"
        mkdir -p "$HOME/project/a folder" "$HOME/copies" && cd "$HOME/project" || exit 1
        git init -q -b main && git config user.email ada@example.com && git config user.name Ada
        printf 'one\n' > 'a folder/words.txt' && printf '#!/bin/sh\n' > run.sh && chmod +x run.sh && ln -s run.sh link
        git add . && git commit -q -m one
        . "$2/domain/Terminals/resources/terminal/lib/clean-copy.sh"
        way=$3
        case "$way" in
            clones) clone_folder() { cp -R "$1" "$2"; } ;;
            breaks) clone_folder() { case "$1" in */.clone-*) cp -R "$1" "$2" ;; *) mkdir "$2"; return 1 ;; esac; } ;;
            never) clone_folder() { return 1; } ;;
        esac
        pids=''
        for name in ada bob cas; do
            add_project_copy "$HOME/project" "$HOME/copies/$name" HEAD -b "work/$name" > "$HOME/$name.log" 2>&1 &
            pids="$pids $!"
        done
        failed=no
        for pid in $pids; do
            wait "$pid" || failed=yes
        done
        if [ "$failed" = yes ]; then
            cat "$HOME/ada.log" "$HOME/bob.log" "$HOME/cas.log" >&2
            exit 1
        fi
        printf 'changed\n' > "$HOME/copies/ada/a folder/words.txt"
        for name in ada bob cas; do
            cd "$HOME/copies/$name" || exit 1
            printf '%s: %s, %s changed, %s, %s\n' "$name" "$(git branch --show-current)" "$(git status --short | wc -l | tr -d ' ')" \
                "$(cat 'a folder/words.txt')" "$([ -x run.sh ] && [ -L link ] && echo whole)"
        done
        cd "$HOME/project" && printf 'two\n' > 'a folder/words.txt' && git commit -qam two
        add_project_copy "$HOME/project" "$HOME/copies/dee" HEAD --detach > /dev/null 2>&1
        printf 'dee: %s\n' "$(cat "$HOME/copies/dee/a folder/words.txt")"
        can_clone() { printf 'three\n' > 'a folder/words.txt' && git commit -qam three; [ "$way" != never ]; }
        add_project_copy "$HOME/project" "$HOME/copies/eve" HEAD --detach > /dev/null 2>&1
        printf 'eve: %s changed\n' "$(git -C "$HOME/copies/eve" status --short | wc -l | tr -d ' ')"
        printf 'clean copies: %s\n' "$(find "$CLEAN_COPIES" -name '*.ready' 2> /dev/null | wc -l | tr -d ' ')"
        find "$CLEAN_COPIES" "$HOME/copies" -name '*.lock' -o -name '*.clone' -o -name '.clone-*' 2> /dev/null
        SH;

    #[TestWith(['never', 0])]
    #[TestWith(['clones', 2])]
    #[TestWith(['breaks', 2])]
    public function test_copies_that_are_made_at_once_are_whole_and_apart_also_where_a_clone_fails(string $way, int $clean): void
    {
        $this->assertSame([
            'ada: work/ada, 1 changed, changed, whole',
            'bob: work/bob, 0 changed, one, whole',
            'cas: work/cas, 0 changed, one, whole',
            'dee: two',
            'eve: 0 changed',
            "clean copies: {$clean}",
        ], $this->linesOf($way));
    }

    #[TestWith(['occupied'])]
    #[TestWith(['move-fails'])]
    public function test_a_failed_clone_keeps_the_worktree_and_its_registration(string $failure): void
    {
        $folder = sys_get_temp_dir().'/clean-copy-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        $script = <<<'SH'
            export HOME="$1"
            mkdir -p "$HOME/project" "$HOME/copies" && cd "$HOME/project" || exit 1
            git init -q -b main && git config user.email ada@example.com && git config user.name Ada
            printf 'tracked\n' > tracked && git add tracked && git commit -qm one
            . "$2/domain/Terminals/resources/terminal/lib/clean-copy.sh"
            clone_folder() { cp -R "$1" "$2"; }
            git worktree add --no-checkout -qb work/ada "$HOME/copies/ada" HEAD || exit 1
            mkdir "$HOME/clean" && printf 'tracked\n' > "$HOME/clean/tracked"
            if [ "$3" = occupied ]; then
                printf 'keep\n' > "$HOME/copies/ada/extra"
            else
                mv() {
                    case "$1" in *.clone) return 1 ;; esac
                    command mv "$@"
                }
            fi
            clone_into "$HOME/clean" "$HOME/copies/ada" || git -C "$HOME/copies/ada" reset --quiet --hard || exit 1
            git worktree add --no-checkout -qb work/bob "$HOME/copies/bob" HEAD || exit 1
            printf 'ada: %s\n' "$(git -C "$HOME/copies/ada" branch --show-current)"
            printf 'bob: %s\n' "$(git -C "$HOME/copies/bob" branch --show-current)"
            [ "$(cat "$HOME/copies/ada/tracked")" = tracked ] || exit 1
            [ "$3" != occupied ] || [ "$(cat "$HOME/copies/ada/extra")" = keep ] || exit 1
            [ ! -e "$HOME/copies/ada.clone" ] || exit 1
            [ "$(cat "$HOME/copies/ada/.git")" != "$(cat "$HOME/copies/bob/.git")" ] || exit 1
            SH;

        $result = Process::timeout(20)->run(['sh', '-c', $script, 'sh', $folder, base_path(), $failure]);

        File::deleteDirectory($folder);

        $this->assertSame(0, $result->exitCode(), $result->output().$result->errorOutput());
        $this->assertSame("ada: work/ada\nbob: work/bob\n", $result->output());
    }

    public function test_a_file_placed_during_cloning_is_not_overwritten(): void
    {
        $folder = sys_get_temp_dir().'/clean-copy-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        $script = <<<'SH'
            export HOME="$1"
            mkdir -p "$HOME/project" "$HOME/copies" "$HOME/clean" && cd "$HOME/project" || exit 1
            git init -q -b main && git config user.email ada@example.com && git config user.name Ada
            printf 'tracked\n' > tracked && git add tracked && git commit -qm one
            printf 'tracked\n' > "$HOME/clean/tracked"
            . "$2/domain/Terminals/resources/terminal/lib/clean-copy.sh"
            print_text() { printf '%s\n' "$1"; }
            prepare_clean_copy() { printf '%s\n' "$HOME/clean"; }
            clone_folder() { cp -R "$1" "$2" && printf 'keep\n' > "${2%.clone}/tracked"; }
            if add_project_copy "$HOME/project" "$HOME/copies/ada" HEAD -b work/ada; then exit 1; fi
            [ "$(cat "$HOME/copies/ada/tracked")" = keep ] || exit 1
            [ "$(git -C "$HOME/copies/ada" branch --show-current)" = work/ada ] || exit 1
            [ ! -e "$HOME/copies/ada.clone" ] || exit 1
            SH;

        $result = Process::timeout(20)->run(['sh', '-c', $script, 'sh', $folder, base_path()]);

        File::deleteDirectory($folder);

        $this->assertSame(0, $result->exitCode(), $result->output().$result->errorOutput());
        $this->assertStringContainsString('launcher.copy_folder_taken', $result->errorOutput());
    }

    public function test_the_clean_copies_used_last_stay_and_a_project_without_too_many_starts_no_program(): void
    {
        $folder = sys_get_temp_dir().'/clean copy-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        $script = <<<'SH'
            export HOME="$1"
            . "$2/domain/Terminals/resources/terminal/lib/clean-copy.sh"
            for project in many few; do mkdir -p "$CLEAN_COPIES/$project"; done
            make() {
                mkdir "$CLEAN_COPIES/$1/$2" && : > "$CLEAN_COPIES/$1/$2.index" && : > "$CLEAN_COPIES/$1/$2.ready"
                touch -t "$3" "$CLEAN_COPIES/$1/$2.ready"
            }
            for day in 1 2 3 4 5; do make many "c$day" "2026010${day}1200"; done
            make many fresh "202601011100"
            touch "$CLEAN_COPIES/many/fresh.ready"
            mkdir "$CLEAN_COPIES/many/making"
            for day in 1 2 3; do make few "c$day" "2026010${day}1200"; done
            ls() { echo ls >> "$HOME/programs"; command ls "$@"; }
            find() { echo find >> "$HOME/programs"; command find "$@"; }
            rm() { echo rm >> "$HOME/programs"; command rm "$@"; }
            trim_clean_copies "$CLEAN_COPIES/few"
            [ ! -e "$HOME/programs" ] || exit 1
            sweep_clean_copies
            cd "$CLEAN_COPIES" && command ls many few
            command sort "$HOME/programs" | uniq -c | tr -d ' '
            SH;

        $result = Process::timeout(20)->run(['sh', '-c', $script, 'sh', $folder, base_path()]);

        File::deleteDirectory($folder);

        $this->assertSame(0, $result->exitCode(), $result->output().$result->errorOutput());
        $this->assertSame([
            'few:', 'c1', 'c1.index', 'c1.ready', 'c2', 'c2.index', 'c2.ready', 'c3', 'c3.index', 'c3.ready', '',
            'many:', 'c4', 'c4.index', 'c4.ready', 'c5', 'c5.index', 'c5.ready', 'fresh', 'fresh.index', 'fresh.ready',
            'making', '1find', '1ls', '3rm',
        ], explode("\n", trim($result->output())));
    }

    /**
     * What the script prints, line by line.
     *
     * @param  string  $way
     * @return list<string>
     */
    private function linesOf(string $way): array
    {
        $folder = sys_get_temp_dir().'/clean-copy-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        $result = Process::timeout(20)->run(['sh', '-c', self::SCRIPT, 'sh', $folder, base_path(), $way]);

        File::deleteDirectory($folder);

        return explode("\n", trim($result->output().$result->errorOutput()));
    }
}
