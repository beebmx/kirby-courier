<script setup>
  import { computed, ref } from 'vue'

  const type = defineModel('type', { type: String, default: 'sample' })

  const types = computed(() =>
    [
      { value: 'sample', icon: 'email' },
      { value: 'login', icon: 'key' },
      { value: 'password-reset', icon: 'unlock' },
    ].map((option) => ({
      ...option,
      text: window.panel.t(`beebmx.courier.panel.email.type.${option.value}`),
      current: option.value === type.value,
      click: () => (type.value = option.value),
    })),
  )

  const current = computed(() => types.value.find((option) => option.current))

  const isPreviewing = ref(false)

  async function preview() {
    isPreviewing.value = true

    try {
      const email = await window.panel.api.post('courier/email/preview', { type: type.value })

      window.panel.dialog.open({ component: 'k-courier-preview-dialog', props: email })
    } catch (error) {
      window.panel.error(error)
    } finally {
      isPreviewing.value = false
    }
  }
</script>

<template>
  <k-button-group class="k-view-buttons">
    <k-view-button
      :icon="isPreviewing ? 'loader' : 'preview'"
      :text="$t('beebmx.courier.panel.preview')"
      :disabled="isPreviewing"
      @click="preview"
    />
    <k-view-button :icon="current.icon" :text="current.text" :options="types" />
  </k-button-group>
</template>
