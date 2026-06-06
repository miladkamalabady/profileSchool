<template>
  <div class="list-wrapper" dir="rtl">
    <div class="list-page">

      <!-- ===== Header ===== -->
      <div class="page-header">
        <div class="header-right">مرکز حراست وزارت آموزش و پرورش</div>
        <div class="header-left">
          <button class="new-request-btn" @click="$router.push({ name: 'accessRequestForm' })">
            + درخواست جدید
          </button>
        </div>
      </div>

      <!-- ===== کارت کاربر ===== -->
      <div v-if="currentUser" class="user-card">
        <div class="user-info">
          <span class="user-name">{{ currentUser.fullName }}</span>
          <span class="user-nc">کد ملی: {{ currentUser.nationalCode }}</span>
          <span v-if="currentUser.position" class="user-pos">{{ currentUser.position }}</span>
        </div>
        <div class="user-roles">
          <span v-for="role in userRoles" :key="role" class="role-badge">{{ role }}</span>
        </div>
      </div>

      <!-- ===== تب‌ها ===== -->
      <div class="tabs">
        <button
          :class="['tab-btn', { active: activeTab === 'mine' }]"
          @click="activeTab = 'mine'"
        >
          درخواست‌های من
          <span class="tab-badge">{{ myRequests.length }}</span>
        </button>
        <button
          :class="['tab-btn', { active: activeTab === 'inbox' }]"
          @click="activeTab = 'inbox'"
        >
          کارتابل
          <span :class="['tab-badge', pendingInbox.length > 0 ? 'pending' : '']">{{ pendingInbox.length }}</span>
        </button>
        <button
          v-if="archiveRequests.length > 0"
          :class="['tab-btn', { active: activeTab === 'archive' }]"
          @click="activeTab = 'archive'"
        >
          آرشیو اقدامات
          <span class="tab-badge">{{ archiveRequests.length }}</span>
        </button>
      </div>

      <!-- ===== وضعیت بارگذاری / خطا ===== -->
      <div v-if="loading" class="empty-state">در حال بارگذاری...</div>
      <div v-else-if="error" class="empty-state error-state">{{ error }}</div>

      <!-- ===== درخواست‌های من ===== -->
      <div v-else-if="activeTab === 'mine'" class="tab-content">
        <div v-if="myRequests.length === 0" class="empty-state">
          درخواستی ثبت نشده است.
        </div>
        <table v-else class="req-table">
          <thead>
            <tr>
              <th>شماره</th>
              <th>عنوان سامانه</th>
              <th>حوزه</th>
              <th>تاریخ</th>
              <th>پیشرفت</th>
              <th>عملیات</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="req in myRequests" :key="req.id">
              <td>{{ req.letterNumber || req.id }}</td>
              <td>{{ req.systemTitle }}</td>
              <td>{{ zoneLabel(req.accessZone) }}</td>
              <td>{{ req.date }}</td>
              <td class="wizard-cell">
                <mini-wizard :req="req" />
              </td>
              <td>
                <button class="view-btn" @click="viewRequest(req.id)">مشاهده</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- ===== کارتابل ===== -->
      <div v-else-if="activeTab === 'inbox'" class="tab-content">
        <div v-if="inboxRequests.length === 0" class="empty-state">
          درخواستی در کارتابل وجود ندارد.
        </div>
        <table v-else class="req-table">
          <thead>
            <tr>
              <th>شماره</th>
              <th>درخواست‌کننده</th>
              <th>سامانه</th>
              <th>حوزه</th>
              <th>تاریخ</th>
              <th>پیشرفت</th>
              <th>عملیات</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="req in inboxRequests" :key="req.id">
              <td>{{ req.letterNumber || req.id }}</td>
              <td>{{ req.fullName }}</td>
              <td>{{ req.systemTitle }}</td>
              <td>{{ zoneLabel(req.accessZone) }}</td>
              <td>{{ req.date }}</td>
              <td class="wizard-cell">
                <mini-wizard :req="req" />
              </td>
              <td>
                <button class="view-btn" @click="viewRequest(req.id)">بررسی</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- ===== آرشیو اقدامات ===== -->
      <div v-else-if="activeTab === 'archive'" class="tab-content">
        <div v-if="archiveRequests.length === 0" class="empty-state">
          اقدامی در آرشیو وجود ندارد.
        </div>
        <table v-else class="req-table">
          <thead>
            <tr>
              <th>شماره</th>
              <th>درخواست‌کننده</th>
              <th>سامانه</th>
              <th>نقش من</th>
              <th>اقدام من</th>
              <th>تاریخ اقدام</th>
              <th>وضعیت فعلی</th>
              <th>عملیات</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="req in archiveRequests" :key="req.id + '_' + req.actedAt+'_'+actionLabel(req.myAction)">
              <td>{{ req.letterNumber || req.id }}</td>
              <td>{{ req.fullName }}</td>
              <td>{{ req.systemTitle }}</td>
              <td>{{ req.myRole }}</td>
              <td><span :class="['action-badge', req.myAction]">{{ actionLabel(req.myAction) }}</span></td>
              <td>{{ req.actedAt }}</td>
              <td><span :class="['status-badge', req.status]">{{ statusLabel(req.status) }}</span></td>
              <td>
                <button class="view-btn" @click="viewRequest(req.id)">مشاهده</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

    </div>
  </div>
