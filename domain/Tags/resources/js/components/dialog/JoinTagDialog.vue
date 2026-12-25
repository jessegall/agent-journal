<script setup lang="ts">
import { computed, ref, useId, useTemplateRef } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import ListBox from "@components/list/ListBox.vue";
import MenuSearchField from "@components/menu/MenuSearchField.vue";
import type { TagDialogData } from "@generated/types/tags";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";
import { keyOf } from "../../tagNames";
import TagChoice from "../TagChoice.vue";
import JoinButtons from "./JoinButtons.vue";
import JoinFacts from "./JoinFacts.vue";

/**
 * Joins a tag into another one: first the tag that stays, found by its name, then what the join does.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    content?: TagDialogData;
}>();

const LIST_ID = `join-${useId()}`;

// ----------[ State ]----------

const words = ref("");
const chosenId = ref<string | null>(null);
const activeId = ref<string | null>(null);
const isAsking = ref(false);
const list = useTemplateRef<InstanceType<typeof ListBox>>("list");

// ----------[ Composables ]----------

const { close } = useDialog();

// ----------[ Computed ]----------

const typed = computed(() => words.value.trim());
const choices = computed(() => props.content?.choices ?? []);
const found = computed(() => choices.value.filter((choice) => choice.key.includes(keyOf(typed.value))));
const chosen = computed(() => choices.value.find((choice) => choice.id === chosenId.value));
const into = computed(() => (isAsking.value ? chosen.value : undefined));

const title = computed(() =>
    into.value
        ? translate("tags.frontend.join.confirm", { name: props.content?.name, into: into.value.name })
        : props.content?.title,
);
</script>

<template>
    <OpenedDialog size="sm" :title="title">
        <template v-if="content && into">
            <JoinFacts :tag="content" :into="into" />
        </template>
        <template v-else-if="content">
            <div class="flex h-full flex-col gap-1.5 px-3 pt-3 pb-2" data-join-choices>
                <div class="rounded-field border border-border-2">
                    <MenuSearchField
                        v-model="words"
                        :label="translate('tags.frontend.join.search')"
                        :aria-controls="LIST_ID"
                        :aria-activedescendant="activeId ?? undefined"
                        @keydown="list?.controlKeys($event)"
                    />
                </div>
                <ListBox
                    :id="LIST_ID"
                    ref="list"
                    v-model:active-id="activeId"
                    size="bare"
                    class="min-h-0 flex-1 overflow-y-auto"
                    :label="content.title"
                >
                    <template v-for="choice in found" :key="choice.id">
                        <TagChoice
                            :id="`${LIST_ID}-${choice.id}`"
                            :tag="choice"
                            :words="typed"
                            :is-ticked="choice.id === chosenId"
                            :is-close="false"
                            is-single
                            @choose="chosenId = choice.id"
                        />
                    </template>
                    <template v-if="found.length === 0">
                        <p class="px-2 py-1.5 text-small text-text-3">{{ translate("tags.frontend.join.none") }}</p>
                    </template>
                </ListBox>
            </div>
        </template>
        <template #actions>
            <template v-if="into">
                <JoinButtons :into="into" @back="isAsking = false" />
            </template>
            <template v-else>
                <GhostButton @click="close">{{ translate("core.frontend.words.cancel") }}</GhostButton>
                <PrimaryButton :disabled="chosen === undefined" data-join-next @click="isAsking = true">
                    {{ translate("tags.frontend.join.next") }}
                </PrimaryButton>
            </template>
        </template>
    </OpenedDialog>
</template>
