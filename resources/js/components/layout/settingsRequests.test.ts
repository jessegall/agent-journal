// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { LayoutFormData, LayoutPartData } from "@generated/types/core";
import { holdsContract } from "@library/testing/pageRequests";
import type { SentRequest } from "@library/testing/pageRequests";
import { reset, save, switchMethod } from "@generated/routes/settings";

const sent: SentRequest[] = vi.hoisted(() => []);

vi.mock("@inertiajs/vue3", async () =>
  (await import("@library/testing/pageRequests")).recordingInertia(sent),
);

const { default: LayoutForm } = await import("@/components/Form/LayoutForm.vue");

// What the settings page fixes in each of a group's forms: the owner and group it saves, at the revision it read.
const connectedProjects = {
  owner: "Core",
  group: "connected_projects",
  revision: 0,
};
const remindersDomain = {
  owner: "Core",
  group: "domain_reminders",
  revision: 0,
};

function part(
  fields: Partial<LayoutPartData> &
    Pick<LayoutPartData, "tag" | "key" | "style">,
): LayoutPartData {
  return {
    size: null,
    text: null,
    detail: null,
    rows: [],
    children: [],
    tabs: [],
    ...fields,
  };
}

// A form of the settings page as SettingsIndex declares it, with one field.
function settingsForm(
  href: string,
  fixed: Record<string, string | number>,
  field: string,
  value: string,
): LayoutPartData {
  const form: LayoutFormData = { method: "POST", href, fixed, isKeyed: false, holdsSeen: false };

  return part({
    tag: "form", renderer: "core:components/Form/LayoutForm",
    key: "settings",
    style: "stack",
    form,
    children: [
      part({
        tag: "field", renderer: "core:components/Field/LayoutField",
        key: field,
        style: "toggle",
        field: { name: field, value } as LayoutPartData["field"],
      }),
    ],
  });
}

async function send(
  layoutPart: LayoutPartData,
): Promise<SentRequest | undefined> {
  await mount(LayoutForm, { props: { part: layoutPart } })
    .find("form")
    .trigger("submit");

  return sent.at(-1);
}

describe("the forms of the settings page, as the page sends them", () => {
  it("saves a group, switches a group on and resets a group", async () => {
    holdsContract(
      "settings-save",
      await send(
        settingsForm(save().url, connectedProjects, "remote_projects", "1"),
      ),
    );
    holdsContract(
      "settings-switch",
      await send(
        settingsForm(switchMethod().url, remindersDomain, "enabled", "1"),
      ),
    );
    holdsContract(
      "settings-reset",
      await send(
        settingsForm(reset().url, connectedProjects, "remote_projects", "0"),
      ),
    );
  });
  it.each([false, true])("keeps unanswered requests when holdsSeen is %s", async (holdsSeen) => {
    const original = settingsForm(save().url, { seenChange: "none" }, "remote_projects", "0");
    const form = { ...original.form!, isKeyed: true, holdsSeen };
    const view = mount(LayoutForm, { props: { part: { ...original, form } } });
    await view.get('[role="switch"]').trigger("click");
    await view.setProps({ part: { ...original, form: { ...form, fixed: { seenChange: "waiting" } } } });
    await view.get("form").trigger("submit");
    const first = sent.at(-1);

    expect(first?.body).toEqual({ remote_projects: "1", seenChange: holdsSeen ? "none" : "waiting" });
    expect(first?.headers?.["Idempotency-Key"]).toBeTruthy();
    await view.setProps({ part: { ...original, form: { ...form, fixed: { seenChange: "other" } } } });
    await view.get("form").trigger("submit");
    expect(sent.at(-1)).toEqual(first);
    view.unmount();
  });

});