</template>

<script>
import { mapGetters } from 'vuex'
import axios from 'axios'
import { apiHerasatUrl } from '@/constants/config'
import MiniWizard from './MiniWizard.vue'

export default {
  name: 'AccessRequestList',
  components: { MiniWizard },
  data() {
    return {
      activeTab: 'mine',
      myRequests: [],
      inboxRequests: [],
      archiveRequests: [],
      loading: false,
      error: '',
    }
  },
  computed: {
    ...mapGetters(['currentUser']),
    nationalCode() {
      const u = this.currentUser || {}
      return u.nationalCode || u.national_code || ''
    },
    pendingInbox() {
      return this.inboxRequests.filter(r => r.status === 'pending')
    },
    userRoles() {
      if (!this.inboxRequests.length) return []
      const roles = new Set()
      this.inboxRequests.forEach(r => {
        if (r.currentStep === 0) roles.add('مدیر مستقیم')
        if (r.currentStep === 1) roles.add('مدیر پروژه')
        if (r.currentStep === 2) roles.add('مسئول حراست')
      })
      return [...roles]
    },
  },
  watch: {
    currentUser: {
      immediate: true,
      handler(val) {
        if (val) this.loadAll()
      },
    },
  },
  methods: {
    async loadAll() {
      const nc = this.nationalCode
      if (!nc) return
      this.loading = true
      this.error = ''
      try {
        const [mine, inbox, archive] = await Promise.all([
          axios.get(`${apiHerasatUrl}/AccessRequest/GetList`,    { params: { national_code: nc } }),
          axios.get(`${apiHerasatUrl}/AccessRequest/GetInbox`,   { params: { national_code: nc } }),
          axios.get(`${apiHerasatUrl}/AccessRequest/GetArchive`, { params: { national_code: nc } }),
        ])
        this.myRequests      = (mine.data?.data    || []).map(this.normalizeRow)
        this.inboxRequests   = (inbox.data?.data   || []).map(this.normalizeRow)
        this.archiveRequests = (archive.data?.data || []).map(this.normalizeArchiveRow)
      } catch {
        this.error = 'خطا در دریافت اطلاعات از سرور'
      } finally {
        this.loading = false
      }
    },
    normalizeRow(r) {
      return {
        id:           r.id,
        letterNumber: r.letter_number,
        systemTitle:  r.system_title,
        accessZone:   r.access_zone,
        date:         r.letter_date || r.created_at?.slice(0, 10) || '',
        status:       r.status,
        currentStep:  Number(r.current_step),
        fullName:     r.requester_full_name || '',
      }
    },
    normalizeArchiveRow(r) {
      return {
        id:           r.id,
        letterNumber: r.letter_number,
        systemTitle:  r.system_title,
        accessZone:   r.access_zone,
        status:       r.status,
        currentStep:  Number(r.current_step),
        fullName:     r.requester_full_name || '',
        myAction:     r.my_action || '',
        myRole:       r.my_role   || '',
        actedAt:      r.acted_at  ? r.acted_at.slice(0, 10) : '',
      }
    },
    actionLabel(action) {
      const map = { approved: 'تأیید', rejected: 'رد', returned: 'بازگشت' }
      return map[action] || action
    },
    statusLabel(status) {
      const map = {
        pending:  'در انتظار',
        approved: 'تأیید شده',
        rejected: 'رد شده',
        returned: 'بازگشت داده شده',
        cancelled:'لغو شده',
      }
      return map[status] || status
    },
    viewRequest(id) {
      this.$router.push({ name: 'accessRequestReview', params: { id } })
    },
    zoneLabel(zone) {
      const map = { region: 'منطقه', province: 'استان', headquarter: 'ستاد' }
      return map[zone] || zone
    },
  },
}
</script>

