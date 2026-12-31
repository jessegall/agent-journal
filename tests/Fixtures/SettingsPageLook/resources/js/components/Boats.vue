<script setup lang="ts">
import SettingsItem from "@components/settings/SettingsItem.vue";
import SinkDialog from "@components/dialog/SinkDialog.vue";
import Boat from "./parts/Boat.vue";
</script>

<template>
    <div>
        <SettingsItem title="Harbour"><button class="border px-2">Moor</button></SettingsItem>
        <div class="px-6 py-2">
            <h3>Boats</h3>
            <Boat />
        </div>
        <SinkDialog><p class="border-t px-4">Sink it?</p></SinkDialog>
    </div>
</template>
