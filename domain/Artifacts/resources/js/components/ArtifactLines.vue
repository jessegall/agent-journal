<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import ActorAvatar from "@components/icon/ActorAvatar.vue";
import Icon from "@components/icon/Icon.vue";
import HoverItemMenu from "@components/list/HoverItemMenu.vue";
import { dayTime } from "@shared/format";
import ColumnNames from "@components/list/ColumnNames.vue";
import { translate } from "@shared/translate";
import type { ArtifactListItemData } from "@generated/types/artifacts";

/**
 * The artifacts of the list under the names of their columns, each with its menu; on a phone the title over its facts.
 */

// ----------[ Setup ]----------

defineProps<{
    items: ArtifactListItemData[];
}>();

const COLUMNS =
    "grid grid-cols-[32px_minmax(0,1fr)_auto] items-center gap-3 pr-12 pl-4 @min-[860px]:grid-cols-[32px_minmax(0,1fr)_88px_140px_160px_96px] @min-[860px]:gap-4 @min-[860px]:pl-7";
</script>

<template>
    <div class="pb-4">
        <ColumnNames
            :class="COLUMNS"
            :names="[
                translate('artifacts.frontend.column.artifact'),
                translate('artifacts.frontend.column.type'),
                translate('artifacts.frontend.column.maker'),
                translate('artifacts.frontend.column.project'),
                translate('artifacts.frontend.column.updated'),
            ]"
        />
        <template v-for="item in items" :key="item.key">
            <div class="group/item relative">
                <Link
                    :href="item.href!"
                    class="h-16 rounded-field text-body text-text-2 hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
                    :class="COLUMNS"
                    :data-context-menu="item.contextMenu?.mark"
                    data-artifact-line
                >
                    <span class="grid size-8 flex-none place-items-center rounded-control bg-chip text-text-2">
                        <Icon :name="item.icon!" :size="16" />
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-empty leading-5 font-medium text-text">{{ item.label }}</span>
                        <span class="block truncate text-text-3 @max-[860px]:hidden">{{ item.line }}</span>
                        <span class="block truncate text-text-3 @min-[860px]:hidden">
                            {{ item.type }} · {{ item.maker }}
                        </span>
                    </span>
                    <span class="truncate @max-[860px]:hidden">{{ item.type }}</span>
                    <span class="flex min-w-0 items-center gap-2 @max-[860px]:hidden">
                        <ActorAvatar :name="item.maker" />
                        <span class="truncate">{{ item.maker }}</span>
                    </span>
                    <span class="truncate @max-[860px]:hidden">{{ item.project }}</span>
                    <span class="text-right whitespace-nowrap text-text-3 tabular-nums">
                        {{ dayTime(item.time, new Date()) }}
                    </span>
                </Link>
                <template v-if="item.contextMenu !== null">
                    <HoverItemMenu class="right-2" :mark="item.contextMenu.mark" :subject="item.label" />
                </template>
            </div>
        </template>
    </div>
</template>
