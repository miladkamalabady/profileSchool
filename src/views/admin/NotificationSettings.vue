<template>
  <div class="ns-wrap" dir="rtl">
    <div class="ns-card">
      <h2 class="ns-title">تنظیمات اطلاع‌رسانی پیام‌رسان بله</h2>

      <!-- ─── قالب‌های پیام ─── -->
      <section class="ns-section">
        <h3 class="ns-section-title">قالب‌های پیام</h3>
        <p class="ns-hint">
          متغیرهای قابل استفاده:
          <code>{requester_name}</code> نام متقاضی،
          <code>{request_id}</code> شماره نامه،
          <code>{subject}</code> موضوع،
          <code>{system}</code> نام سامانه،
          <code>{approver_name}</code> تأییدکننده،
          <code>{comment}</code> توضیحات
        </p>
        <p class="ns-hint">
        جهت غیرفعال کردن ارسال پیام، متن پیام را خالی قرار دهید. 
        </p>

        <div class="ns-tpl-list">
          <div v-for="tpl in templates" :key="tpl.key" class="ns-tpl-item">
            <label class="ns-tpl-label">{{ tpl.label }}</label>
            <textarea v-model="form[tpl.key]" :placeholder="tpl.placeholder" rows="3" />
          </div>
        </div>
      </section>

      <div class="ns-actions">
        <button class="ns-btn ns-btn-primary" :disabled="saving" @click="save">
          {{ saving ? 'در حال ذخیره...' : 'ذخیره تنظیمات' }}
        </button>
        <span v-if="saveMsg" :class="['ns-msg', saveMsg.ok ? 'ns-msg-ok' : 'ns-msg-err']">{{ saveMsg.text }}</span>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios'
import { apiHerasatUrl } from '@/constants/config'

const KEYS = [
  'tpl_submit_requester', 'tpl_submit_manager',
  'tpl_approved_step', 'tpl_approved_final',
  'tpl_rejected', 'tpl_returned',
]

function authHeader() {
  const user = JSON.parse(localStorage.getItem('user') || '{}')
  return user.token ? { Authorization: 'Bearer ' + user.token } : {}
}

export default {
  name: 'NotificationSettings',
  data() {
    return {
      form: Object.fromEntries(KEYS.map(k => [k, ''])),
      templates: [
        { key: 'tpl_submit_requester', label: 'ثبت درخواست — به متقاضی',              placeholder: 'سلام {requester_name}، درخواست دسترسی شما با شماره {request_id} ثبت شد.' },
        { key: 'tpl_submit_manager',   label: 'ثبت درخواست — به مدیر مستقیم',         placeholder: 'درخواست دسترسی {requester_name} به سامانه {system} در انتظار تأیید شماست.' },
        { key: 'tpl_approved_step',    label: 'تأیید مرحله — به صاحب کارتابل بعدی',  placeholder: 'درخواست دسترسی {requester_name} (شماره {request_id}) در کارتابل شما قرار گرفت.' },
        { key: 'tpl_approved_final',   label: 'تأیید نهایی — به متقاضی',              placeholder: 'سلام {requester_name}، درخواست دسترسی شما به سامانه {system} تأیید و صادر شد.' },
        { key: 'tpl_rejected',         label: 'رد درخواست — به متقاضی',               placeholder: 'سلام {requester_name}، متأسفانه درخواست دسترسی شما رد شد. دلیل: {comment}' },
        { key: 'tpl_returned',         label: 'استرداد درخواست — به متقاضی',          placeholder: 'سلام {requester_name}، درخواست شما جهت اصلاح بازگشت داده شد. توضیحات: {comment}' },
      ],
      saving: false,
      saveMsg: null,
    }
  },
  created() {
    this.load()
  },
  methods: {
    async load() {
      try {
        const res = await axios.get(`${apiHerasatUrl}/Notification/GetSettings`, { headers: authHeader() })
        if (res.data?.settings) {
          Object.assign(this.form, res.data.settings)
        }
      } catch (e) {
        console.error('load settings error', e)
      }
    },
    async save() {
      this.saving = true
      this.saveMsg = null
      try {
        await axios.post(`${apiHerasatUrl}/Notification/SaveSettings`, this.form, { headers: authHeader() })
        this.saveMsg = { ok: true, text: 'تنظیمات ذخیره شد' }
      } catch (e) {
        this.saveMsg = { ok: false, text: e?.response?.data?.message || 'خطا در ذخیره' }
      } finally {
        this.saving = false
      }
    },
  },
}
</script>

<style scoped>
.ns-wrap { display: flex; flex-direction: column; gap: 24px; }

.ns-card {
  background: #fff;
  border-radius: 12px;
  padding: 28px;
  box-shadow: 0 1px 6px rgba(0,0,0,.08);
}

.ns-title { font-size: 20px; font-weight: 700; color: #1a2236; margin-bottom: 24px; }
.ns-section { margin-bottom: 28px; }
.ns-section-title { font-size: 16px; font-weight: 600; color: #374151; margin-bottom: 16px; border-bottom: 2px solid #e5e7eb; padding-bottom: 8px; }

.ns-hint { font-size: 12px; color: #6b7280; background: #f9fafb; border-radius: 8px; padding: 10px 14px; margin-bottom: 16px; line-height: 2; }
.ns-hint code { background: #e5e7eb; border-radius: 4px; padding: 1px 5px; font-size: 12px; color: #374151; }

.ns-tpl-list { display: flex; flex-direction: column; gap: 16px; }
.ns-tpl-item { display: flex; flex-direction: column; gap: 6px; }
.ns-tpl-label { font-size: 13px; color: #374151; font-weight: 600; }
.ns-tpl-item textarea { border: 1px solid #d1d5db; border-radius: 8px; padding: 8px 12px; font-size: 14px; font-family: inherit; resize: vertical; direction: rtl; text-align: right; }
.ns-tpl-item textarea:focus { outline: none; border-color: #4a90d9; box-shadow: 0 0 0 3px rgba(74,144,217,.15); }

.ns-actions { display: flex; align-items: center; gap: 16px; padding-top: 8px; }

.ns-btn {
  padding: 9px 22px;
  border-radius: 8px;
  border: none;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: opacity .2s, background .2s;
}
.ns-btn:disabled { opacity: .6; cursor: not-allowed; }
.ns-btn-primary { background: #4a90d9; color: #fff; }
.ns-btn-primary:hover:not(:disabled) { background: #357abd; }

.ns-msg { font-size: 13px; font-weight: 500; }
.ns-msg-ok  { color: #16a34a; }
.ns-msg-err { color: #dc2626; }

</style>
