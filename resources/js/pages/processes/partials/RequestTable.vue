<script setup lang="ts">
import SearchField from "@components/form/SearchField.vue";
import { Link, usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import Button from "@components/button/Button.vue";
import ListPager from "@components/list/ListPager.vue";
import Select from "@components/form/Select.vue";
import { useListQuery } from "@shared/useListQuery";
import type { ShellRequestsPage } from "@shared/CoreTypes";
import type { RequestList, RequestSort } from "@generated/types/processes";
import HintText from "@components/Text/HintText.vue";

/**
 * The requests waiting for review: searched by exact operation, filtered by state, ordered by newest or by
 * operation, a page at a time.
 */
const props = defineProps<{
    list: RequestList;
    search: ShellRequestsPage["search"];
    status: ShellRequestsPage["status"];
    sort: ShellRequestsPage["sort"];
}>();
const page = usePage<{ errors: Record<string, string> }>();
const errors = computed(() => page.props.errors);
const { visit } = useListQuery();
const words = ref(props.search ?? "");

watch(
    () => props.search,
    (value) => (words.value = value ?? ""),
);

const statusOptions = computed(() => [
    { value: "", label: "All states" },
    ...props.list.statuses.map((status) => ({ value: status, label: status.replaceAll("_", " ") })),
]);

function sortBy(sort: RequestSort): void {
    visit({ sort, page: null });
}
</script>

<template>
    <section class="flex flex-col gap-2" aria-label="Requests" data-request-table>
        <h2 class="text-heading">Requests</h2>
        <form class="flex flex-wrap items-end gap-2" @submit.prevent="visit({ search: words, page: null })">
            <label class="flex flex-col gap-1">
                Exact operation
                <SearchField v-model="words" inset label="Exact operation" maxlength="120" :invalid="errors.search !== undefined" />
                <template v-if="errors.search">
                    <span role="alert">{{ errors.search }}</span>
                </template>
            </label>
            <label class="flex flex-col gap-1">
                State
                <Select
                    :model-value="status ?? ''"
                    :options="statusOptions"
                    @update:model-value="(chosen: string | null) => visit({ status: chosen, page: null })"
                />
            </label>
            <Button type="submit" variant="bordered">Search</Button>
        </form>
        <template v-if="list.items.length === 0">
            <p class="text-text-3">
                {{ list.hasRequests ? "No requests match these filters." : "No shell request is waiting." }}
            </p>
        </template>
        <template v-else>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr>
                            <th scope="col" class="p-2">
                                <Button variant="word" @click="sortBy(sort === 'operation' ? 'newest' : 'operation')"
                                    >Operation</Button
                                >
                            </th>
                            <th scope="col" class="p-2">Command</th>
                            <th scope="col" class="p-2">State</th>
                            <th scope="col" class="p-2">Next step</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template v-for="row in list.items" :key="row.id">
                            <tr class="border-t">
                                <td class="p-2">
                                    <Link :href="row.href">{{ row.operation }}</Link>
                                </td>
                                <td class="p-2">
                                    <code>{{ row.line }}</code>
                                </td>
                                <td class="p-2">{{ row.state }} · {{ row.pauseReason }}</td>
                                <td class="p-2">{{ row.next }}</td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </template>
        <HintText>{{ list.total }} requests</HintText>
        <ListPager :page="list.page" :last-page="list.lastPage" />
        <template v-if="errors.page">
            <p role="alert">{{ errors.page }}</p>
        </template>
    </section>
</template>
