// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { translate } from "@/shared/translate";

vi.mock("@inertiajs/vue3", async () => (await import("@shared/testing/inertiaPage")).standInInertia());

const { default: ChartCard } = await import("./ChartCard.vue");

const UPDATES = `lines apart: Records read are back up in 46
Update | Queries | Records read
44 | 139766 | 610824
45 | 141514 | 616495
46 | 143258 | 690056`;

let view: VueWrapper;

afterEach(() => view.unmount());

function drawn(code: string, isWriting = false) {
    view = mount(ChartCard, { props: { code, isWriting }, attachTo: document.body });

    return view;
}

const textsOf = (selector: string) => view.findAll(selector).map((found) => found.text());
const values = () => textsOf("[data-chart-value]");
const tip = () => view.find("[data-chart-tip]").text();
const area = () => view.find("[data-chart-area]");

/** Points at a share of the width of the places, from 0 to 1. */
async function pointAt(share: number, event = "pointermove", pointerType = "mouse") {
    const spots = view.find("[data-chart-spots]").element;

    vi.spyOn(spots, "getBoundingClientRect").mockReturnValue({ left: 0, width: 300 } as DOMRect);
    await area().trigger(event, { clientX: share * 300, pointerType });
}

describe("a chart of lines", () => {
    it("shows the numbers of the last place beside the names", () => {
        drawn(UPDATES);

        expect(values()).toEqual(["143,258", "690,056"]);
        expect(tip()).toBe("46");
        expect(view.find("[data-chart-foot]").text()).toBe(translate("core.frontend.reading.chart.not_from_zero"));
    });

    it("shows those of the place the pointer is over, and the last again once it leaves", async () => {
        drawn(UPDATES);
        await pointAt(0.1);

        expect(values()).toEqual(["139,766", "610,824"]);
        expect(tip()).toBe("44");

        await area().trigger("pointerleave");

        expect(tip()).toBe("46");
    });

    it("keeps the place a finger tapped", async () => {
        drawn(UPDATES);
        await pointAt(0.5, "pointerdown", "touch");
        await area().trigger("pointerleave");

        expect(tip()).toBe("45");
    });

    it("moves the place with the arrow keys", async () => {
        drawn(UPDATES);
        await area().trigger("keydown", { key: "ArrowLeft" });

        expect(values()).toEqual(["141,514", "616,495"]);

        await area().trigger("keydown", { key: "Home" });
        await area().trigger("keydown", { key: "ArrowLeft" });

        expect(tip()).toBe("44");
    });

    it("hides what a name draws, and keeps the other names as they were", async () => {
        drawn("lines: T\nA | B | C\n1 | 2 | 8\n2 | 4 | 6");
        const lines = () => view.findAll("[data-chart-series]").map((series) => series.classes("invisible"));
        const marks = textsOf("[data-chart-line-value]");

        await view.findAll("[data-chart-name]")[0].trigger("click");

        expect(lines()).toEqual([true, false]);
        expect(textsOf("[data-chart-line-value]")).toEqual(marks);
        expect(values()).toEqual(["6"]);
    });

    it("breaks its line at a missing number", () => {
        drawn("lines: T\nA | B\n1 | 2\n2 | -\n3 | 4");

        expect(view.findAll("[data-chart-point]")).toHaveLength(2);
        expect(view.find("[data-chart-series] path").attributes("d")!.match(/M/g)).toHaveLength(2);
        expect(view.find("[data-chart-table-button]").exists()).toBe(true);
    });

    it("turns into its numbers as a table, and back", async () => {
        drawn(UPDATES);
        await view.find("[data-chart-table-button]").trigger("click");

        expect(textsOf("[data-chart-table] th")).toEqual(["Update", "Queries", "Records read"]);
        expect(textsOf("[data-chart-table] tbody tr:last-child td")).toEqual(["46", "143,258", "690,056"]);

        await view.find("[data-chart-table-button]").trigger("click");

        expect(view.find("[data-chart-table]").exists()).toBe(false);
    });

    it("opens on the whole screen with the same place and names", async () => {
        drawn(UPDATES);
        await area().trigger("keydown", { key: "ArrowLeft" });
        await view.find("[data-chart-large]").trigger("click");

        const large = document.querySelector("[data-chart-window]")!;

        expect(large.querySelector("[data-chart-tip]")!.textContent!.trim()).toBe("45");
    });

    it("stands large with one place", () => {
        drawn("lines: T\nUpdate | Queries\n46 | 143258");

        expect(view.find("[data-chart-one]").text()).toMatch(/Queries\s*143,258.*Update 46/);
    });
});

