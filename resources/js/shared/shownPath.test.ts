import { describe, expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({ usePage: () => ({ props: {} }) }));

const { withoutProjectFolders } = await import("@shared/shownPath");

const FOLDERS = ["/home/ada/board", "/home/ada/board/inner", "/projects/current", "/projects/worktrees/*"];

describe("withoutProjectFolders", () => {
    it.each([
        ["/home/ada/board/app/User.php", "app/User.php"],
        ["/home/ada/board/inner/a.txt", "a.txt"],
        ["/home/ada/board/.claude/worktrees/marks/app/User.php", "app/User.php"],
        ['cat "/home/ada/board/a b.txt" /projects/current/b.txt', 'cat "a b.txt" b.txt'],
        ["cd /home/ada/board; git status", "git status"],
        ["cd /home/ada/board/.claude/worktrees/marks && npm test", "npm test"],
        ["cd /home/ada/board/app; ls", "cd app; ls"],
        ["cd /home/ada/board", "cd ."],
        ["sh -c 'cd /home/ada/board/.claude/worktrees/marks && ls'", "sh -c 'cd . && ls'"],
        ["cat /projects/worktrees/01ab/a.txt", "cat a.txt"],
        ["ls /home/ada/board | head", "ls . | head"],
        ["/home/ada/board/app/User.php:12", "app/User.php:12"],
    ])("shows %s as %s", (text, shown) => {
        expect(withoutProjectFolders(text, FOLDERS)).toBe(shown);
    });

    it.each(["/home/ada/boards/a.txt", "/mnt/home/ada/board/a.txt", "/tmp/a.png", "app/User.php", ""])(
        "leaves %s, which is outside the projects, as it is",
        (text) => {
            expect(withoutProjectFolders(text, FOLDERS)).toBe(text);
        },
    );
});
