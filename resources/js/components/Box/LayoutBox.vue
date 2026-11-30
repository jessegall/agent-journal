<script setup lang="ts">
import { computed, watch } from "vue";
import { provideLayoutChoosing, useLayoutChoosing } from "@/components/layout/layoutChoosing";
import RowSkeleton from "@/components/library/RowSkeleton.vue";
import LayoutBar from "@/components/layout/LayoutBar.vue";
import LayoutEmptyPage from "@/components/layout/LayoutEmptyPage.vue";
import LayoutPageHead from "@/components/layout/LayoutPageHead.vue";
import ComponentView from "@/components/ComponentView/ComponentView.vue";
import LayoutReaderBox from "@/components/layout/LayoutReaderBox.vue";
import LayoutSettingBox from "@/components/layout/LayoutSettingBox.vue";
import LayoutSettingsBox from "@/components/layout/LayoutSettingsBox.vue";
import ListReaderLayout from "@/components/library/ListReaderLayout.vue";
import Card from "@/components/library/Card.vue";
import SettingGroup from "@/components/library/SettingGroup.vue";
import SwitchCase from "@/components/library/SwitchCase.vue";
import { childrenOf, styleOf, textOf } from "@/components/ComponentView/componentNode";
import type { ComponentNode } from "@/generated/types/component-nodes";
import type { LayoutBox } from "@/generated/types/core";

// A box of a declared layout, by its style: a row, a card, a reader, the settings parts, a page's head, list, empty
// state, body and footer, a full-height body of one part, a bar, or a split of a list beside its reader, whose chosen
// row shows at once and whose reader shows a skeleton until the server answers; larger styles have their own component.
const props = defineProps<{ node: LayoutBox }>();
// Only a split holds the row its list just chose, so a box nested in the list passes it through to the reader; the
// server's answer replaces the split's part, which ends the wait the chosen row started.
const isSplit = props.node.style === "split";
const choosing = isSplit ? provideLayoutChoosing() : useLayoutChoosing();

if (isSplit) {
  watch(
    () => props.node,
    () => (choosing.value = null),
  );
}
const cardTitle = computed(() => {
  const head = props.node.children.find((child) => child.key === "head");

  return (
    textOf(childrenOf(head).find((child) => child.key === "title")) ?? undefined
  );
});

function readerPart(key: string): ComponentNode | undefined {
  return props.node.children.find((child) => child.key === key);
}
</script>

<template>
  <SwitchCase :value="node.style">
    <template #divider>
      <hr class="border-line" />
    </template>
    <template #row>
      <div
        data-layout-box="row"
        class="flex flex-row flex-wrap items-center gap-3"
      >
        <template v-for="child in node.children" :key="child.key">
          <ComponentView :node="child" />
        </template>
      </div>
    </template>
    <template #bullets>
      <div data-layout-box="bullets" class="flex flex-col gap-1">
        <ComponentView :node="node.children[0]" />
        <ul class="m-0 flex list-none flex-col gap-1.5 p-0">
          <template v-for="child in node.children.slice(1)" :key="child.key">
            <ComponentView :node="child" />
          </template>
        </ul>
      </div>
    </template>
    <template #reader>
      <LayoutReaderBox :part="node" />
    </template>
    <template #card>
      <Card
        tone="plain"
        role="group"
        :aria-label="cardTitle"
        class="flex flex-col gap-2"
      >
        <template v-for="child in node.children" :key="child.key">
          <ComponentView :node="child" />
        </template>
      </Card>
    </template>
    <template #settings-page>
      <div data-layout-box="settings-page" class="w-full max-w-180 px-6 py-5">
        <template v-for="child in node.children" :key="child.key">
          <ComponentView :node="child" />
        </template>
      </div>
    </template>
    <template #settings>
      <LayoutSettingsBox :part="node" />
    </template>
    <template #settings-group>
      <SettingGroup
        :label="textOf(readerPart('title')) ?? undefined"
        class="[&>form]:gap-0"
      >
        <template v-for="child in node.children" :key="child.key">
          <ComponentView :node="child" />
        </template>
      </SettingGroup>
    </template>
    <template #setting>
      <LayoutSettingBox :part="node" />
    </template>
    <template #setting-block>
      <LayoutSettingBox :part="node" />
    </template>
    <template #page>
      <div data-layout-box="page" class="flex h-full min-h-0 flex-col">
        <template v-for="child in node.children.slice(0, 1)" :key="child.key">
          <ComponentView :node="child" />
        </template>
        <div class="flex min-h-0 flex-1 flex-col overflow-y-auto">
          <template v-for="child in node.children.slice(1)" :key="child.key">
            <ComponentView :node="child" />
          </template>
        </div>
      </div>
    </template>
    <template #full>
      <div data-layout-box="full" class="flex h-full min-h-0 flex-col overflow-y-auto">
        <template v-for="child in node.children" :key="child.key">
          <ComponentView :node="child" />
        </template>
      </div>
    </template>
    <template #page-body>
      <div data-layout-box="page-body" class="flex w-full max-w-180 flex-col gap-4 px-6 py-5">
        <template v-for="child in node.children" :key="child.key">
          <ComponentView :node="child" />
        </template>
      </div>
    </template>
    <template #page-list>
      <div data-layout-box="page-list" class="flex flex-col">
        <template v-for="child in node.children" :key="child.key">
          <ComponentView :node="child" />
        </template>
      </div>
    </template>
    <template #page-empty>
      <LayoutEmptyPage :part="node" />
    </template>
    <template #page-head>
      <LayoutPageHead :part="node" />
    </template>
    <template #settings-footer>
      <div
        data-layout-box="settings-footer"
        class="flex items-center justify-end gap-2 px-4 py-2.5"
      >
        <template v-for="child in node.children" :key="child.key">
          <ComponentView :node="child" />
        </template>
      </div>
    </template>
    <template #bar>
      <LayoutBar :part="node" />
    </template>
    <template #split>
      <ListReaderLayout v-bind="node.split">
        <template #list>
          <template v-for="child in node.children.slice(0, 1)" :key="child.key">
            <ComponentView :node="child" />
          </template>
        </template>
        <template #reader>
          <template v-if="choosing !== null">
            <div class="p-5.5" data-layout-reader-loading>
              <RowSkeleton :rows="6" label="Loading" />
            </div>
          </template>
          <template v-else>
            <template v-for="child in node.children.slice(1)" :key="child.key">
              <!-- A reader box pads itself in the kit Reader; any other reader part gets the same padding here. -->
              <div :class="styleOf(child) === 'reader' ? undefined : 'px-5.5 pt-4.5 pb-4.5'">
                <ComponentView :node="child" />
              </div>
            </template>
          </template>
        </template>
      </ListReaderLayout>
    </template>
    <template #default>
      <div :data-layout-box="node.style" class="flex flex-col gap-3">
        <template v-for="child in node.children" :key="child.key">
          <ComponentView :node="child" />
        </template>
      </div>
    </template>
  </SwitchCase>
</template>
