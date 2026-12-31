// @vitest-environment happy-dom
import { expect, it, vi } from "vitest";
import { effectScope, ref, toRaw } from "vue";
import { ownFile, useOwnFiles } from "./ownFiles";

it("swaps a chosen file for a copy with its bytes, which stays when the file on disk can no longer be read", async () => {
    const chosen = new File(["12345"], "shot.png", { type: "image/png", lastModified: 7 });
    const files = ref<File[]>([]);
    effectScope().run(() => useOwnFiles(files));

    files.value = [chosen];
    await vi.waitFor(() => expect(toRaw(files.value[0])).not.toBe(chosen));
    chosen.arrayBuffer = () => Promise.reject(new Error("The file is gone."));

    const [copy] = files.value;

    expect({ name: copy.name, type: copy.type, lastModified: copy.lastModified }).toEqual({
        name: "shot.png",
        type: "image/png",
        lastModified: 7,
    });
    expect(await copy.text()).toBe("12345");
    expect(ownFile(chosen)).toBe(toRaw(copy));
});

it("keeps a file that cannot be read as it was chosen", async () => {
    vi.spyOn(console, "warn").mockImplementation(() => undefined);
    const chosen = new File(["12345"], "shot.png");
    chosen.arrayBuffer = () => Promise.reject(new Error("The file is gone."));
    const files = ref([chosen]);

    effectScope().run(() => useOwnFiles(files));

    await vi.waitFor(() => expect(console.warn).toHaveBeenCalled());
    expect(files.value).toEqual([chosen]);
    expect(ownFile(chosen)).toBe(chosen);
});
