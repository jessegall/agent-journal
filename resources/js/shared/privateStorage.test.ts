// @vitest-environment happy-dom
import { expect, it, vi } from "vitest";
import { useRouterMiddleware } from "@/framework/routerMiddleware";
import { keepStored, readStored } from "./browserStorage";
import { PRIVATE, PrivateStorageMiddleware, forgetPrivate } from "./privateStorage";

/** Raises the event of a visit that is about to leave, as Inertia does. */
function visit(path: string): void {
    const detail = { visit: { url: new URL(path, "http://journal.test") } };

    document.dispatchEvent(new CustomEvent("inertia:before", { cancelable: true, detail }));
}

it("forgets only what the user wrote, only at the sign-out and only while the router has its middleware", () => {
    const remove = useRouterMiddleware([new PrivateStorageMiddleware()]);
    const draft = `${PRIVATE}chat-draft:a`;

    window.localStorage.setItem(draft, "Half a thought");
    window.localStorage.setItem("theme", "dark");

    visit("/chats");
    expect(window.localStorage.getItem(draft)).toBe("Half a thought");

    visit("/logout");
    expect(window.localStorage.getItem(draft)).toBeNull();
    expect(window.localStorage.getItem("theme")).toBe("dark");

    window.localStorage.setItem(draft, "Another thought");
    remove();
    visit("/logout");
    expect(window.localStorage.getItem(draft)).toBe("Another thought");
});

it("forgets what the browser refused to store as well", () => {
    vi.spyOn(console, "warn").mockImplementation(() => undefined);

    const refused = vi.spyOn(Storage.prototype, "setItem").mockImplementation(() => {
        throw new Error("denied");
    });

    keepStored("local", `${PRIVATE}chat-draft:b`, "A thought of this visit");
    keepStored("local", "theme", "dark");

    forgetPrivate();

    expect(readStored("local", `${PRIVATE}chat-draft:b`)).toBeNull();
    expect(readStored("local", "theme")).toBe("dark");

    refused.mockRestore();
});
