// @vitest-environment happy-dom
import { expect, it, vi } from "vitest";

let before: (event: { detail: { visit: { url: URL } } }) => void = () => undefined;

vi.mock("@inertiajs/vue3", () => ({
    router: {
        on: (_name: string, listen: typeof before) => {
            before = listen;

            return () => undefined;
        },
    },
}));

const { forgetPrivateAtSignOut, PRIVATE } = await import("./privateStorage");

const visit = (path: string) => ({ detail: { visit: { url: new URL(path, "http://journal.test") } } });

it("forgets only what the user wrote, and only at the sign-out", () => {
    window.localStorage.setItem(`${PRIVATE}chat-draft:a`, "Half a thought");
    window.localStorage.setItem("theme", "dark");
    forgetPrivateAtSignOut();

    before(visit("/chats"));
    expect(window.localStorage.getItem(`${PRIVATE}chat-draft:a`)).toBe("Half a thought");

    before(visit("/logout"));
    expect(window.localStorage.getItem(`${PRIVATE}chat-draft:a`)).toBeNull();
    expect(window.localStorage.getItem("theme")).toBe("dark");
});
