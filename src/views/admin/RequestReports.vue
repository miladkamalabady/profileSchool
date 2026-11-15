<template>
  <div>
    <!-- ── فیلترها ── -->
    <div class="rr-filters">
      <input v-model="search" class="rr-input" placeholder="جستجو (نام، کد ملی، سامانه)..." />
      <select v-model="filterStatus" class="rr-select">
        <option value="">همه وضعیت‌ها</option>
        <option v-for="s in statuses" :key="s.v" :value="s.v">{{ s.l }}</option>
      </select>
      <select v-model="filterSystem" class="rr-select">
        <option value="">همه سامانه‌ها</option>
        <option v-for="sys in systemOptions" :key="sys.code" :value="sys.code">{{ sys.name }}</option>
      </select>
      <select v-model="filterRole" class="rr-select">
        <option value="">همه نقش‌ها</option>
        <option v-for="r in roleOptions" :key="r" :value="r">{{ r }}</option>
      </select>

      <!-- بازه تاریخ شمسی -->
      <div class="rr-date-range" v-if="false">
        <div class="rr-jalali-picker">
          <input 
            class="rr-input" 
            :class="{ 'rr-input-error': fromDateError }"
            v-model="filters.fromDate"
            placeholder="1405/01/01"
            @input="onDateChange"
            @blur="validateDate('fromDate')"
          />
          <span v-if="fromDateError" class="rr-date-error">{{ fromDateError }}</span>
        </div>
        <span class="rr-date-sep">تا</span>
        <div class="rr-jalali-picker">
          <input 
            class="rr-input"
            :class="{ 'rr-input-error': toDateError }"
            v-model="filters.toDate"
            placeholder="1405/12/29"
            @input="onDateChange"
            @blur="validateDate('toDate')"
          />
          <span v-if="toDateError" class="rr-date-error">{{ toDateError }}</span>
        </div>
      </div>

      <button v-if="hasActiveFilters" class="rr-btn" @click="clearFilters">✕ پاک کردن فیلترها</button>
      <button class="rr-btn rr-btn-primary" @click="load">🔄 به‌روزرسانی</button>
    </div>

    <!-- ── کارت‌های آمار ── -->
    <div class="rr-stats">
      <div class="rr-stat-card" v-for="s in summaryCards" :key="s.label">
        <div class="rr-stat-num">{{ s.value }}</div>
        <div class="rr-stat-label">{{ s.label }}</div>
      </div>
    </div>

    <!-- ── جدول ── -->
    <div class="rr-card">
      <div v-if="loading" class="rr-state"><div class="rr-spinner"></div> در حال بارگذاری...</div>
      <div v-else-if="error" class="rr-state rr-error">⚠ {{ error }}</div>
      <div v-else-if="items.length === 0" class="rr-state">درخواستی یافت نشد.</div>
      <div v-else class="rr-table-wrap">
        <table class="rr-table">
          <thead>
            <tr>
              <th>#</th>
              <th>نام کاربر</th>
              <th>کد ملی</th>
              <th>سامانه</th>
              <th>نقش درخواستی</th>
              <th>تاریخ</th>
              <th>وضعیت</th>
              <th>در کارتابل</th>
              <th>عملیات</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(req, i) in items" :key="req.id || i">
              <td>{{ (currentPage - 1) * pageSize + i + 1 }}</td>
              <td>{{ req.user_full_name || req.requester_full_name || '—' }}</td>
              <td>{{ req.requester_national_code || '—' }}</td>
              <td>{{ req.system_name || req.system_title || '—' }}</td>
              <td>{{ req.access_role || '—' }}</td>
              <td>{{ formatDate(req.created_at) }}</td>
              <td><span :class="['rr-badge', badgeClass(req.status)]">{{ statusLabel(req.status) }}</span></td>
              <td>
                <span v-if="req.status === 'pending' && req.inbox_holder_name" class="rr-inbox-holder">
                  <span class="rr-inbox-step">{{ req.inbox_step_label }}</span>
                  <span class="rr-inbox-name">{{ req.inbox_holder_name }}</span>
                </span>
                <span v-else-if="req.status === 'pending'" class="rr-inbox-unknown">نامشخص</span>
                <span v-else class="rr-inbox-done">—</span>
              </td>
              <td>
                <button class="rr-btn rr-btn-sm" @click="showDetail(req)">🔍 جزییات</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- ── صفحه‌بندی (سمت سرور) ── -->
      <div v-if="total > 0" class="rr-pagination">
        <div class="rr-pagination-info">
          نمایش {{ pageStart }}–{{ pageEnd }} از {{ total }} درخواست
        </div>
        <div class="rr-pagination-controls">
          <select v-model.number="pageSize" class="rr-select rr-page-size">
            <option :value="10">۱۰ در صفحه</option>
            <option :value="25">۲۵ در صفحه</option>
            <option :value="50">۵۰ در صفحه</option>
            <option :value="100">۱۰۰ در صفحه</option>
          </select>
          <button class="rr-btn rr-btn-sm" :disabled="currentPage === 1" @click="goToPage(currentPage - 1)">‹ قبلی</button>
          <span class="rr-page-num">صفحه {{ currentPage }} از {{ totalPages }}</span>
          <button class="rr-btn rr-btn-sm" :disabled="currentPage === totalPages" @click="goToPage(currentPage + 1)">بعدی ›</button>
        </div>
      </div>
    </div>

    <!-- ── نمودار درخواست‌ها بر اساس سامانه ── -->
    <div class="rr-card rr-chart-card">
      <div class="rr-section-title rr-chart-title">میزان درخواست‌ها بر اساس سامانه</div>
      <div v-if="chartData.length === 0" class="rr-state">داده‌ای برای نمایش نیست.</div>
      <div v-else class="rr-chart">
        <div v-for="c in chartData" :key="c.name" class="rr-chart-row">
          <div class="rr-chart-label" :title="c.name">{{ c.name }}</div>
          <div class="rr-chart-bar-track">
            <div class="rr-chart-bar" :style="{ width: (c.count / maxChartValue * 100) + '%' }"></div>
          </div>
          <div class="rr-chart-value">{{ c.count }}</div>
        </div>
      </div>
    </div>

    <!-- ── مودال جزییات ── -->
    <div v-if="detail" class="rr-overlay" @click.self="closeDetail">
      <div class="rr-modal">
        <div class="rr-modal-header">
          <span class="rr-modal-title">جزییات درخواست #{{ detail.id }}</span>
          <button class="rr-close-btn" @click="closeDetail">✕</button>
        </div>

        <div v-if="detailLoading" class="rr-modal-state"><div class="rr-spinner"></div> در حال بارگذاری...</div>
        <div v-else-if="detailError" class="rr-modal-state rr-error">⚠ {{ detailError }}</div>
        <template v-else-if="detailData">

          <div class="rr-detail-grid">
            <div class="rr-detail-section">
              <div class="rr-section-title">اطلاعات درخواست</div>
              <div class="rr-field"><span class="rr-field-label">شماره نامه:</span><span>{{ detailData.letter_number || '—' }}</span></div>
              <div class="rr-field" v-if="detailData.automation_letter_number"><span class="rr-field-label">شماره نامه اتوماسیون:</span><span>{{ detailData.automation_letter_number }}</span></div>
              <div class="rr-field" v-if="detailData.automation_letter_date"><span class="rr-field-label">تاریخ نامه اتوماسیون:</span><span>{{ detailData.automation_letter_date }}</span></div>
              <div class="rr-field"><span class="rr-field-label">موضوع:</span><span>{{ subjectLabel(detailData.subject) }}</span></div>
              <div class="rr-field"><span class="rr-field-label">سامانه:</span><span>{{ detailData.system_name || detailData.system_title || '—' }}</span></div>
              <div class="rr-field"><span class="rr-field-label">نقش:</span><span>{{ detailData.access_role || '—' }}</span></div>
              <div class="rr-field"><span class="rr-field-label">سطح دسترسی:</span><span>{{ accessLabel(detailData.access_level) }}</span></div>
              <div class="rr-field"><span class="rr-field-label">سطح طبقه‌بندی:</span><span>{{ classLabel(detailData.classification_level) }}</span></div>
              <div class="rr-field"><span class="rr-field-label">محدوده:</span><span>{{ zoneLabel(detailData.access_zone) }}</span></div>
              <div class="rr-field"><span class="rr-field-label">وضعیت:</span>
                <span :class="['rr-badge', badgeClass(detailData.status)]">{{ statusLabel(detailData.status) }}</span>
              </div>
            </div>
            <div class="rr-detail-section">
              <div class="rr-section-title">اطلاعات درخواست‌دهنده</div>
              <div class="rr-field"><span class="rr-field-label">نام:</span><span>{{ detailData.requester_full_name || '—' }}</span></div>
              <div class="rr-field"><span class="rr-field-label">کد ملی:</span><span>{{ detailData.requester_national_code || '—' }}</span></div>
              <div class="rr-field"><span class="rr-field-label">سمت:</span><span>{{ detailData.requester_position || '—' }}</span></div>
              <div class="rr-field"><span class="rr-field-label">واحد سازمانی:</span><span>{{ detailData.requester_unit_des }}</span></div>
              <div class="rr-field"><span class="rr-field-label">استان:</span><span>{{ detailData.requester_province || '—' }}</span></div>
              <div class="rr-field"><span class="rr-field-label">منطقه:</span><span>{{ detailData.requester_region || '—' }}</span></div>
            </div>
          </div>

          <div class="rr-detail-section" v-if="detailData.manager_national_code">
            <div class="rr-section-title">مدیر بالادستی</div>
            <div class="rr-field"><span class="rr-field-label">نام:</span><span>{{ detailData.manager_full_name || '—' }}</span></div>
            <div class="rr-field"><span class="rr-field-label">کد ملی:</span><span>{{ detailData.manager_national_code }}</span></div>
          </div>

          <!-- وضعیت جاری در کارتابل -->
          <div v-if="detailData.status === 'pending'" class="rr-inbox-box">
            <span class="rr-inbox-icon">📬</span>
            <div>
              <div class="rr-inbox-box-label">{{ detail.inbox_step_label || 'در انتظار بررسی' }}</div>
              <div class="rr-inbox-box-name">{{ detail.inbox_holder_name || '—' }}</div>
            </div>
          </div>

          <!-- تاریخچه اقدامات (حداکثر ۱۰۰ رکورد آخر) -->
          <div class="rr-detail-section" v-if="detailHistory && detailHistory.length">
            <div class="rr-section-title">تاریخچه اقدامات</div>
            <div class="rr-history-list">
              <div v-for="(h, i) in detailHistory" :key="i" class="rr-history-item">
                <span :class="['rr-h-action', 'rr-action-' + h.action]">{{ actionLabel(h.action) }}</span>
                <div class="rr-h-info">
                  <span class="rr-h-who">{{ h.approver_name }}</span>
                  <span class="rr-h-role">({{ h.role_name }})</span>
                  <span class="rr-h-date">{{ formatDate(h.created_at) }}</span>
                </div>
                <div v-if="h.comment" class="rr-h-comment">{{ h.comment }}</div>
              </div>
            </div>
          </div>
          <div v-else-if="detailHistory" class="rr-detail-section">
            <div class="rr-section-title">تاریخچه اقدامات</div>
            <p class="rr-no-history">هنوز اقدامی ثبت نشده است.</p>
          </div>

        </template>
      </div>
    </div>

  </div>
