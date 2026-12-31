<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import type { FindingCodeData, FindingListData, FindingMarkData } from "@generated/types/plugins";

/**
 * The lines of the open file with a finding of the list, each with what the check says of it, or else what it belongs to;
 * the open one stands out.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    list: FindingListData;
    code: FindingCodeData | null;
    hrefOf: (id: string) => string;
}>();

// ----------[ Computed ]----------

const open = computed(() => props.list.open);
const lines = computed(() => open.value?.marks.filter((mark) => mark.isListed) ?? []);
const names = computed(() => (props.code?.path === open.value?.path ? (props.code?.names ?? []) : []));

// ----------[ Methods ]----------

function nameOf(mark: FindingMarkData): string {
    return names.value[mark.line] ?? (props.list.rule === null ? mark.rule : "");
}
</script>

<template>
    <ul class="m-0 list-none p-0">
        <template v-for="line in lines" :key="line.id">
            <li>
                <Link
                    :href="hrefOf(line.id)"
                    :only="['list']"
                    preserve-state
                    preserve-scroll
                    class="-mx-1 flex h-7 items-center gap-2.5 rounded-control pr-2 pl-3 font-mono text-small outline-none hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
                    :class="line.id === open?.id ? 'bg-sel text-text' : 'text-text-2'"
                    :aria-current="line.id === open?.id ? 'true' : undefined"
                    data-finding-list-line
                >
                    <span
                        class="w-8 flex-none text-right tabular-nums"
                        :class="line.isNew ? 'text-tone-warn' : 'text-text-3'"
                    >
                        {{ line.line }}
                    </span>
                    <span class="truncate">{{ line.text || nameOf(line) }}</span>
                </Link>
            </li>
        </template>
    </ul>
</template>
