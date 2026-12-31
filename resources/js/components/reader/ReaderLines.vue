<script setup lang="ts">
import { dateTime, timeAgo } from "@shared/format";
import PageActionButton from "@components/button/PageActionButton.vue";
import ListItemFacts from "@components/list/ListItemFacts.vue";
import ReaderLineText from "@components/reader/ReaderLineText.vue";
import UsageBar from "@components/feedback/UsageBar.vue";
import type { ReaderLineData } from "@/generated/types/core";
import { useNow } from "@shared/useNow";
import { useShownPaths } from "@shared/shownPath";

/**
 * The lines of a reader's section, one under the other: each its text with a line under it, and at its right end a
 * value, such as a time or a number, cut short past half the line, and its action, such as Restore; a line about
 * something that fills up has a bar of how full it is, a line about a record is a link to it, whole, and a line with
 * facts, such as a task's, shows them under its text.
 */

// ----------[ Setup ]----------

defineProps<{
    lines: readonly ReaderLineData[];
    isInset?: boolean;
}>();

// ----------[ Composables ]----------

const now = useNow();
const { shown } = useShownPaths();
</script>

<template>
    <ol class="text-body">
        <template v-for="(line, index) in lines" :key="index">
            <li
                class="relative flex min-h-5 items-center gap-3 border-t border-line py-2.5"
                :class="{ 'px-6': isInset, 'hover:bg-hover': line.href }"
            >
                <div class="min-w-0 flex-1">
                    <ReaderLineText :text="line.text" :href="line.href" />
                    <template v-if="line.line">
                        <p
                            class="text-small whitespace-pre-line text-text-3"
                            data-line-under
                            v-text="shown(line.line)"
                        />
                    </template>
                    <template v-if="line.facts">
                        <ListItemFacts
                            class="mt-1 text-small text-text-3"
                            :facts="line.facts"
                            shows-priority
                            shows-details
                            draws-priority
                        />
                    </template>
                    <template v-if="line.time">
                        <p
                            class="text-small text-text-3"
                            :title="dateTime(line.time)"
                            data-line-under
                            v-text="timeAgo(line.time, now)"
                        />
                    </template>
                    <template v-if="line.usage">
                        <UsageBar class="mt-1.5" v-bind="line.usage" small />
                    </template>
                </div>
                <template v-if="line.note">
                    <span
                        class="max-w-1/2 flex-none truncate text-small text-text-3"
                        :title="line.note"
                        data-line-value
                        v-text="line.note"
                    />
                </template>
                <template v-if="line.action">
                    <PageActionButton :action="line.action" />
                </template>
            </li>
        </template>
    </ol>
</template>
