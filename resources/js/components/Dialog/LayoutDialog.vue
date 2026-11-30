<script setup lang="ts">
import { router, usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import Button from "@/components/library/Button.vue";
import { useGuidedCreation } from "@/components/creation/guidedCreation";
import Dialog from "@/components/library/Dialog.vue";
import DraftedBanner from "@/components/library/DraftedBanner.vue";
import Icon from "@/components/library/Icon.vue";
import MenuGroup from "@/components/library/MenuGroup.vue";
import MenuItem from "@/components/library/MenuItem.vue";
import MenuItemLabel from "@/components/library/MenuItemLabel.vue";
import MenuItemSub from "@/components/library/MenuItemSub.vue";
import SplitButton from "@/components/library/SplitButton.vue";
import { textOf } from "@/components/ComponentView/componentNode";
import type { LayoutDialog } from "@/generated/types/core";
import LayoutConfirmation from "@/components/layout/LayoutConfirmation.vue";
import ComponentView from "@/components/ComponentView/ComponentView.vue";
import { provideFormDraft, provideFormSent } from "@/components/layout/layoutForm";

// A dialog of a declared layout: its opener opens it, its form sends through its own submission and keeps its draft,
// and an accepted form closes it with a toast that may offer Undo. A noun with a draft producer adds the guided entry,
// shown in a page header as a split button.
const props = defineProps<{ node: LayoutDialog }>();
const page = usePage();
const isOpen = ref(false);
const isConfirmed = ref(false);
const { ask } = useGuidedCreation();
const drafted = ref<{ agent: string; fields: Record<string, string> } | null>(
  null,
);
const draftedFields = ref<Record<string, string> | null>(null);
const opener = computed(() => props.node.opener);
const form = computed(() => props.node.form);
const ways = computed(() => props.node.dialog.ways);
const guidedFooter = computed(() =>
  ways.value === undefined
    ? "Answer questions instead"
    : `${ways.value.guided} instead`,
);

function openFromOpener(event: MouseEvent): void {
  const isItem =
    (event.target as Element).closest('[role^="menuitem"]') !== null;

  if ("action" in opener.value || isItem) {
    isOpen.value = true;
  }
}

function openPlain(): void {
  const href = "action" in opener.value ? opener.value.action.href : undefined;

  if (href !== undefined) {
    router.visit(href);

    return;
  }

  isOpen.value = true;
}

function close(): void {
  isOpen.value = false;
}

function confirmed(): void {
  isOpen.value = false;
  isConfirmed.value = true;
}

function startGuided(): void {
  const noun = props.node.dialog.guidedNoun;

  if (noun === undefined) {
    return;
  }

  close();
  ask({
    noun,
    onDraft: (draft) => {
      drafted.value = draft;
      draftedFields.value = draft.fields;
      isOpen.value = true;
    },
  });
}

provideFormSent(confirmed);
provideFormDraft(draftedFields);
watch(() => page.url, close);
</script>

<template>
  <template v-if="ways?.isInHeader">
    <SplitButton
      :label="textOf(opener) ?? ''"
      icon="plus"
      :hint="ways.plain"
      :noun="node.dialog.guidedNoun ?? ''"
      @create="openPlain"
    >
      <MenuGroup :label="node.dialog.title ?? ''">
        <MenuItem @click="openPlain">
          <template #leading>
            <Icon name="plus" :size="14" />
          </template>
          <MenuItemLabel>{{ ways.plain }}</MenuItemLabel>
        </MenuItem>
        <MenuItem @click="startGuided">
          <template #leading>
            <Icon name="speech" :size="14" />
          </template>
          <MenuItemLabel>{{ ways.guided }}</MenuItemLabel>
          <MenuItemSub
            >An agent asks a few questions, then drafts it.</MenuItemSub
          >
        </MenuItem>
      </MenuGroup>
    </SplitButton>
  </template>
  <template v-else>
    <span @click="openFromOpener">
      <ComponentView :node="opener" />
    </span>
  </template>
  <Dialog :open="isOpen" :title="node.dialog.title ?? ''" @close="close">
    <div class="flex flex-col gap-3">
      <template v-if="drafted !== null">
        <DraftedBanner :agent="drafted.agent" />
      </template>
      <ComponentView :node="form" />
    </div>
    <template #footer>
      <template v-if="node.dialog.guidedNoun !== undefined">
        <Button variant="ghost" @click="startGuided">{{ guidedFooter }}</Button>
      </template>
      <Button variant="ghost" @click="close">Cancel</Button>
    </template>
  </Dialog>
  <template v-if="isConfirmed">
    <LayoutConfirmation
      :text="node.dialog.confirmation ?? ''"
      :undo="node.dialog.undo"
      @close="isConfirmed = false"
    />
  </template>
</template>
