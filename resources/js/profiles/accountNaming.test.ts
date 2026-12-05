import { describe, expect, it, vi } from "vitest";
import { reactive } from "vue";
import { declaredStyles } from "@shared/testing/driverStyles";

type Projection = (props: { layout?: unknown }) => unknown;

const submitted: Array<{
    projection: Projection;
    route: unknown;
    body: unknown;
}> = [];

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { drivers: declaredStyles } }),
    useForm: (fields: Record<string, unknown>) => {
        let sent: () => unknown = () => fields;
        const form = reactive({
            ...fields,
            errors: {} as Record<string, string>,
            clearErrors: () => undefined,
            transform: (shape: () => unknown) => {
                sent = shape;

                return form;
            },
            optimistic: (projection: Projection) => ({
                submit: (route: unknown) => submitted.push({ projection, route, body: sent() }),
            }),
        });

        return form;
    },
}));
vi.mock("@generated/routes/accounts", () => ({
    rename: (account: unknown) => ({ account }),
}));
vi.mock("@shared/usePageChanges", () => ({ formSendingHooks: () => ({}) }));

const { useAccountNaming } = await import("./accountNaming");

const layout = {
    title: "Accounts",
    items: [
        { key: "account-1", label: "Work" },
        { key: "account-2", label: "Home" },
    ],
};

describe("useAccountNaming", () => {
    it("shows the new name in the account list at once through form optimism", () => {
        const { naming, save } = useAccountNaming(() => ({
            id: "account-1",
            label: "Work",
            nameRevision: 3,
        }));
        naming.label = "  Office  ";

        save(() => undefined);

        expect(submitted[0].body).toEqual({ label: "Office", seenRevision: 3 });
        expect(submitted[0].projection({ layout })).toEqual({
            layout: {
                ...layout,
                items: [
                    { key: "account-1", label: "Office" },
                    { key: "account-2", label: "Home" },
                ],
            },
        });
    });

    it("changes nothing on a page that lists no accounts", () => {
        const { naming, save } = useAccountNaming(() => ({
            id: "account-1",
            label: "Work",
            nameRevision: 3,
        }));
        naming.label = "Office";

        save(() => undefined);

        expect(submitted.at(-1)?.projection({})).toEqual({});
    });
});
