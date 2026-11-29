<script setup>
  import { computed, useId } from 'vue'

  const props = defineProps({
    field: String,
    value: [String, Number, Boolean],
    status: {
      type: String,
      default: null,
    },
    help: {
      type: String,
      default: null,
    },
  })

  const icons = {
    positive: 'check',
    negative: 'alert',
  }

  const id = useId()
  const isBoolean = computed(() => typeof props.value === 'boolean')

  /**
   * Booleans are only an icon, the other values get the icon of their status,
   * or an info icon when they only have a help
   */
  const icon = computed(() => {
    if (isBoolean.value) {
      return props.value ? 'check' : 'cancel'
    }

    return icons[props.status] ?? (props.help ? 'info' : null)
  })
</script>

<template>
  <tr class="k-courier-settings-row">
    <th scope="row">{{ field }}</th>

    <td>
      <component
        :is="help ? 'button' : 'span'"
        :type="help ? 'button' : null"
        :aria-describedby="help ? id : null"
        class="k-courier-settings-value"
        @keydown.esc="$event.currentTarget.blur()"
      >
        <code v-if="!isBoolean">{{ value }}</code>
        <k-icon
          v-if="icon"
          :type="icon"
          :data-theme="status"
          :aria-label="isBoolean ? $t(value ? 'yes' : 'no') : null"
          :role="isBoolean ? 'img' : null"
        />
        <span v-if="help" :id="id" role="tooltip" class="k-courier-settings-help">{{ help }}</span>
      </component>
    </td>
  </tr>
</template>

<style scoped>
  .k-courier-settings-row {
    --border: 1px solid light-dark(var(--color-gray-250), var(--color-gray-900));
    --radius: var(--rounded-lg);
  }
  .k-courier-settings-row:where(:not(:last-child)) td {
    border-bottom: var(--border);
  }
  .k-courier-settings-row:hover :is(th, td) {
    background: light-dark(var(--color-gray-150), var(--color-gray-800));
  }
  .k-courier-settings-row:first-child th {
    border-start-start-radius: var(--radius);
    border-start-end-radius: var(--radius);
  }
  .k-courier-settings-row:last-child td {
    border-end-start-radius: var(--radius);
    border-end-end-radius: var(--radius);
  }
  .k-courier-settings-row :is(th, td) {
    display: block;
    padding: var(--spacing-3);
  }
  .k-courier-settings-row th {
    font-weight: var(--font-normal);
    text-align: start;
  }
  .k-courier-settings-row td {
    padding-top: 0;
  }
  .k-courier-settings-value {
    align-items: center;
    display: inline-flex;
    gap: var(--spacing-2);
    max-width: 100%;
    position: relative;
  }
  button.k-courier-settings-value {
    cursor: help;
  }
  .k-courier-settings-value code {
    background: light-dark(var(--color-gray-100), var(--color-gray-950));
    border-radius: var(--rounded-md);
    font-family: var(--font-mono);
    font-size: var(--text-xs);
    overflow: hidden;
    padding: var(--spacing-1);
    text-overflow: ellipsis;
    white-space: nowrap;
  }
  .k-courier-settings-value .k-icon {
    color: var(--theme-color-icon);
    flex-shrink: 0;
  }
  .k-courier-settings-value .k-icon:not([data-theme]) {
    color: var(--color-text-dimmed);
  }

  /* The help is a tooltip above the value, on hover or keyboard focus */
  .k-courier-settings-help {
    background: var(--color-black);
    border-radius: var(--rounded);
    bottom: calc(100% + var(--spacing-2));
    box-shadow: var(--shadow-lg);
    color: var(--color-white);
    font-size: var(--text-xs);
    inset-inline-start: 0;
    line-height: var(--leading-normal);
    max-width: min(20rem, 80vw);
    opacity: 0;
    padding: var(--spacing-1) var(--spacing-2);
    pointer-events: none;
    position: absolute;
    text-align: start;
    transition: opacity 0.15s, visibility 0.15s;
    visibility: hidden;
    width: max-content;
    z-index: 1;
  }
  .k-courier-settings-value:is(:hover, :focus-visible) .k-courier-settings-help {
    opacity: 1;
    visibility: visible;
  }

  @media (min-width: 60rem) {
    .k-courier-settings-row :is(th, td) {
      display: table-cell;
      vertical-align: middle;
    }
    .k-courier-settings-row th {
      width: 25%;
    }
    .k-courier-settings-row:where(:not(:last-child)) th {
      border-bottom: var(--border);
    }
    .k-courier-settings-row td {
      padding-top: var(--spacing-3);
    }
    .k-courier-settings-row:first-child th {
      border-start-end-radius: 0;
    }
    .k-courier-settings-row:first-child td {
      border-start-end-radius: var(--radius);
    }
    .k-courier-settings-row:last-child th {
      border-end-start-radius: var(--radius);
    }
    .k-courier-settings-row:last-child td {
      border-end-start-radius: 0;
    }
  }
</style>