<style scoped>
.list-wrapper {
  background: #f5f5f5;
  min-height: 100vh;
  padding: 20px;
  font-family: 'IRANSans', 'Tahoma', sans-serif;
}
.list-page {
  background: #fff;
  border: 2px solid #333;
  max-width: 960px;
  margin: 0 auto;
  font-size: 13px;
  color: #111;
}

/* ===== کارت کاربر ===== */
.user-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 8px;
  padding: 10px 16px;
  background: #f0f6ff;
  border-bottom: 1px solid #c8dff7;
}
.user-info {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
}
.user-name { font-weight: bold; font-size: 13px; color: #0055a5; }
.user-nc   { font-size: 12px; color: #555; }
.user-pos  { font-size: 12px; color: #777; }
.user-roles { display: flex; gap: 6px; flex-wrap: wrap; }
.role-badge {
  background: #0055a5;
  color: #fff;
  font-size: 11px;
  padding: 2px 10px;
  border-radius: 10px;
  font-weight: bold;
}

/* ===== Header ===== */
.page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-bottom: 2px solid #333;
  padding: 10px 14px;
  background: #f0f0f0;
}
.page-header .header-right {
  font-weight: bold;
  font-size: 13px;
}
.new-request-btn {
  background: #0055a5;
  color: #fff;
  border: none;
  padding: 7px 18px;
  font-size: 13px;
  font-family: inherit;
  border-radius: 4px;
  cursor: pointer;
}
.new-request-btn:hover { background: #003d7a; }

/* ===== تب‌ها ===== */
.tabs {
  display: flex;
  border-bottom: 2px solid #0055a5;
  background: #f9f9f9;
}
.tab-btn {
  padding: 10px 24px;
  font-size: 13px;
  font-family: inherit;
  border: none;
  background: transparent;
  cursor: pointer;
  color: #555;
  display: flex;
  align-items: center;
  gap: 8px;
  border-bottom: 3px solid transparent;
  margin-bottom: -2px;
  transition: all 0.15s;
}
.tab-btn.active {
  color: #0055a5;
  font-weight: bold;
  border-bottom-color: #0055a5;
  background: #fff;
}
.tab-badge {
  background: #ddd;
  color: #333;
  border-radius: 10px;
  padding: 1px 8px;
  font-size: 11px;
  font-weight: bold;
}
.tab-badge.pending {
  background: #ffc107;
  color: #333;
}

/* ===== محتوای تب ===== */
.tab-content { padding: 16px 14px; }
.empty-state {
  text-align: center;
  color: #888;
  padding: 40px 0;
  font-size: 13px;
}

/* ===== جدول ===== */
.req-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12.5px;
}
.req-table th {
  background: #e8e8e8;
  border: 1px solid #ccc;
  padding: 8px 10px;
  text-align: center;
  font-weight: bold;
  white-space: nowrap;
}
.req-table td {
  border: 1px solid #ddd;
  padding: 7px 10px;
  text-align: center;
  vertical-align: middle;
}
.req-table tbody tr:hover { background: #f5f8ff; }
.row-pending { background: #fffbf0; }

/* ===== badge وضعیت ===== */
.status-badge {
  display: inline-block;
  padding: 3px 10px;
  border-radius: 10px;
  font-size: 11px;
  font-weight: bold;
}
.status-badge.pending  { background: #fff3cd; color: #856404; }
.status-badge.approved { background: #d4edda; color: #155724; }
.status-badge.rejected { background: #f8d7da; color: #721c24; }
.status-badge.returned   { background: #e2e3e5; color: #383d41; }
.status-badge.cancelled  { background: #f5c6cb; color: #721c24; }
.error-state { color: #721c24; }

/* ===== badge اقدام آرشیو ===== */
.action-badge {
  display: inline-block;
  padding: 3px 10px;
  border-radius: 10px;
  font-size: 11px;
  font-weight: bold;
}
.action-badge.approved { background: #d4edda; color: #155724; }
.action-badge.rejected { background: #f8d7da; color: #721c24; }
.action-badge.returned { background: #e2e3e5; color: #383d41; }

/* ===== wizard cell ===== */
.wizard-cell { padding: 6px 10px !important; min-width: 140px; }

/* ===== دکمه مشاهده ===== */
.view-btn {
  background: #0055a5;
  color: #fff;
  border: none;
  padding: 4px 14px;
  font-size: 12px;
  font-family: inherit;
  border-radius: 3px;
  cursor: pointer;
}
.view-btn:hover { background: #003d7a; }
</style>
