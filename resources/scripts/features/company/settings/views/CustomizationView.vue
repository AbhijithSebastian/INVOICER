<script setup lang="ts">
import { provide } from 'vue'
import InvoicesTab from '@/scripts/features/company/settings/components/InvoicesTab.vue'
import EstimatesTab from '@/scripts/features/company/settings/components/EstimatesTab.vue'
import PaymentsTab from '@/scripts/features/company/settings/components/PaymentsTab.vue'
import ItemsTab from '@/scripts/features/company/settings/components/ItemsTab.vue'
import InvoiceTemplateLibrary from '@/scripts/features/company/settings/components/InvoiceTemplateLibrary.vue'
import SignatoryManager from '@/scripts/features/company/settings/components/SignatoryManager.vue'

provide('utils', {
  mergeSettings(target: Record<string, unknown>, source: Record<string, unknown>): void {
    Object.keys(source).forEach((key) => {
      if (key in target) {
        target[key] = source[key]
      }
    })
  },
})
</script>

<template>
  <div class="relative space-y-6">
    <BaseCard container-class="px-4 py-4 sm:px-6 sm:py-3">
      <BaseTabGroup>
        <BaseTab
          tab-panel-container="py-5 mt-px"
          :title="$t('settings.customization.invoices.title')"
        >
          <InvoicesTab />
        </BaseTab>

        <BaseTab
          tab-panel-container="py-5 mt-px"
          :title="$t('settings.customization.estimates.title')"
        >
          <EstimatesTab />
        </BaseTab>

        <BaseTab
          tab-panel-container="py-5 mt-px"
          :title="$t('settings.customization.payments.title')"
        >
          <PaymentsTab />
        </BaseTab>

        <BaseTab
          tab-panel-container="py-5 mt-px"
          :title="$t('settings.customization.items.title')"
        >
          <ItemsTab />
        </BaseTab>
      </BaseTabGroup>
    </BaseCard>
    <InvoiceTemplateLibrary />
    <SignatoryManager />
  </div>
</template>
