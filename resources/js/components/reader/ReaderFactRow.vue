<script setup lang="ts">
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import Popover from "@components/menu/Popover.vue";
import ReaderFieldList from "@components/reader/ReaderFieldList.vue";
import ReaderPartMenu from "@components/reader/ReaderPartMenu.vue";
import ReaderPill from "@components/reader/ReaderPill.vue";
import ReaderLines from "@components/reader/ReaderLines.vue";
import SettingMenu from "@components/reader/SettingMenu.vue";
import { SHOWN_ON_TOP, useDetailsPlace } from "@components/reader/detailsPlace";
import { READER_BUTTON, shownFieldsOf } from "@components/reader/readerFacts";
import { useCurrentHeading } from "@/composables/useCurrentHeading";
import { translate } from "@shared/translate";
import type { ShownRecord } from "@components/reader/shownRecord";

/**
 * The facts of a record above its text, in a slim reader or where the viewer wants them there: whose it is, each
 * setting, its outline, fact sections and few fields, with many fields behind a button of their own. A record with an
 * outline keeps the row in sight while you read.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    reader: ShownRecord;
}>();

const INDENTS = ["", "pl-3.5", "pl-7", "pl-10.5"];
const FEW_FIELDS = 4;

// ----------[ Composables ]----------

const { current, goTo } = useCurrentHeading(() => props.reader.outline);
const place = useDetailsPlace();

// ----------[ Computed ]----------

const outline = computed(() => props.reader.outline);

const fields = computed(() => shownFieldsOf(props.reader));
const hasManyFields = computed(() => fields.value.length > FEW_FIELDS);

const hasButtons = computed(
    () =>
        props.reader.pills.length > 0 ||
        props.reader.settings.length > 0 ||
        props.reader.outline !== undefined ||
        props.reader.factSections.length > 0 ||
        props.reader.textPart !== undefined ||
        hasManyFields.value,
);

const panels = computed(() => {
    const sections = props.reader.factSections.map((section) => ({ ...section, fields: undefined }));

    return hasManyFields.value
        ? [
              ...sections,
              {
                  title: translate("core.frontend.words.details"),
                  count: undefined,
                  lines: [],
                  fields: fields.value,
              },
          ]
        : sections;
});

// ----------[ Methods ]----------

function iconOf(index: number): IconName | undefined {
    return props.reader.outline !== undefined && index === 0 ? "clock" : undefined;
}
</script>

<template>
    <template v-if="hasButtons">
        <div
            class="flex flex-wrap gap-1.5 border-b border-line bg-bg px-6"
            :class="[SHOWN_ON_TOP[place], outline ? 'sticky top-0 z-2 py-2.5' : 'pt-3 pb-3.5']"
            data-reader-fact-row
        >
            <template v-for="pill in reader.pills" :key="pill.title">
                <ReaderPill :pill="pill" />
            </template>
            <template v-for="setting in reader.settings" :key="setting.title">
                <SettingMenu :setting="setting" />
            </template>
            <template v-if="outline">
                <Menu
                    :label="outline.title"
                    align="left"
                    :keeps-mounted="false"
                    look="bordered"
                    sheet-on-phone
                    data-outline-menu
                >
                    <template #trigger>
                        <Icon name="lines" :size="13" class="text-text-3" />
                        {{ outline.title }}
                        <Icon name="caret" :size="12" class="text-text-3" />
                    </template>
                    <template v-for="entry in outline.entries" :key="entry.anchor">
                        <MenuItem
                            :active="entry.anchor === current"
                            :aria-current="entry.anchor === current ? 'location' : undefined"
                            @click="goTo(entry.anchor)"
                        >
                            <span :class="INDENTS[Math.min(entry.level, INDENTS.length) - 1]">{{ entry.text }}</span>
                        </MenuItem>
                    </template>
                </Menu>
            </template>
            <template v-for="(panel, index) in panels" :key="panel.title">
                <Popover :label="panel.title" sheet-on-phone>
                    <template #trigger="{ open, toggle, panelId }">
                        <BaseButton
                            :class="READER_BUTTON"
                            aria-haspopup="dialog"
                            :aria-expanded="open"
                            :aria-controls="panelId"
                            :data-fact-panel="panel.title"
                            @click="toggle"
                        >
                            <template v-if="iconOf(index)">
                                <Icon :name="iconOf(index)!" :size="13" class="text-text-3" />
                            </template>
                            {{ panel.title }}
                            <template v-if="panel.count">
                                <span class="text-text-3 tabular-nums">{{ panel.count }}</span>
                            </template>
                            <Icon name="caret" :size="12" class="text-text-3" />
                        </BaseButton>
                    </template>
                    <div class="max-h-96 w-80 max-w-full overflow-y-auto max-sm:w-full">
                        <h3 class="px-4 pt-3 pb-2 text-small text-text-3">{{ panel.title }}</h3>
                        <template v-if="panel.fields">
                            <div class="px-4 pb-3.5"><ReaderFieldList :fields="panel.fields" /></div>
                        </template>
                        <template v-else><ReaderLines class="px-4" :lines="panel.lines" /></template>
                    </div>
                </Popover>
            </template>
            <template v-if="reader.textPart">
                <ReaderPartMenu :part="reader.textPart" />
            </template>
        </div>
    </template>
    <template v-if="fields.length > 0 && !hasManyFields">
        <div class="px-6 pt-4" :class="SHOWN_ON_TOP[place]" data-reader-few-fields>
            <ReaderFieldList :fields="fields" is-wide />
        </div>
    </template>
</template>
