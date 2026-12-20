<script setup lang="ts">
import { computed, ref } from "vue";
import Tabs from "@components/tabs/Tabs.vue";
import { translate } from "@shared/translate";
import CompareColumn from "./CompareColumn.vue";

/**
 * Two versions of a text side by side, after two users changed the same words. You keep one; the other stays in the
 * history.
 */

// ----------[ Types ]----------

interface ComparedText {
    name: string;
    body: string;
}

// ----------[ Setup ]----------

const props = defineProps<{
    yours: ComparedText;
    other: ComparedText;
}>();

const emit = defineEmits<{
    keepYours: [];
    keepOther: [];
}>();

// ----------[ State ]----------

const shown = ref("yours");

// ----------[ Computed ]----------

const tabs = computed(() => [
    { key: "yours", label: translate("core.frontend.editor.yours") },
    { key: "other", label: props.other.name },
]);
</script>

<template>
    <div class="flex h-full min-h-0 flex-col" data-compare-view>
        <Tabs
            v-model="shown"
            :tabs="tabs"
            :label="translate('core.frontend.editor.compare')"
            class="flex-none px-4 min-[760px]:hidden"
        />
        <div class="flex min-h-0 flex-1 divide-x divide-line">
            <CompareColumn
                :name="yours.name"
                :owner="translate('core.frontend.editor.yours')"
                :keep-label="translate('core.frontend.editor.keep_yours')"
                :before="other.body"
                :after="yours.body"
                :class="{ 'max-[760px]:hidden': shown !== 'yours' }"
                @keep="emit('keepYours')"
            />
            <CompareColumn
                :name="other.name"
                :owner="other.name"
                :keep-label="translate('core.frontend.editor.keep_other')"
                :before="yours.body"
                :after="other.body"
                :class="{ 'max-[760px]:hidden': shown !== 'other' }"
                @keep="emit('keepOther')"
            />
        </div>
    </div>
</template>
