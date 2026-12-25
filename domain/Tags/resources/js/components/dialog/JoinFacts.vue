<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import type { JoinChoiceData, TagDialogData } from "@generated/types/tags";
import { translate } from "@shared/translate";

/**
 * What joining two tags does: how many records move, which tag goes, which one stays and that it is for good.
 */

// ----------[ Setup ]----------

defineProps<{
    tag: TagDialogData;
    into: JoinChoiceData;
}>();
</script>

<template>
    <div class="flex flex-col gap-4 px-4 py-3.5" data-join-facts>
        <FactList fixed-terms>
            <FactItem :term="translate('tags.frontend.join.moves')">
                {{ translate("tags.frontend.join.records", { count: tag.count }) }}
            </FactItem>
            <FactItem :term="translate('tags.frontend.join.goes')">{{ tag.name }}</FactItem>
            <FactItem :term="translate('tags.frontend.join.stays')">
                {{ into.name }}
                <span class="pl-3 text-text-3">
                    {{ translate("tags.frontend.join.records", { count: into.joinedCount }) }}
                </span>
            </FactItem>
        </FactList>
        <p class="m-0 flex items-center gap-2 text-field text-tone-warn">
            <Icon name="warning" :size="14" />
            {{ translate("tags.frontend.join.no_undo") }}
        </p>
    </div>
</template>