describe("the other kinds", () => {
    it("draws a column for each name at each place", () => {
        drawn("columns: T\nA | B | C\n1 | 2 | 8\n2 | 4 | 6");

        expect(view.findAll("[data-chart-column]").map((column) => column.attributes("style"))).toEqual([
            "height: 25%;",
            "height: 100%;",
            "height: 50%;",
            "height: 75%;",
        ]);
    });

    it("shows eight bars and the rest after a press, with several names under each other", async () => {
        const rows = Array.from({ length: 11 }, (_, at) => `n${at} | ${at + 1} | 1`);

        drawn(`bars: T\nName | A | B\n${rows.join("\n")}`);

        expect(view.findAll("[data-chart-bar]")).toHaveLength(8);
        expect(
            view
                .find("[data-chart-bar]")
                .findAll("[data-chart-value]")
                .map((value) => value.text()),
        ).toEqual(["1", "1"]);
        expect(view.find("[data-chart-more]").text()).toContain("3");

        await view.find("[data-chart-more]").trigger("click");

        expect(view.findAll("[data-chart-bar]")).toHaveLength(11);
    });

    it("shows the parts of one whole with their numbers", () => {
        drawn("share: T\nType | Files\nPHP | 18716\nVue | 1486\nNone | 0");

        expect(view.findAll("[data-chart-part]")).toHaveLength(2);
        expect(values()).toEqual(["18,716", "1,486", "0"]);
    });

    it("shows the numbers of one of several wholes on pointing and by key", async () => {
        drawn("share: T\nDomain | PHP | Vue\nChat | 952 | 206\nTasks | 424 | 9");

        expect(values()).toEqual([]);

        await view.findAll("[data-chart-whole]")[1].trigger("pointerenter", { pointerType: "mouse" });

        expect(values()).toEqual(["424", "9"]);

        await area().trigger("keydown", { key: "ArrowUp" });

        expect(values()).toEqual(["952", "206"]);
    });
});

describe("a chart that cannot be drawn", () => {
    it("is its table as written, with why", () => {
        drawn("lines: Queries\nUpdate | Queries\n45 | 141514\n46 | still measuring");

        expect(textsOf("[data-chart-table] td")).toEqual(["45", "141514", "46", "still measuring"]);
        expect(view.find("[data-chart-why]").text()).toBe(
            translate("core.frontend.reading.chart.problem.number", { written: "still measuring" }),
        );
    });

    it("turns nothing that is written into markup", () => {
        drawn("bars: <img src=x onerror=alert(1)>\nName | <b>N</b>\n<script>x</script> | 1");

        expect(view.find("img").exists() || view.find("script").exists() || view.find("b img").exists()).toBe(false);
        expect(view.find("h4").text()).toBe("<img src=x onerror=alert(1)>");
    });
});

it("is a grey frame under its title while it is being written", async () => {
    drawn("lines apart: Back up\nUpdate | Queries | Records\n4", true);

    expect(view.find("h4").text()).toBe("Back up");
    expect(view.findAll("[data-skeleton-bar]")).toHaveLength(2);

    await view.setProps({ isWriting: false, code: "lines: Back up\nUpdate | Queries\n44 | 1\n45 | 2" });

    expect(view.find("[data-chart-skeleton]").exists()).toBe(false);
});
