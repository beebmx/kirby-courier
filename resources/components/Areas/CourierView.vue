<script setup>
  import { ref } from 'vue'
  import EmailControls from '../Sections/EmailControls.vue'
  import EmailSender from '../Sections/EmailSender.vue'
  import Settings from '../Sections/Settings.vue'

  const props = defineProps({
    courier: Array,
    provider: Array,
    user: Object,
  })

  const type = ref('sample')
</script>

<template>
  <k-panel-inside>
    <k-header>
      {{ $t('email') }}

      <template #buttons>
        <EmailControls v-model:type="type" />
      </template>
    </k-header>

    <EmailSender :user="props.user" :type="type" />
    <Settings :headline="$t('beebmx.courier.panel.settings.courier')" :settings="props.courier" />
    <Settings :headline="$t('beebmx.courier.panel.settings.provider')" :settings="props.provider" />
  </k-panel-inside>
</template>