</template>

<script>
import axios from 'axios'
import { apiHerasatUrl } from '@/constants/config'

const STATUS_MAP = {
  pending:  { l: 'در انتظار بررسی', c: 'pending' },
  approved: { l: 'تأیید شده',       c: 'approved' },
  rejected: { l: 'رد شده',          c: 'rejected' },
  returned: { l: 'بازگردانده شده',  c: 'returned' },
}
const ACTION_MAP  = { approved: 'تأیید', rejected: 'رد', returned: 'بازگشت' }
const ACCESS_MAP  = { user: 'کاربر سیستم', admin: 'مدیر سیستم' }
const CLASS_MAP   = { normal: 'عادی', confidential: 'محرمانه', topSecret: 'خیلی‌محرمانه' }
const ZONE_MAP    = { region: 'منطقه', province: 'استان', headquarter: 'ستاد' }
const SUBJECT_MAP = { software: 'سامانه نرم‌افزاری', hardware: 'تجهیزات سخت‌افزاری' }
const JALALI_MONTHS = ['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند']

function toJalali(dateStr) {
  if (!dateStr) return '—'
  const d = new Date(dateStr)
  if (isNaN(d)) return dateStr.substring(0, 10)
  const [jy, jm, jd] = gregorianToJalali(d.getFullYear(), d.getMonth() + 1, d.getDate())
  return `${jy}/${String(jm).padStart(2, '0')}/${String(jd).padStart(2, '0')}`
}

