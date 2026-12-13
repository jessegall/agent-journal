import { describe, expect, it } from "vitest";
import {
    DuplicateMenuExecutor,
    MenuBinding,
    MenuCapabilityMissing,
    menuCapability,
    MenuExecutorRegistry,
    MenuSubjectChanged,
    MissingMenuExecutor,
    provideMenuCapability,
    type Execution,
} from "./menuActions";

const NOTHING = { execute: () => undefined };

describe("menu executors", () => {
    it("refuses a second executor for one type", () => {
        const executors = new MenuExecutorRegistry();
        executors.register("page", NOTHING);

        expect(() => executors.register("page", NOTHING)).toThrow(DuplicateMenuExecutor);
    });

    it("refuses an action of a type nobody runs", () => {
        expect(() => new MenuExecutorRegistry().execute({ type: "notes.reply" }, {} as Execution)).toThrow(
            MissingMenuExecutor,
        );
    });
});

describe("a menu binding", () => {
    const composer = menuCapability<{ quote: (text: string) => void }>("composer");

    it("gives what the component lends, and refuses what it does not", () => {
        const adapter = { quote: () => undefined };
        const binding = new MenuBinding({
            key: "notes.entry",
            subject: "m1",
            capabilities: [provideMenuCapability(composer, adapter)],
        });

        expect(binding.require(composer)).toBe(adapter);
        expect(() => new MenuBinding({ key: "notes.entry", subject: "m1" }).require(composer)).toThrow(
            MenuCapabilityMissing,
        );
    });

    it("refuses an action meant for another subject", () => {
        expect(() => new MenuBinding({ key: "notes.entry", subject: "m1" }).requireSubject("m2")).toThrow(
            MenuSubjectChanged,
        );
    });
});
