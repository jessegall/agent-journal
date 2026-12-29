import { expect, it } from "vitest";
import type { ChildCardData, PageComponentData, PagePanelData } from "@generated/types/core";
import { cardInPanel } from "./cardInPanel";

const LIST: PageComponentData = { owner: "chat", path: "components/panel/StartedAgentsPanel" };
const AGENT: PageComponentData = { owner: "chat", path: "pages/started-agent/Show" };
const card = { key: "subagents", place: "tabs", component: LIST } as ChildCardData;

/** The panel as each answer of the server brings it anew, so its component is never the same object as that of the card. */
function panel(openKey: string, component: PageComponentData): PagePanelData {
    return { openKey, component: { ...component } } as PagePanelData;
}

it("shows the card whose tab is open", () => {
    expect(cardInPanel([card], panel("subagents", LIST))).toBe(card);
});

it("gives way to the page of an agent that opens under the same tab", () => {
    expect(cardInPanel([card], panel("subagents", AGENT))).toBeUndefined();
});

it("leaves a card that floats, and one whose tab is closed", () => {
    expect(cardInPanel([{ ...card, place: "window" }], panel("subagents", LIST))).toBeUndefined();
    expect(cardInPanel([card], panel("tasks", LIST))).toBeUndefined();
});
