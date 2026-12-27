<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import { translate } from "@shared/translate";
import { weekdayName } from "../../timeZones";

/**
 * The days of the week an automation runs on, with their short names on the button that opens the choice.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    days: number[];
}>();

const emit = defineEmits<{
    change: [days: number[]];
}>();

const WEEK = [1, 2, 3, 4, 5, 6, 7];

// ----------[ Computed ]----------

const label = computed(() =>
    props.days.length === 0
        ? translate("automation.frontend.repeat.days")
        : props.days.map((day) => weekdayName(day, "short")).join(" "),
);

// ----------[ Methods ]----------

function toggle(day: number): void {
    const others = props.days.filter((one) => one !== day);

    emit("change", others.length < props.days.length ? others : [...others, day].sort());
}
</script>

<template>
    <Menu :label="translate('automation.frontend.repeat.days')" look="chip" align="left" sheet-on-phone>
        <template #trigger>
            <span class="truncate" :class="{ 'text-text-4': days.length === 0 }">{{ label }}</span>
            <Icon name="caret" :size="14" class="text-text-3" />
        </template>
        <div data-setting-line>
            <template v-for="day in WEEK" :key="day">
                <MenuItem :checked="days.includes(day)" @click="toggle(day)">
                    {{ weekdayName(day, "long") }}
                </MenuItem>
            </template>
        </div>
    </Menu>
</template>
