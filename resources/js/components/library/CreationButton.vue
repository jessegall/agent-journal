<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { useGuidedCreation } from "@/components/creation/guidedCreation";
import Button from "./Button.vue";
import Icon from "./Icon.vue";
import MenuGroup from "./MenuGroup.vue";
import MenuItem from "./MenuItem.vue";
import MenuItemLabel from "./MenuItemLabel.vue";
import MenuItemSub from "./MenuItemSub.vue";
import SplitButton from "./SplitButton.vue";

/**
 * A list's New button that opens the page where a record is written. When an agent can draft the record, its menu also
 * offers that: the agent asks a few questions and the page opens with what it drafted.
 */
const props = withDefaults(
  defineProps<{
    label: string;
    href: string;
    noun?: string;
    plainWay?: string;
    guidedWay?: string;
  }>(),
  { noun: undefined, plainWay: "Write it yourself", guidedWay: "Write it with an agent" },
);
const { ask } = useGuidedCreation();

function openPlain(): void {
  router.visit(props.href);
}

function startGuided(): void {
  if (props.noun === undefined) return;
  ask({
    noun: props.noun,
    onDraft: (draft) => router.get(props.href, { ...draft.fields, draftedBy: draft.agent }),
  });
}
</script>

<template>
  <template v-if="noun">
    <SplitButton :label="label" icon="plus" :hint="plainWay" :noun="noun" @create="openPlain">
      <MenuGroup :label="label">
        <MenuItem @click="openPlain">
          <template #leading><Icon name="plus" :size="14" /></template>
          <MenuItemLabel>{{ plainWay }}</MenuItemLabel>
        </MenuItem>
        <MenuItem @click="startGuided">
          <template #leading><Icon name="speech" :size="14" /></template>
          <MenuItemLabel>{{ guidedWay }}</MenuItemLabel>
          <MenuItemSub>An agent asks a few questions, then drafts it.</MenuItemSub>
        </MenuItem>
      </MenuGroup>
    </SplitButton>
  </template>
  <template v-else>
    <Button :href="href" variant="primary" size="small">{{ label }}</Button>
  </template>
</template>
