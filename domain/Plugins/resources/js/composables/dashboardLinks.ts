import { inject, provide, type InjectionKey } from "vue";
import { show } from "@generated/routes/plugins/dashboards";

/** Where a page of the open dashboard opens, by its key. */
export type DashboardLink = (page: string) => string;

const dashboardLinkKey: InjectionKey<DashboardLink> = Symbol("dashboardLink");

/** Gives every block on the page the address of the other pages of its dashboard. */
export function provideDashboardLink(address: { project: string; plugin: string }): void {
    provide(dashboardLinkKey, (page) => show.url(address, { query: { page } }));
}

/** The address of a page of the dashboard this block stands on. */
export function useDashboardLink(): DashboardLink {
    const link = inject(dashboardLinkKey);

    if (link === undefined) throw new Error("A block of a dashboard stands on the page of a dashboard.");

    return link;
}