// میلادی → شمسی
function gregorianToJalali(gy, gm, gd) {
  const g_d = [31, 28 + ((gy % 4 === 0 && gy % 100 !== 0) || gy % 400 === 0 ? 1 : 0), 31, 30, 31, 30, 31, 31, 30, 31, 30, 31]
  let g_day_no = 365 * (gy - 1600) + Math.floor((gy - 1600 + 3) / 4) - Math.floor((gy - 1600 + 99) / 100) + Math.floor((gy - 1600 + 399) / 400)
  for (let i = 0; i < gm - 1; i++) g_day_no += g_d[i]
  g_day_no += gd - 1
  let j_day_no = g_day_no - 79
  const j_np = Math.floor(j_day_no / 12053); j_day_no %= 12053
  let jy = 979 + 33 * j_np + 4 * Math.floor(j_day_no / 1461)
  j_day_no %= 1461
  if (j_day_no >= 366) { jy += Math.floor((j_day_no - 1) / 365); j_day_no = (j_day_no - 1) % 365 }
  const j_d = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29]
  let ji = 0
  for (; ji < 11 && j_day_no >= j_d[ji]; ji++) j_day_no -= j_d[ji]
  return [jy, ji + 1, j_day_no + 1]
}

// شمسی → میلادی (برای ارسال به بک‌اند)
function jalaliToGregorian(jy, jm, jd) {
  let gy = jy <= 979 ? 621 : 1600
  jy -= jy <= 979 ? 0 : 979
  let days = (365 * jy) + (Math.floor(jy / 33) * 8) + Math.floor(((jy % 33) + 3) / 4)
  for (let i = 0; i < jm - 1; i++) days += i < 6 ? 31 : 30
  days += jd - 1
  days += gy === 621 ? 226899 : 355668
  gy += 400 * Math.floor(days / 146097); days %= 146097
  if (days > 36524) {
    days--
    gy += 100 * Math.floor(days / 36524); days %= 36524
    if (days >= 365) days++
  }
  gy += 4 * Math.floor(days / 1461); days %= 1461
  if (days > 365) {
    gy += Math.floor((days - 1) / 365); days = (days - 1) % 365
  }
  const g_d = [31, 28 + ((gy % 4 === 0 && gy % 100 !== 0) || gy % 400 === 0 ? 1 : 0), 31, 30, 31, 30, 31, 31, 30, 31, 30, 31]
  let gm = 0
  while (gm < 12 && days >= g_d[gm]) { days -= g_d[gm]; gm++ }
  return [gy, gm + 1, days + 1]
}

