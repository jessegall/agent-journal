<script setup lang="ts">
import { dateTime } from "@shared/format";
import { Link } from "@inertiajs/vue3";
import PageActionButton from "@components/button/PageActionButton.vue";
import UsageBar from "@components/feedback/UsageBar.vue";
import LinkedText from "@components/text/LinkedText.vue";
import type { ReaderLineData } from "@/generated/types/core";
import { useShownPaths } from "@shared/shownPath";

/**
 * The lines of a reader's section, one under the other: each its text with a line under it, and at its right end a
 * value, such as a time or a number, cut short past half the line, and its action, such as Restore; a line about
 * something that fills up has a bar of how full it is, and a line about a record is a link to it, whole.
 */

// ----------[ Setup ]----------

defineProps<{
    lines: readonly ReaderLineData[];
    isInset?: boolean;
}>();

// ----------[ Composables ]----------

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
                    <template v-if="line.href">
                        <Link
                            :href="line.href"
                            class="text-text after:absolute after:inset-0"
                            v-text="shown(line.text)"
                        />
                    </template>
                    <template v-else>
                        <p class="whitespace-pre-wrap text-text"><LinkedText :text="shown(line.text)" /></p>
                    </template>
                    <template v-if="line.line">
                        <p class="text-small text-text-3" data-line-under v-text="shown(line.line)" />
                    </template>
                    <template v-if="line.time">
                        <p class="text-small text-text-3" data-line-under>{{ dateTime(line.time) }}</p>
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
