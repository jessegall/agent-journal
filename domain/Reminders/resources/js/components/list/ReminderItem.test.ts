// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import type { ReminderListItemData } from "@generated/types/reminders";
import { expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({ Link: { props: ["href"], template: "<a :href='href'><slot /></a>" } }));

const { default: ReminderItem } = await import("./ReminderItem.vue");

it("shows when the reminder is due and its state", () => {
    const item = {
        key: "r1",
        label: "Renew the certificate",
        line: null,
        href: "/reminders/r1",
        icon: "clock",
        iconStatus: null,
        iconStatusLabel: null,
        isUnread: false,
        lineType: null,
        section: null,
        contextMenu: null,
        actions: [],
        dueAt: "2026-11-03T12:19:00+00:00",
        state: "Waiting",
    } satisfies ReminderListItemData;
    const row = mount(ReminderItem, { props: { item } });

    expect(row.get("time").attributes("datetime")).toBe(item.dueAt);
    expect(row.get("[data-reminder-state]").text()).toBe("Waiting");
});
