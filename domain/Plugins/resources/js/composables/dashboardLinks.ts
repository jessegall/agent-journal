import { inject, provide, type InjectionKey } from "vue";

/** Where a page of the open dashboard opens, by its key. */
export type DashboardLink = (page: string) => string;

const dashboardLinkKey: InjectionKey<DashboardLink> = Symbol("dashboardLink");

/** A block of a dashboard was drawn outside the page of a dashboard. */
export class DashboardLinkMissing extends Error {
    constructor() {
        super("A block of a dashboard stands on the page of a dashboard.");
    }
}

/** Gives every block below the address of the other pages of its dashboard, which is that of the dashboard with their key. */
export function provideDashboardLink(address: () => string): void {
    provide(dashboardLinkKey, (page) => `${address()}?page=${encodeURIComponent(page)}`);
}

/** The address of a page of the dashboard this block stands on. */
export function useDashboardLink(): DashboardLink {
    const link = inject(dashboardLinkKey);

    if (link === undefined) throw new DashboardLinkMissing();

    return link;
}
