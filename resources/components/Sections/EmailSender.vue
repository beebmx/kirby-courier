<script setup>
  import { computed, ref } from 'vue'

  const props = defineProps({
    user: Object,
  })

  const user = computed(() => props.user)
  const email = ref(user.value?.email || '')
  const type = ref('sample')

  const types = computed(() => [
    { value: 'sample', text: window.panel.t('beebmx.courier.panel.email.type.sample') },
    { value: 'login', text: window.panel.t('beebmx.courier.panel.email.type.login') },
    { value: 'password-reset', text: window.panel.t('beebmx.courier.panel.email.type.password-reset') },
  ])

  const isSending = ref(false)

  async function send() {
    if (!email.value) {
      window.panel.notification.error(window.panel.t('field.required'))
      return
    }

    isSending.value = true

    try {
      const { success, message } = await window.panel.api.post('courier/email/test', {
        email: email.value,
        type: type.value,
      })

      success ? window.panel.notification.success(message) : window.panel.notification.error(message)
    } catch (error) {
      window.panel.error(error)
    } finally {
      isSending.value = false
    }
  }
</script>

<template>
  <k-section class="k-courier-email-sender">
    <k-input class="k-courier-email-sender-email" type="email" name="email" icon="email" :value="email" @input="email = $event" @submit="send" />

    <div class="k-courier-email-sender-actions">
      <k-input class="k-courier-email-sender-type" type="select" name="type" icon="angle-down" :options="types" :required="true" :value="type" @input="type = $event" />

      <k-button variant="filled" size="lg" :icon="isSending ? 'loader' : 'email'" :disabled="isSending" @click="send">
        {{ $t('beebmx.courier.panel.email.test') }}
      </k-button>
    </div>
  </k-section>
</template>

<style scoped>
  .k-courier-email-sender {
    align-items: center;
    background: light-dark(var(--color-gray-100), var(--color-gray-800));
    border-radius: var(--rounded-lg);
    box-shadow: var(--shadow-sm);
    display: flex;
    flex-wrap: wrap;
    gap: var(--spacing-2);
    padding: var(--spacing-2);
  }

  .k-courier-email-sender-email {
    flex: 999 1 16rem;
  }
  .k-courier-email-sender-actions {
    display: flex;
    flex: 1 1 auto;
    gap: var(--spacing-2);
  }

  .k-courier-email-sender-type {
    flex: 1 1 auto;
    min-width: 0;
    width: 13rem;
  }
  .k-courier-email-sender-actions .k-button {
    flex-shrink: 0;
  }
</style>
