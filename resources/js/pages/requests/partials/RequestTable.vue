<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useHostProp } from '@/framework/hostProp';
import { useSlotPath } from '@/framework/slotPath';
import { useViewInstance } from '@/framework/useWindowQuery';
import { setSlotFields } from '@/framework/windowState';
import Button from '@/components/library/Button.vue';
import Input from '@/components/library/Input.vue';
import Select from '@/components/library/Select.vue';
import type { RequestSort, RequestsPartialsRequestTable } from '@/generated/types/processes';

const props = defineProps<{ node: RequestsPartialsRequestTable }>();
const visit = usePage<{ errors: Record<string, string> }>();
const prop = useHostProp();
const instance = useViewInstance();
const slot = useSlotPath();
const search = ref('');
const view = computed(() => props.node.view);
const filters = computed(() => view.value.filters);
const paging = computed(() => view.value.paging);
const keys = computed(() => view.value.publicKeys);

watch(() => filters.value.search, (value) => { search.value = value ?? ''; }, { immediate: true });

function change(values: Record<string, string | number | null>): void {
    if (view.value.isPrivate && instance !== null && slot !== null) {
        setSlotFields(instance, slot, Object.fromEntries(
            Object.entries(values).map(([field, value]) => [field, value ?? undefined]),
        ));
        router.reload({ only: [prop], preserveScroll: true, preserveErrors: true });
        return;
    }

    const url = new URL(visit.url, window.location.origin);

    for (const [key, value] of Object.entries(values)) {
        if (value === null || value === '') {
            url.searchParams.delete(key);
            continue;
        }

        url.searchParams.set(key, String(value));
    }

    router.visit(url, { only: [prop], preserveScroll: true, preserveState: true, preserveErrors: true });
}

function errorFor(field: string): string | undefined {
    const name = view.value.isPrivate ? `${instance}.${slot}.${field}` : field;
    return visit.props.errors[name];
}

function sortBy(sort: RequestSort): void {
    change({ [keys.value.sort]: sort, [paging.value.parameter]: null });
}

const statusOptions = computed(() => [
    { value: '', label: 'All states' },
    ...view.value.statuses.map((status) => ({ value: status, label: status.replaceAll('_', ' ') })),
]);

function setStatus(status: string | null): void {
    change({ [keys.value.status]: status, [paging.value.parameter]: null });
}
</script>

<template>
    <section class="flex flex-col gap-2" aria-label="Requests">
        <h2 class="text-heading">Requests</h2>
        <form class="flex flex-wrap items-end gap-2" @submit.prevent="change({
            [keys.search]: search,
            [paging.parameter]: null,
        })">
            <label class="flex flex-col gap-1">
                Exact operation
                <Input v-model="search" type="search" maxlength="120" :invalid="errorFor(keys.search) !== undefined" />
                <span v-if="errorFor(keys.search)" role="alert">{{ errorFor(keys.search) }}</span>
            </label>
            <label class="flex flex-col gap-1">
                State
                <Select :model-value="filters.status ?? ''" :options="statusOptions" @update:model-value="setStatus" />
            </label>
            <Button type="submit" variant="bordered">Search</Button>
        </form>
        <p v-if="view.rows.length === 0" class="text-text-3">
            {{ view.hasRequests ? 'No requests match these filters.' : 'No command request is waiting.' }}
        </p>
        <div v-else class="overflow-x-auto">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr>
                        <th scope="col" class="p-2">
                            <Button variant="word" @click="sortBy(filters.sort === 'operation' ? 'newest' : 'operation')">
                                Operation
                            </Button>
                        </th>
                        <th scope="col" class="p-2">Command</th>
                        <th scope="col" class="p-2">State</th>
                        <th scope="col" class="p-2">Next step</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in view.rows" :key="row.id" class="border-t">
                        <td class="p-2"><Link :href="row.href">{{ row.operation }}</Link></td>
                        <td class="p-2"><code>{{ row.line }}</code></td>
                        <td class="p-2">{{ row.state }} · {{ row.pauseReason }}</td>
                        <td class="p-2">{{ row.next }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <nav class="flex flex-wrap items-center gap-2" aria-label="Request pages">
            <span>{{ view.total }} requests · Page {{ paging.page }} of {{ paging.lastPage }}</span>
            <Button size="sm" :disabled="paging.page <= 1" @click="change({ [paging.parameter]: paging.page - 1 })">
                Previous
            </Button>
            <Button size="sm" :disabled="paging.page >= paging.lastPage"
                @click="change({ [paging.parameter]: paging.page + 1 })">
                Next
            </Button>
            <Button size="sm" :disabled="paging.page >= paging.lastPage"
                @click="change({ [paging.parameter]: paging.lastPage })">
                Last
            </Button>
        </nav>
        <p v-if="errorFor(paging.parameter)" role="alert">{{ errorFor(paging.parameter) }}</p>
    </section>
</template>
