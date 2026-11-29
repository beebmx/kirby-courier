<script>
  export default {
    mixins: ['dialog'],
    props: {
      logo: String,
      from: String,
      subject: String,
      html: String,
      text: String,
      size: {
        type: String,
        default: 'large',
      },
    },
    data() {
      return {
        format: 'html',
      }
    },
    computed: {
      formats() {
        return [
          { value: 'html', icon: 'code', text: 'HTML' },
          { value: 'text', icon: 'text', text: this.$t('beebmx.courier.panel.preview.text') },
        ]
      },
      /**
       * The name and address of "Name <address>"
       */
      sender() {
        const [, name, address] = this.from?.match(/^(.*?)\s*<(.+)>$/) ?? [null, null, this.from]

        return { name: name || address, address: name ? address : null }
      },
      initial() {
        return this.sender.name?.charAt(0).toUpperCase()
      },
    },
  }
</script>

<template>
  <k-dialog
    v-bind="$props"
    class="k-courier-preview-dialog"
    :cancel-button="$t('close')"
    :submit-button="false"
    @cancel="$emit('cancel')"
  >
    <header class="k-courier-preview-header">
      <div class="k-courier-preview-title">
        <h2 class="k-courier-preview-subject">{{ subject }}</h2>

        <k-button-group class="k-courier-preview-formats" layout="collapsed">
          <k-button
            v-for="option in formats"
            :key="option.value"
            :icon="option.icon"
            :text="option.text"
            :variant="format === option.value ? 'filled' : 'dimmed'"
            :aria-pressed="format === option.value"
            size="xs"
            @click="format = option.value"
          />
        </k-button-group>
      </div>

      <div class="k-courier-preview-sender">
        <span class="k-courier-preview-avatar" aria-hidden="true">
          <img v-if="logo" :src="logo" alt="" />
          <template v-else>{{ initial }}</template>
        </span>
        <p>
          <strong>{{ sender.name }}</strong>
          <span v-if="sender.address">{{ sender.address }}</span>
        </p>
      </div>
    </header>

    <!-- the email scrolls inside its own frame: the dialog can't scroll while the pointer is over an iframe -->
    <iframe v-if="format === 'html'" class="k-courier-preview-body" :srcdoc="html" :title="subject" sandbox />
    <pre v-else class="k-courier-preview-body k-courier-preview-text">{{ text }}</pre>
  </k-dialog>
</template>

<style>
  /* the dialog body of Kirby is rendered outside this component: the email takes the height it has left,
     so the body never scrolls and needs no fade */
  .k-courier-preview-dialog .k-dialog-body {
    display: flex;
    flex-direction: column;
    mask-image: none;
  }
  @media (max-width: 40rem) {
    .k-courier-preview-dialog :is(.k-dialog-body, .k-dialog-footer) {
      padding-inline: var(--spacing-3);
    }
  }
</style>

<style scoped>
  .k-courier-preview-header {
    border-bottom: 1px solid var(--color-border);
    display: grid;
    flex-shrink: 0;
    gap: var(--spacing-3);
    margin-bottom: var(--spacing-4);
    padding-bottom: var(--spacing-4);
  }
  .k-courier-preview-subject {
    font-size: var(--text-lg);
    font-weight: var(--font-semi);
    line-height: var(--leading-tight);
  }
  .k-courier-preview-title {
    align-items: start;
    display: flex;
    gap: var(--spacing-3);
    justify-content: space-between;
  }
  .k-courier-preview-sender {
    align-items: center;
    display: flex;
    gap: var(--spacing-3);
    min-width: 0;
  }
  .k-courier-preview-sender p {
    display: grid;
    font-size: var(--text-sm);
    line-height: var(--leading-normal);
    min-width: 0;
  }
  .k-courier-preview-sender :is(strong, span) {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
  .k-courier-preview-sender span {
    color: var(--color-text-dimmed);
  }
  .k-courier-preview-formats {
    background: light-dark(var(--color-gray-200), var(--color-gray-800));
    border-radius: var(--rounded);
    flex-shrink: 0;
    padding: 2px;
  }
  .k-courier-preview-formats .k-button[aria-pressed='true'] {
    --button-color-back: light-dark(var(--color-white), var(--color-gray-950));
    box-shadow: var(--shadow-sm);
  }
  .k-courier-preview-avatar {
    align-items: center;
    aspect-ratio: 1;
    background: var(--color-gray-700);
    border-radius: 50%;
    color: var(--color-white);
    display: flex;
    flex-shrink: 0;
    font-weight: var(--font-bold);
    justify-content: center;
    overflow: hidden;
    width: var(--height-lg);
  }
  .k-courier-preview-avatar img {
    height: 100%;
    object-fit: cover;
    width: 100%;
  }
  .k-courier-preview-body {
    background: var(--color-white);
    border: 0;
    border-radius: var(--rounded);
    display: block;
    flex: 1 1 auto;
    height: 100dvh;
    min-height: 0;
    width: 100%;
  }
  .k-courier-preview-text {
    background: light-dark(var(--color-gray-100), var(--color-gray-950));
    font-family: var(--font-mono);
    font-size: var(--text-xs);
    line-height: var(--leading-normal);
    overflow: auto;
    padding: var(--spacing-4);
    white-space: pre-wrap;
  }
</style>
