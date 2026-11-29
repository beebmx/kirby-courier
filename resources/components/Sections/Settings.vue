<script setup>
  import SettingRow from '../UI/SettingRow.vue'

  defineProps({
    headline: String,
    settings: {
      type: Array,
      default: () => [],
    },
  })
</script>

<template>
  <div class="k-courier-settings">
    <k-headline>{{ headline }}</k-headline>

    <table>
      <tbody>
        <SettingRow
          v-for="setting in settings"
          :key="setting.label"
          :field="setting.label"
          :value="setting.value"
          :status="setting.status"
          :help="setting.help"
        />
      </tbody>
    </table>
  </div>
</template>

<style scoped>
  .k-courier-settings {
    margin-top: var(--spacing-8);
  }
  .k-courier-settings table {
    background: light-dark(var(--color-gray-100), var(--color-gray-850));
    border-radius: var(--rounded-lg);
    box-shadow: var(--shadow-sm);
    margin-top: var(--spacing-2);
  }
</style>