function isValidJalaliDate(jalaliDate) {
  if (!jalaliDate) return true // خالی مجاز است (فیلتر اختیاری)
  
  const cleaned = jalaliDate.trim()
  if (cleaned === '') return true
  
  // بررسی فرمت: باید سه بخش با اسلش باشد
  const parts = cleaned.split('/')
  if (parts.length !== 3) return false
  
  const jy = parseInt(parts[0])
  const jm = parseInt(parts[1])
  const jd = parseInt(parts[2])
  
  if (isNaN(jy) || isNaN(jm) || isNaN(jd)) return false
  if (jy < 1300 || jy > 1500) return false
  if (jm < 1 || jm > 12) return false
  
  // بررسی روز بر اساس ماه شمسی
  const daysInMonth = jm <= 6 ? 31 : 30
  // ماه آخر (اسفند) می‌تواند 29 یا 30 روز باشد
  const maxDays = jm === 12 ? 30 : daysInMonth
  if (jd < 1 || jd > maxDays) return false
  
  return true
}

function jalaliToIso(jalaliDate) {
  if (!jalaliDate) return ''
  const cleaned = jalaliDate.trim()
  if (cleaned === '') return ''
  
  const parts = cleaned.split('/')
  if (parts.length !== 3) return ''
  
  const jy = parseInt(parts[0])
  const jm = parseInt(parts[1])
  const jd = parseInt(parts[2])
  
  if (isNaN(jy) || isNaN(jm) || isNaN(jd)) return ''
  if (jy < 1300 || jy > 1500) return ''
  if (jm < 1 || jm > 12) return ''
  
  const daysInMonth = jm <= 6 ? 31 : 30
  const maxDays = jm === 12 ? 30 : daysInMonth
  if (jd < 1 || jd > maxDays) return ''
  
  const [gy, gm, gd] = jalaliToGregorian(jy, jm, jd)
  return `${gy}-${String(gm).padStart(2, '0')}-${String(gd).padStart(2, '0')}`
}

