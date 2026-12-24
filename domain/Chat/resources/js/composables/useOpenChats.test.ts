// @vitest-environment happy-dom
import { beforeEach, expect, it } from "vitest";
import { useOpenChats } from "./useOpenChats";

const { windows, frontKey, open, minimise, close, move, bringToFront } = useOpenChats();

function keys(): string[] {
    return windows.value.map(({ key }) => key);
}

beforeEach(() => {
    keys().forEach((key) => close(key));
    sessionStorage.clear();
});

it("opens a chat once, in front, and brings a minimised one back where it stood", () => {
    open("a");
    move("a", { left: 10, top: 20, width: 400, height: 520 });
    open("b");
    expect(frontKey.value).toBe("b");

    minimise("a");
    open("a");

    expect(keys()).toEqual(["a", "b"]);
    expect(frontKey.value).toBe("a");
    expect(windows.value[0]).toMatchObject({ isMinimised: false, position: { left: 10, top: 20 } });
});

it("closes the chat longest out of sight for a fourth", () => {
    ["a", "b", "c"].forEach((key) => open(key));
    bringToFront("a");
    open("d");

    expect(keys()).toEqual(["a", "c", "d"]);
});

it("is kept for the tab", () => {
    open("a");
    minimise("a");

    expect(JSON.parse(sessionStorage.getItem("chat.open-chats")!)).toMatchObject([{ key: "a", isMinimised: true }]);
});
