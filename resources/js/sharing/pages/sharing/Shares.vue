<script setup lang="ts">
import ChipButton from "@library/ChipButton";
import { Link, router, setLayoutProps } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import Button from "@library/Button";
import EmptyState from "@library/EmptyState";
import Input from "@library/Input";
import ListRow from "@library/ListRow";
import PageHeader from "@library/PageHeader";
import { useListQuery } from "@library/useListQuery";
import { share as shareRoute } from "@generated/routes/sharing";
import type { SharesPage } from "@library/CoreTypes";
import type { ShareRowData } from "@generated/types/sharing";

/**
 * The owner's shares and proposals, newest first, by state, record type, gateway and expiry; Show more adds the older
 * ones below.
 */
const props = defineProps<{ filters: SharesPage["filters"]; shares: NonNullable<SharesPage["shares"]> }>();
const { visit } = useListQuery();

setLayoutProps({ title: "Shares" });

const STATES = ["proposed", "pending", "active", "failed", "revoked", "expired"];
const shown = ref<ShareRowData[]>([...props.shares.rows]);
watch(
    () => props.shares,
    (shares) => (shown.value = props.filters.after === null ? [...shares.rows] : [...shown.value, ...shares.rows]),
);

const isFiltered = () =>
    props.filters.status !== undefined ||
    props.filters.rootType !== null ||
    props.filters.gateway !== null ||
    props.filters.expiresBefore !== null;

function detailOf(row: ShareRowData): string {
    return [row.rootType, row.gatewayKey, `expires ${row.expiresAt.slice(0, 10)}`].filter(Boolean).join(" · ");
}

function showMore(): void {
    if (props.shares.after !== null)
        router.reload({ data: { after: props.shares.after }, only: ["shares", "filters"] });
}
</script>

<template>
    <div class="h-full overflow-y-auto" scroll-region>
        <PageHeader title="Shares" />
        <div class="flex flex-wrap items-end gap-3 px-4 pb-3" data-share-filters>
            <div class="flex gap-2">
                <ChipButton
                    shape="pill"
                    :pressed="filters.status === undefined"
                    @click="visit({ state: null, after: null })"
                    >Any</ChipButton
                >
                <template v-for="state in STATES" :key="state">
                    <ChipButton
                        shape="pill"
                        :pressed="filters.status === state"
                        @click="visit({ state, after: null })"
                        >{{ state }}</ChipButton
                    >
                </template>
            </div>
            <Input
                :model-value="filters.rootType ?? ''"
                aria-label="Record type"
                placeholder="Record type"
                @change="(event: Event) => visit({ rootType: (event.target as HTMLInputElement).value, after: null })"
            />
            <Input
                :model-value="filters.gateway ?? ''"
                aria-label="Gateway"
                placeholder="Gateway"
                @change="(event: Event) => visit({ gateway: (event.target as HTMLInputElement).value, after: null })"
            />
            <Input
                :model-value="filters.expiresBefore ?? ''"
                aria-label="Expires before"
                placeholder="Expires before"
                @change="
                    (event: Event) => visit({ expiresBefore: (event.target as HTMLInputElement).value, after: null })
                "
            />
        </div>
        <template v-if="shown.length === 0 && isFiltered()">
            <EmptyState title="No share matches these filters.">
                <Button
                    size="small"
                    @click="visit({ state: null, rootType: null, gateway: null, expiresBefore: null, after: null })"
                    >Show all shares</Button
                >
            </EmptyState>
        </template>
        <template v-else-if="shown.length === 0">
            <EmptyState title="No shares yet." />
        </template>
        <template v-else>
            <ul role="list" data-shares>
                <template v-for="row in shown" :key="row.id">
                    <li>
                        <Link :href="shareRoute.url(row.id)" class="block">
                            <ListRow variant="two" opens>
                                <template #title>{{ row.isProposal ? "Proposal" : "Share" }} {{ row.number }}</template>
                                <template #subline>{{ detailOf(row) }}</template>
                                <template #trail
                                    ><span class="text-text-3">{{ row.status }}</span></template
                                >
                            </ListRow>
                        </Link>
                    </li>
                </template>
            </ul>
            <template v-if="shares.after !== null">
                <div class="px-4 py-3"><Button size="small" @click="showMore">Show more</Button></div>
            </template>
        </template>
    </div>
</template>
