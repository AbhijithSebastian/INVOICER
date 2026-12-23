import type { Customer } from './customer'
import type { User } from './user'
import type { Company } from './company'
import type { Currency } from './currency'
import type { Tax } from './tax'
import type { CustomFieldValue } from './custom-field'

export interface InvoicePaymentAllocation {
  id: number
  payment_id: number
  amount: number
  base_amount?: number
  payment?: {
    id: number
    payment_number: string
    formatted_payment_date?: string
  }
}

export enum InvoiceStatus {
  DRAFT = 'DRAFT',
  SENT = 'SENT',
  VIEWED = 'VIEWED',
  COMPLETED = 'COMPLETED',
}

export enum InvoicePaidStatus {
  UNPAID = 'UNPAID',
  PARTIALLY_PAID = 'PARTIALLY_PAID',
  PAID = 'PAID',
}

export type DiscountType = 'fixed' | 'percentage'

export type InvoiceType = 'INVOICE' | 'CREDIT_NOTE'

export interface CreditNoteRef {
  id: number
  invoice_number: string
}

/**
 * How much of an invoice has been reversed by credit notes: nothing, some of
 * it, or all of it. Emitted by the API alongside `credited_total`.
 */
export type CreditedStatus = 'NONE' | 'PARTIAL' | 'FULL'

export interface RelatedInvoice {
  id: number
  invoice_number: string
  invoice_date: string
  formatted_invoice_date: string
  total: number
  unique_hash: string
}

export type SectionExtraFieldKey =
  | 'header_meta'
  | 'customer_details'
  | 'payments_regularity'
  | 'item_details'
  | 'totals_signatory'
  | 'terms_footer'

export interface SectionExtraField {
  label: string
  value: string
}

export type SectionExtraFieldsMap = Partial<Record<SectionExtraFieldKey, SectionExtraField[]>>

export interface InvoiceItem {
  id: number | string
  name: string
  description: string | null
  hsn_sac?: string | null
  discount_type: DiscountType
  price: number
  quantity: number
  unit_name: string | null
  discount: number
  discount_val: number
  tax: number
  total: number
  invoice_id: number | null
  item_id: number | null
  company_id: number
  base_price: number
  exchange_rate: number
  base_discount_val: number
  base_tax: number
  base_total: number
  recurring_invoice_id: number | null
  taxes?: Tax[]
  fields?: CustomFieldValue[]
}

export interface Invoice {
  id: number
  invoice_date: string
  due_date: string
  invoice_number: string
  reference_number: string | null
  type: InvoiceType
  related_invoice_id: number | null
  related_invoice?: RelatedInvoice | null
  credit_notes?: CreditNoteRef[]
  credit_reason?: string | null
  /** Amount already credited off this invoice, as a positive number of cents. */
  credited_total?: number
  credited_status?: CreditedStatus
  /** Credited quantity per original invoice item, keyed by invoice_items.id. */
  credited_quantities?: Record<string, number>
  status: InvoiceStatus
  paid_status: InvoicePaidStatus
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
  sent: boolean | null
  viewed: boolean | null
  unique_hash: string
  template_name: string | null
  signatory_id?: string | null
  show_signature?: boolean | null
  show_seal?: boolean | null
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
  upi_id?: string | null
  amount_in_words?: string | null
  signatory_name?: string | null
  signatory_designation?: string | null
  validity_note?: string | null
  footer_registration?: string | null
  section_extra_fields?: SectionExtraFieldsMap | null
  recurring_invoice_id: number | null
  sequence_number: number
  exchange_rate: number
  base_discount_val: number
  base_sub_total: number
  base_total: number
  creator_id: number
  base_tax: number
  base_due_amount: number
  currency_id: number
  formatted_created_at: string
  invoice_pdf_url: string
  formatted_invoice_date: string
  formatted_due_date: string
  allow_edit: boolean
  payment_module_enabled: boolean
  /** The invoice's own payment link, as stored; null uses the company's. */
  payment_link: string | null
  /** Customer portal only: the link that pays the invoice now, filled in. */
  payment_link_url?: string | null
  sales_tax_type: string | null
  sales_tax_address_type: string | null
  overdue: boolean | null
  payment_allocations?: InvoicePaymentAllocation[]
  items?: InvoiceItem[]
  customer?: Customer
  creator?: User
  taxes?: Tax[]
  fields?: CustomFieldValue[]
  company?: Company
  currency?: Currency
}

export interface CreateInvoicePayload {
  invoice_date: string
  due_date: string
  invoice_number: string
  reference_number?: string | null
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
  upi_id?: string | null
  amount_in_words?: string | null
  signatory_name?: string | null
  signatory_designation?: string | null
  validity_note?: string | null
  footer_registration?: string | null
  section_extra_fields?: SectionExtraFieldsMap | null
  template_name?: string | null
  signatory_id?: string | null
  show_signature?: boolean | null
  show_seal?: boolean | null
  notes?: string | null
  payment_link?: string | null
  discount_type?: DiscountType
  discount?: number
  discount_val?: number
  tax_per_item?: string | null
  tax_included?: boolean | null
  discount_per_item?: string | null
  sales_tax_type?: string | null
  sales_tax_address_type?: string | null
  items: CreateInvoiceItemPayload[]
  taxes?: Partial<Tax>[]
  customFields?: CustomFieldValue[]
  fields?: CustomFieldValue[]
}

export interface CreditNoteItemPayload {
  /** id of the ORIGINAL invoice item being credited. */
  id: number
  quantity: number
}

/**
 * Payload for POST /invoices/{id}/credit-note. An absent or empty `items` list
 * credits every remaining quantity, which is the full reversal.
 */
export interface CreateCreditNotePayload {
  items?: CreditNoteItemPayload[]
  reason?: string | null
}

export interface CreateInvoiceItemPayload {
  item_id?: number | null
  name: string
  description?: string | null
  hsn_sac?: string | null
  quantity: number
  price: number
  discount_type?: DiscountType
  discount?: number
  discount_val?: number
  tax?: number
  total?: number
  taxes?: Partial<Tax>[]
  unit_name?: string | null
}
