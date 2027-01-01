// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import type { ReloadOptions } from "@inertiajs/core";
import { translate } from "@shared/translate";

const reload = vi.hoisted(() => vi.fn<(options: ReloadOptions) => void>());
const listeners = vi.hoisted(() => new Map<string, (payload?: unknown) => void>());

vi.mock("@shared/partialReloads", () => ({ reloadProps: reload }));
vi.mock("@shared/useViewerEvent", () => ({
    useViewerEvent: (event: string, listener: (payload?: unknown) => void) => listeners.set(event, listener),
}));

const { default: UsagesCard } = await import("./UsagesCard.vue");

const ASKED = { path: "src/Order.php", line: 6, column: 14, x: 10, y: 10 };
let view: VueWrapper;

type Sought = { handle: string; usagesOf: string; line: number; column: number; choice: number };

function asked(): Sought {
    return (reload.mock.calls.at(-1)![0].data as { search: Sought }).search;
}

async function answer(subjects: string[], rows: [string, number, string, string | null][]): Promise<void> {
    const usages = {
        subjects,
        rows: rows.map(([path, line, role, doubt]) => ({
            path,
            line,
            text: "new Invoice",
            marks: [4, 11],
            role,
            doubt,
        })),
        next: null,
        searched: 3,
        total: 3,
        skipped: 0,
        isReading: false,
        isCut: false,
    };
    const path = asked().handle;
    const sent = { type: "usages", path, filesKey: "p1", answer: { type: "usages", path, usages, refusal: null } };

    listeners.get(".CodeAnswerShown")!(sent);
    await nextTick();
}

function rows(): HTMLElement[] {
    return Array.from(document.body.querySelectorAll<HTMLElement>('[role="option"]'));
}

describe("UsagesCard", () => {
    beforeEach(async () => {
        reload.mockClear();
        view = mount(UsagesCard, { attachTo: document.body, props: { filesKey: "p1", asked: null } });
        await view.setProps({ asked: ASKED });
    });

    afterEach(() => {
        view.unmount();
        document.body.innerHTML = "";
    });

    it("asks about the place and lists the definition first and the possible places last", async () => {
        expect(asked()).toMatchObject({ usagesOf: "src/Order.php", line: 6, column: 13, choice: 0 });

        await answer(
            ["Billing\\Invoice"],
            [
                ["legacy.php", 2, "new", "no_namespace"],
                ["src/Order.php", 6, "new", null],
                ["src/Invoice.php", 4, "definition", null],
            ],
        );

        expect(rows().map((row) => row.firstElementChild!.textContent)).toEqual([
            "Invoice.php",
            "Order.php",
            "legacy.php",
        ]);

        rows()[1].click();

        expect(view.emitted("open")).toEqual([["src/Order.php", 6]]);
        expect(view.emitted("close")).toHaveLength(1);
    });

    it("asks again for the meaning someone chooses", async () => {
        await answer(["A\\Invoice", "B\\Invoice"], []);

        rows()[1].click();

        expect(asked()).toMatchObject({ choice: 1 });
    });

    it("shows why the file reader could not be loaded", async () => {
        const path = asked().handle;

        listeners.get(".CodeAnswerShown")!({
            type: "usages",
            path,
            filesKey: "p1",
            answer: { type: "usages", path, usages: null, refusal: "program_unavailable" },
        });
        await nextTick();

        expect(document.body.textContent).toContain(translate("code.frontend.files.program_unavailable"));
        expect(document.body.textContent).toContain(translate("code.frontend.files.program_unavailable_text"));
    });
});
