import { reactive } from "vue";
import { expect, it, vi } from "vitest";

const page = reactive({ props: { errors: {} as Record<string, string> } });

vi.mock("@inertiajs/vue3", () => ({ usePage: () => page }));

const { usePageError } = await import("./usePageError");

it("reads the error of the field it names, and none for another", () => {
    page.props.errors = { folder: "That folder is not there.", repository: "Not importable." };

    expect(usePageError("folder").value).toBe("That folder is not there.");
    expect(usePageError("token").value).toBeUndefined();
});

it("is gone after a good try", () => {
    const error = usePageError("folder");
    page.props.errors = { folder: "That folder is not there." };
    expect(error.value).toBe("That folder is not there.");

    page.props.errors = {};

    expect(error.value).toBeUndefined();
});