export default {
  name: 'RequestReports',
  data() {
    return {
      // فیلترها
      search: '',
      filterStatus: '',
      filterSystem: '',
      filterRole: '',
      filters: {
        fromDate: '',
        toDate: ''
      },
      // خطاهای تاریخ
      fromDateError: '',
      toDateError: '',

      // صفحه‌بندی سمت سرور
      currentPage: 1,
      pageSize: 10,
      total: 0,
      totalPages: 1,

      // داده‌ها
      items: [],
      chart: [],
      statusCounts: {},
      loading: false,
      error: null,

      // گزینه‌های فیلتر (از بک‌اند)
      systemOptions: [],
      roleOptions: [],

      statuses: [
        ...Object.entries(STATUS_MAP).map(([v, { l }]) => ({ v, l })),
        { v: 'approved_supervisor', l: 'تأیید مقام مستقیم انجام شده' },
        { v: 'approved_project_manager', l: 'تأیید مدیر پروژه انجام شده' },
        { v: 'pending_supervisor', l: 'در انتظار تأیید مقام مستقیم' },
        { v: 'pending_project_manager', l: 'در انتظار تأیید مدیر پروژه' },
      ],
      JALALI_MONTHS,

      // مودال جزییات
      detail: null,
      detailData: null,
      detailHistory: null,
      detailLoading: false,
      detailError: null,

      searchDebounce: null,
      dateDebounce: null,
      // برای جلوگیری از ارسال درخواست‌های تکراری
      lastLoadedFilters: {},
    }
  },
  computed: {
    hasActiveFilters() {
      return !!(this.search || this.filterStatus || this.filterSystem || this.filterRole ||
        this.filters.fromDate || this.filters.toDate)
    },
    pageStart() {
      return this.total === 0 ? 0 : (this.currentPage - 1) * this.pageSize + 1
    },
    pageEnd() {
      return Math.min(this.currentPage * this.pageSize, this.total)
    },
    chartData() {
      return (this.chart || []).map(c => ({ name: c.system_name || 'نامشخص', count: (c.cnt !== undefined ? +c.cnt : +c.count) }))
    },
    maxChartValue() {
      return Math.max(1, ...this.chartData.map(c => c.count))
    },
    summaryCards() {
      const sc = this.statusCounts || {}
      return [
        { label: 'کل درخواست‌ها', value: this.total },
        { label: 'در انتظار',     value: sc.pending   || 0 },
        { label: 'تأیید شده',     value: sc.approved  || 0 },
        { label: 'رد شده',        value: sc.rejected  || 0 },
      ]
    },
    // بررسی اینکه آیا تاریخ‌ها برای ارسال آماده هستند
    areDatesValid() {
      const fromValid = this.filters.fromDate === '' || isValidJalaliDate(this.filters.fromDate)
      const toValid = this.filters.toDate === '' || isValidJalaliDate(this.filters.toDate)
      return fromValid && toValid
    },
  },
  methods: {
    async loadFilterOptions() {
      try {
        const res = await axios.get(`${apiHerasatUrl}/Admin/GetRequestFilterOptions`)
        this.systemOptions = res.data.systems || []
        this.roleOptions   = res.data.roles   || []
      } catch (e) { /* فیلترها اختیاری‌اند؛ خطا مانع بارگذاری اصلی نمی‌شود */ }
    },
    
    // اعتبارسنجی تاریخ
    validateDate(field) {
      const value = this.filters[field]
      if (value && !isValidJalaliDate(value)) {
        this[field + 'Error'] = 'فرمت تاریخ صحیح نیست (مثال: 1404/01/01)'
        return false
      } else {
        this[field + 'Error'] = ''
        return true
      }
    },
    
    // بررسی تغییرات فیلترها برای جلوگیری از درخواست‌های تکراری
    hasFiltersChanged() {
      const current = {
        search: this.search,
        filterStatus: this.filterStatus,
        filterSystem: this.filterSystem,
        filterRole: this.filterRole,
        fromDate: this.filters.fromDate,
        toDate: this.filters.toDate,
        pageSize: this.pageSize,
        currentPage: this.currentPage,
      }
      const changed = JSON.stringify(current) !== JSON.stringify(this.lastLoadedFilters)
      if (changed) {
        this.lastLoadedFilters = current
      }
      return changed
    },
    
    
    async load() {
      // اگر تاریخ‌ها نامعتبر هستند، درخواست ارسال نشود
      if (!this.areDatesValid) {
        return
      }
      
      // بررسی اینکه آیا واقعاً تغییری رخ داده است
      if (!this.hasFiltersChanged()) {
        return
      }
      
      this.loading = true
      this.error = null
      try {
        const params = {
          page: this.currentPage,
          page_size: this.pageSize,
        }
        if (this.search) params.search = this.search
        if (this.filterStatus) params.status = this.filterStatus
        if (this.filterSystem) params.system_code = this.filterSystem
        if (this.filterRole) params.access_role = this.filterRole

        if (this.filters.fromDate) params.date_from = this.filters.fromDate
        if (this.filters.toDate) params.date_to = this.filters.toDate

        const res = await axios.get(`${apiHerasatUrl}/Admin/GetAllRequests`, { params })
        this.items         = res.data.data || []
        this.total          = res.data.total || 0
        this.totalPages     = res.data.total_pages || 1
        this.currentPage    = res.data.page || this.currentPage
        this.chart          = res.data.chart || []
        this.statusCounts   = res.data.status_counts || {}
        
        // ذخیره فیلترهای بارگذاری شده
        this.lastLoadedFilters = {
          search: this.search,
          filterStatus: this.filterStatus,
          filterSystem: this.filterSystem,
          filterRole: this.filterRole,
          fromDate: this.filters.fromDate,
          toDate: this.filters.toDate,
          pageSize: this.pageSize,
          currentPage: this.currentPage,
        }
      } catch (e) {
        this.error = 'خطا در دریافت درخواست‌ها'
      } finally {
        this.loading = false
      }
    },
    
    onDateChange() {
      // ابتدا اعتبارسنجی انجام شود
      const fromValid = this.validateDate('fromDate')
      const toValid = this.validateDate('toDate')
      
      // اگر هر دو تاریخ معتبر هستند یا خالی، با تأخیر بارگذاری مجدد
      if (fromValid && toValid) {
        clearTimeout(this.dateDebounce)
        this.dateDebounce = setTimeout(() => {
          this.currentPage = 1
          this.load()
        }, 500) // افزایش زمان تأخیر برای جلوگیری از درخواست‌های مکرر
      }
    },
    
    goToPage(p) {
      if (p < 1 || p > this.totalPages) return
      this.currentPage = p
      this.load()
    },
    
    clearFilters() {
      this.search = ''
      this.filterStatus = ''
      this.filterSystem = ''
      this.filterRole = ''
      this.filters.fromDate = ''
      this.filters.toDate = ''
      this.fromDateError = ''
      this.toDateError = ''
      this.lastLoadedFilters = {}
      // بارگذاری مجدد با فیلترهای پاک شده
      this.currentPage = 1
      this.load()
    },
    
    statusLabel(s)  { return STATUS_MAP[s]?.l   || s || '—' },
    badgeClass(s)   { return 'rr-badge-' + (STATUS_MAP[s]?.c || 'default') },
    actionLabel(a)  { return ACTION_MAP[a]      || a || '—' },
    accessLabel(a)  { return ACCESS_MAP[a]      || a || '—' },
    classLabel(c)   { return CLASS_MAP[c]       || c || '—' },
    zoneLabel(z)    { return ZONE_MAP[z]        || z || '—' },
    subjectLabel(s) { return SUBJECT_MAP[s]     || s || '—' },
    formatDate(d)   { return toJalali(d) },

    async showDetail(req) {
      this.detail        = req
      this.detailData    = null
      this.detailHistory = null
      this.detailError   = null
      this.detailLoading = true
      try {
        const res = await axios.get(`${apiHerasatUrl}/Admin/GetRequestDetail?id=${req.id}`)
        this.detailData    = res.data.data
        this.detailHistory = res.data.history
      } catch (e) {
        this.detailError = 'خطا در دریافت جزییات'
      } finally {
        this.detailLoading = false
      }
    },
    closeDetail() {
      this.detail     = null
      this.detailData = null
    },
  },
  created() {
    this.loadFilterOptions()
    this.load()
  },
  watch: {
    // جستجو با تأخیر (debounce) به بک‌اند ارسال می‌شود
    search() {
      clearTimeout(this.searchDebounce)
      this.searchDebounce = setTimeout(() => {
        this.currentPage = 1
        this.load()
      }, 400)
    },
    filterStatus() { this.currentPage = 1; this.load() },
    filterSystem() { this.currentPage = 1; this.load() },
    filterRole()   { this.currentPage = 1; this.load() },
    pageSize()  { this.currentPage = 1; this.load() },
  },
}
</script>

