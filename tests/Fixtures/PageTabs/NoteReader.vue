<template>
    <aside class="flex w-110 flex-col">
        <Tabs :model-value="openKey" :tabs="tabs" :has-panels="false" label="Beside the note" />
        <component :is="openPage" />
    </aside>
</template>
