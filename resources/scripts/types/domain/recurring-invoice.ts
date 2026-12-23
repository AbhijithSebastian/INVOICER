import type { Customer } from './customer'
import type { User } from './user'
import type { Company } from './company'
import type { Currency } from './currency'
import type { Tax } from './tax'
import type { Invoice, InvoiceItem } from './invoice'
import type { CustomFieldValue } from './custom-field'
import type { DiscountType, SectionExtraFieldsMap } from './invoice'

export enum RecurringInvoiceStatus {
  ACTIVE = 'ACTIVE',
  ON_HOLD = 'ON_HOLD',
  COMPLETED = 'COMPLETED',
}

export enum RecurringInvoiceLimitBy {
  NONE = 'NONE',
  COUNT = 'COUNT',
  DATE = 'DATE',
}

export interface RecurringInvoice {
  id: number
  starts_at: string
  formatted_starts_at: string
  formatted_created_at: string
  formatted_next_invoice_at: string
  formatted_limit_date: string
  send_automatically: boolean
  notify_creator: boolean
  last_error: string | null
  customer_id: number | null
  is_walk_in?: boolean
  customer_name?: string | null
  customer_email?: string | null
  customer_phone?: string | null
  customer_billing_address?: string | null
  customer_tax_id?: string | null
  payment_method?: string | null
  payment_terms?: string | null
  regularity?: string | null
  sender_pan_cin?: string | null
  document_label?: string | null
  po_number?: string | null
  reference_number?: string | null
  upi_id?: string | null
  amount_in_words?: string | null
  signatory_name?: string | null
  signatory_designation?: string | null
  validity_note?: string | null
  footer_registration?: string | null
  section_extra_fields?: SectionExtraFieldsMap | null
  company_id: number
  creator_id: number
  status: RecurringInvoiceStatus
  next_invoice_at: string
  frequency: string
  limit_by: RecurringInvoiceLimitBy
  limit_count: number | null
  limit_date: string | null
  exchange_rate: number
  tax_per_item: string | null
  tax_included: boolean | null
  discount_per_item: string | null
  notes: string | null
  discount_type: DiscountType
  discount: number
  discount_val: number
  sub_total: number
  total: number
  tax: number
  due_amount: number
  template_name: string | null
  signatory_id: string | null
  show_signature: boolean | null
  show_seal: boolean | null
  sales_tax_type: string | null
  sales_tax_address_type: string | null
  fields?: CustomFieldValue[]
  items?: InvoiceItem[]
  customer?: Customer
  company?: Company
  invoices?: Invoice[]
  taxes?: Tax[]
  creator?: User
  currency?: Currency
}

export interface CreateRecurringInvoicePayload {
  starts_at: string
  frequency: string
  customer_id: number | null
  is_walk_in?: boolean
  customer_name?: string | null
  customer_email?: string | null
  customer_phone?: string | null
  customer_billing_address?: string | null
  customer_tax_id?: string | null
  payment_method?: string | null
  payment_terms?: string | null
  regularity?: string | null
  sender_pan_cin?: string | null
  document_label?: string | null
  po_number?: string | null
  reference_number?: string | null
  upi_id?: string | null
  amount_in_words?: string | null
  signatory_name?: string | null
  signatory_designation?: string | null
  validity_note?: string | null
  footer_registration?: string | null
  section_extra_fields?: SectionExtraFieldsMap | null
  send_automatically?: boolean
  notify_creator?: boolean
  limit_by?: RecurringInvoiceLimitBy
  limit_count?: number | null
  limit_date?: string | null
  template_name?: string | null
  signatory_id?: string | null
  show_signature?: boolean | null
  show_seal?: boolean | null
  notes?: string | null
  discount_type?: DiscountType
  discount?: number
  discount_val?: number
  tax_per_item?: string | null
  tax_included?: boolean | null
  discount_per_item?: string | null
  sales_tax_type?: string | null
  sales_tax_address_type?: string | null
  items: Partial<InvoiceItem>[]
  taxes?: Partial<Tax>[]
  customFields?: CustomFieldValue[]
  fields?: CustomFieldValue[]
}