<style scoped>
/* استایل‌های قبلی بدون تغییر */
.rr-filters { display:flex; gap:10px; margin-bottom:16px; flex-wrap:wrap; align-items:center; }
.rr-input  { flex:1; min-width:200px; padding:8px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px; }
.rr-input-error { border-color: #dc2626 !important; }
.rr-select { padding:8px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px; min-width:160px; }
.rr-date-range { display:flex; align-items:center; gap:6px; flex-wrap:wrap; }
.rr-jalali-picker { display:flex; flex-direction:column; gap:2px; }
.rr-jalali-picker .rr-input { min-width:150px; width:150px; }
.rr-date-error { font-size:11px; color:#dc2626; margin-top:2px; }
.rr-date-sep { font-size:13px; color:#9ca3af; padding:0 4px; }

/* استایل‌های باقیمانده مانند قبل */
.rr-stats { display:grid; grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); gap:12px; margin-bottom:20px; }
.rr-stat-card { background:#fff; border-radius:12px; padding:20px 16px; text-align:center; box-shadow:0 1px 4px rgba(0,0,0,.06); }
.rr-stat-num  { font-size:28px; font-weight:700; color:#1a2236; }
.rr-stat-label{ font-size:13px; color:#6b7280; margin-top:4px; }

.rr-card { background:#fff; border-radius:12px; box-shadow:0 1px 4px rgba(0,0,0,.06); overflow:hidden; }
.rr-state { padding:40px; text-align:center; color:#6b7280; display:flex; align-items:center; justify-content:center; gap:10px; }
.rr-error { color:#dc2626; }
.rr-spinner { width:20px; height:20px; border:3px solid #e5e7eb; border-top-color:#4a90d9; border-radius:50%; animation:spin .8s linear infinite; }
@keyframes spin { to { transform:rotate(360deg) } }

.rr-table-wrap { overflow-x:auto; }
.rr-table { width:100%; border-collapse:collapse; font-size:14px; }
.rr-table th { background:#f8fafc; padding:12px 16px; text-align:right; font-weight:600; color:#374151; border-bottom:1px solid #e5e7eb; white-space:nowrap; }
.rr-table td { padding:10px 16px; border-bottom:1px solid #f3f4f6; color:#4b5563; vertical-align:middle; }
.rr-table tr:last-child td { border-bottom:none; }
.rr-table tr:hover td { background:#f9fafb; }

.rr-inbox-holder { display:flex; flex-direction:column; gap:2px; }
.rr-inbox-step   { font-size:11px; color:#9ca3af; }
.rr-inbox-name   { font-size:13px; color:#1a2236; font-weight:600; }
.rr-inbox-unknown{ font-size:12px; color:#d97706; }
.rr-inbox-done   { color:#d1d5db; }

.rr-badge { padding:3px 10px; border-radius:20px; font-size:12px; font-weight:600; }
.rr-badge-approved { background:#d1fae5; color:#065f46; }
.rr-badge-rejected { background:#fee2e2; color:#991b1b; }
.rr-badge-pending  { background:#fef3c7; color:#92400e; }
.rr-badge-returned { background:#ede9fe; color:#5b21b6; }
.rr-badge-default  { background:#f3f4f6; color:#6b7280; }

.rr-btn { padding:6px 14px; border:1px solid #d1d5db; border-radius:8px; background:#fff; font-size:13px; cursor:pointer; transition:background .2s; }
.rr-btn:hover { background:#f3f4f6; }
.rr-btn-primary { background:#4a90d9; color:#fff; border-color:#4a90d9; }
.rr-btn-primary:hover { background:#357abd; }
.rr-btn-sm { padding:4px 10px; font-size:12px; }
.rr-btn-sm:disabled { opacity:.5; cursor:not-allowed; }

/* ── مودال ── */
.rr-overlay { position:fixed; inset:0; background:rgba(0,0,0,.45); display:flex; align-items:center; justify-content:center; z-index:999; padding:16px; }
.rr-modal { background:#fff; border-radius:14px; width:100%; max-width:720px; max-height:90vh; overflow-y:auto; display:flex; flex-direction:column; }
.rr-modal-header { display:flex; align-items:center; justify-content:space-between; padding:20px 24px 16px; border-bottom:1px solid #e5e7eb; position:sticky; top:0; background:#fff; z-index:1; }
.rr-modal-title { font-size:16px; font-weight:700; color:#1a2236; }
.rr-close-btn { background:none; border:none; font-size:18px; cursor:pointer; color:#9ca3af; padding:4px 8px; border-radius:6px; }
.rr-close-btn:hover { background:#f3f4f6; color:#374151; }
.rr-modal-state { padding:40px; text-align:center; color:#6b7280; display:flex; align-items:center; justify-content:center; gap:10px; }

.rr-detail-grid { display:grid; grid-template-columns:1fr 1fr; gap:0; padding:0 24px; }
@media (max-width:540px) { .rr-detail-grid { grid-template-columns:1fr; } }

.rr-detail-section { padding:16px 0; border-bottom:1px solid #f3f4f6; }
.rr-detail-grid > .rr-detail-section { padding:16px 12px; }
.rr-section-title { font-size:13px; font-weight:700; color:#4a90d9; margin-bottom:10px; text-transform:uppercase; letter-spacing:.5px; }
.rr-field { display:flex; gap:8px; margin-bottom:6px; font-size:13px; flex-wrap:wrap; }
.rr-field-label { color:#9ca3af; min-width:100px; flex-shrink:0; }

.rr-inbox-box { display:flex; align-items:center; gap:14px; background:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:14px 20px; margin:0 24px 16px; }
.rr-inbox-icon { font-size:24px; }
.rr-inbox-box-label { font-size:12px; color:#92400e; margin-bottom:2px; }
.rr-inbox-box-name  { font-size:15px; font-weight:700; color:#78350f; }

.rr-history-list { display:flex; flex-direction:column; gap:8px; padding:0 24px; }
.rr-history-item { background:#f9fafb; border-radius:8px; padding:12px 14px; }
.rr-detail-section:last-child { margin:0 0 8px; }
.rr-detail-section .rr-section-title { padding:0 24px; }

.rr-h-action { display:inline-block; padding:2px 10px; border-radius:20px; font-size:12px; font-weight:600; margin-bottom:4px; }
.rr-action-approved { background:#d1fae5; color:#065f46; }
.rr-action-rejected { background:#fee2e2; color:#991b1b; }
.rr-action-returned { background:#ede9fe; color:#5b21b6; }
.rr-h-info { display:flex; gap:8px; font-size:13px; color:#4b5563; flex-wrap:wrap; align-items:center; }
.rr-h-who  { font-weight:600; color:#1a2236; }
.rr-h-role { color:#9ca3af; }
.rr-h-date { color:#9ca3af; margin-right:auto; }
.rr-h-comment { margin-top:6px; font-size:13px; color:#6b7280; border-right:3px solid #e5e7eb; padding-right:10px; }
.rr-no-history { font-size:13px; color:#9ca3af; padding:0 24px; }

/* ── صفحه‌بندی ── */
.rr-pagination { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; padding:14px 16px; border-top:1px solid #f3f4f6; }
.rr-pagination-info { font-size:13px; color:#6b7280; }
.rr-pagination-controls { display:flex; align-items:center; gap:10px; }
.rr-page-size { min-width:110px; padding:6px 10px; }
.rr-page-num { font-size:13px; color:#4b5563; white-space:nowrap; }

/* ── نمودار ── */
.rr-chart-card { margin-top:20px; padding:20px 24px; }
.rr-chart-title { margin-bottom:16px; }
.rr-chart { display:flex; flex-direction:column; gap:10px; }
.rr-chart-row { display:grid; grid-template-columns:140px 1fr 40px; align-items:center; gap:10px; }
.rr-chart-label { font-size:13px; color:#374151; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.rr-chart-bar-track { background:#f3f4f6; border-radius:6px; height:16px; overflow:hidden; }
.rr-chart-bar { background:linear-gradient(90deg,#4a90d9,#357abd); height:100%; border-radius:6px; transition:width .3s ease; min-width:2px; }
.rr-chart-value { font-size:13px; font-weight:600; color:#1a2236; text-align:left; }
@media (max-width:540px) { .rr-chart-row { grid-template-columns:90px 1fr 32px; } }
</style>