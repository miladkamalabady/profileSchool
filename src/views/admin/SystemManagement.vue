<template>
  <div>
    <!-- ── نوار ابزار ── -->
    <div class="sm-toolbar">
      <input v-model="search" class="sm-input" placeholder="جستجو (نام سامانه)..." />
      <button v-if="isSuperAdmin" class="sm-btn sm-btn-primary" @click="openAdd">+ افزودن سامانه</button>
      <button class="sm-btn" @click="load">🔄 به‌روزرسانی</button>
    </div>

    <!-- ── جدول ── -->
    <div class="sm-card">
      <div v-if="loading" class="sm-state"><div class="sm-spinner"></div> در حال بارگذاری...</div>
      <div v-else-if="error" class="sm-state sm-error">⚠ {{ error }}</div>
      <div v-else-if="filtered.length === 0" class="sm-state">سامانه‌ای یافت نشد.</div>
      <div v-else class="sm-table-wrap">
        <table class="sm-table">
          <thead>
            <tr>
              <th>#</th>
              <th>نام سامانه</th>
              <th>کد</th>
              <th>درگاه</th>
              <th>درخواست‌ها</th>
              <th>وضعیت</th>
              <th>عملیات</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(sys, i) in filtered" :key="sys.id || i">
              <td>{{ i + 1 }}</td>
              <td>{{ sys.name || '—' }}</td>
              <td><code class="sm-code">{{ sys.code || '—' }}</code></td>
              <td class="sm-gateway">{{ sys.gateway || '—' }}</td>
              <td>
                <span v-if="sys.request_count > 0" class="sm-badge sm-badge-warn">{{ sys.request_count }}</span>
                <span v-else class="sm-badge sm-badge-active">۰</span>
              </td>
              <td><span :class="['sm-badge', sys.is_active != 0 ? 'sm-badge-active' : 'sm-badge-inactive']">{{ sys.is_active != 0 ? 'فعال' : 'غیرفعال' }}</span></td>
              <td class="sm-actions">
                <button
                  v-if="isSuperAdmin"
                  :class="['sm-btn sm-btn-sm', sys.is_active != 0 ? 'sm-btn-deactivate' : 'sm-btn-activate']"
                  @click="toggle(sys)"
                  :disabled="togglingId === sys.id"
                  :title="sys.is_active != 0 ? 'غیرفعال کردن' : 'فعال کردن'"
                >{{ sys.is_active != 0 ? '⏸ غیرفعال' : '▶ فعال' }}</button>
                <button
                  v-if="isSuperAdmin"
                  class="sm-btn sm-btn-sm sm-btn-danger"
                  @click="confirmDelete(sys)"
                  :disabled="sys.request_count > 0"
                  :title="sys.request_count > 0 ? 'این سامانه درخواست دارد و قابل حذف نیست' : 'حذف'"
                >🗑</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ── مودال افزودن ── -->
    <div v-if="showModal" class="sm-overlay" @click.self="closeModal">
      <div class="sm-modal">
        <div class="sm-modal-title">افزودن سامانه جدید</div>
        <div class="sm-form">
          <div class="sm-field">
            <label>کد سامانه *</label>
            <input v-model="form.code" class="sm-input" placeholder="مثلاً: schools (حداکثر ۲۰ کاراکتر)" maxlength="20" />
          </div>
          <div class="sm-field">
            <label>نام سامانه *</label>
            <input v-model="form.name" class="sm-input" placeholder="مثلاً: سامانه مدارس" />
          </div>
          <div class="sm-field">
            <label>درگاه (URL)</label>
            <input v-model="form.gateway" class="sm-input" placeholder="مثلاً: https://schools.medu.ir" />
          </div>
        </div>
        <div class="sm-modal-actions">
          <button class="sm-btn sm-btn-primary" @click="save" :disabled="saving">
            {{ saving ? 'در حال ذخیره...' : '💾 ذخیره' }}
          </button>
          <button class="sm-btn" @click="closeModal">انصراف</button>
        </div>
        <div v-if="formError" class="sm-error-msg">{{ formError }}</div>
      </div>
    </div>

    <!-- ── مودال حذف ── -->
    <div v-if="deleteTarget" class="sm-overlay" @click.self="deleteTarget = null">
      <div class="sm-modal sm-modal-sm">
        <div class="sm-modal-title">حذف سامانه</div>
        <p class="sm-confirm-msg">آیا از حذف سامانه <strong>{{ deleteTarget.name }}</strong> اطمینان دارید؟</p>
        <div v-if="deleteError" class="sm-error-msg">{{ deleteError }}</div>
        <div class="sm-modal-actions">
          <button class="sm-btn sm-btn-danger" @click="doDelete" :disabled="saving">
            {{ saving ? 'در حال حذف...' : 'بله، حذف شود' }}
          </button>
          <button class="sm-btn" @click="deleteTarget = null">انصراف</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { mapGetters } from 'vuex'
export default {
  name: 'SystemManagement',
  data() {
    return {
      search: '',
      showModal: false,
      deleteTarget: null,
      saving: false,
      formError: null,
      deleteError: null,
      togglingId: null,
      form: { code: '', name: '', gateway: '' },
    }
  },
  computed: {
    ...mapGetters({ list: 'admin/systems', loading: 'admin/loading', error: 'admin/error', currentUser: 'currentUser' }),
    isSuperAdmin() { return !!(this.currentUser?.isAdmin) },
    filtered() {
      if (!this.search) return this.list
      const q = this.search.toLowerCase()
      return this.list.filter(s =>
        (s.name || '').toLowerCase().includes(q) ||
        (s.code || '').toLowerCase().includes(q)
      )
    },
  },
  methods: {
    load() { this.$store.dispatch('admin/fetchSystems') },
    openAdd() { this.form = { code: '', name: '', gateway: '' }; this.formError = null; this.showModal = true },
    closeModal() { this.showModal = false },
    confirmDelete(s) { this.deleteTarget = s; this.deleteError = null },
    async save() {
      if (!this.form.code.trim()) { this.formError = 'کد سامانه الزامی است'; return }
      if (!this.form.name.trim()) { this.formError = 'نام سامانه الزامی است'; return }
      this.saving = true; this.formError = null
      try {
        await this.$store.dispatch('admin/saveSystem', this.form)
        this.showModal = false
      } catch (e) { this.formError = e?.response?.data?.message || 'خطا در ذخیره اطلاعات' }
      finally { this.saving = false }
    },
    async doDelete() {
      this.saving = true; this.deleteError = null
      try {
        await this.$store.dispatch('admin/deleteSystem', this.deleteTarget.id)
        this.deleteTarget = null
      } catch (e) { this.deleteError = e?.response?.data?.message || 'خطا در حذف' }
      finally { this.saving = false }
    },
    async toggle(sys) {
      this.togglingId = sys.id
      try {
        await this.$store.dispatch('admin/toggleSystem', { id: sys.id, is_active: sys.is_active != 0 ? 0 : 1 })
      } catch (e) { alert(e?.message || 'خطا در تغییر وضعیت') }
      finally { this.togglingId = null }
    },
  },
  created() { this.load() },
}
</script>

<style scoped>
.sm-toolbar { display:flex; gap:10px; margin-bottom:16px; flex-wrap:wrap; }
.sm-input { flex:1; min-width:180px; padding:8px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px; font-family:inherit; }
.sm-textarea { resize:vertical; min-height:72px; width:100%; }

.sm-card { background:#fff; border-radius:12px; box-shadow:0 1px 4px rgba(0,0,0,.06); overflow:hidden; }
.sm-state { padding:40px; text-align:center; color:#6b7280; display:flex; align-items:center; justify-content:center; gap:10px; }
.sm-error { color:#dc2626; }
.sm-spinner { width:20px; height:20px; border:3px solid #e5e7eb; border-top-color:#4a90d9; border-radius:50%; animation:spin .8s linear infinite; }
@keyframes spin { to { transform:rotate(360deg) } }

.sm-table-wrap { overflow-x:auto; }
.sm-table { width:100%; border-collapse:collapse; font-size:14px; }
.sm-table th { background:#f8fafc; padding:12px 16px; text-align:right; font-weight:600; color:#374151; border-bottom:1px solid #e5e7eb; }
.sm-table td { padding:11px 16px; border-bottom:1px solid #f3f4f6; color:#4b5563; }
.sm-table tr:last-child td { border-bottom:none; }
.sm-table tr:hover td { background:#f9fafb; }
.sm-actions { display:flex; gap:6px; }

.sm-badge { padding:3px 10px; border-radius:20px; font-size:12px; font-weight:600; }
.sm-badge-active   { background:#d1fae5; color:#065f46; }
.sm-badge-inactive { background:#fee2e2; color:#991b1b; }
.sm-badge-warn     { background:#fef3c7; color:#92400e; }
.sm-code  { background:#f3f4f6; color:#374151; padding:2px 7px; border-radius:5px; font-size:12px; }
.sm-gateway { font-size:12px; color:#6b7280; max-width:200px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.sm-btn-danger:disabled    { opacity:.4; cursor:not-allowed; }
.sm-btn-deactivate { background:#fff7ed; color:#c2410c; border-color:#fdba74; }
.sm-btn-deactivate:hover { background:#ffedd5; }
.sm-btn-activate   { background:#f0fdf4; color:#15803d; border-color:#86efac; }
.sm-btn-activate:hover   { background:#dcfce7; }
.sm-btn-deactivate:disabled, .sm-btn-activate:disabled { opacity:.5; cursor:not-allowed; }

.sm-btn { padding:7px 14px; border:1px solid #d1d5db; border-radius:8px; background:#fff; font-size:13px; cursor:pointer; transition:background .2s; white-space:nowrap; }
.sm-btn:hover { background:#f3f4f6; }
.sm-btn-primary { background:#4a90d9; color:#fff; border-color:#4a90d9; }
.sm-btn-primary:hover { background:#357abd; }
.sm-btn-primary:disabled { background:#93c5fd; cursor:not-allowed; }
.sm-btn-danger  { background:#fee2e2; color:#dc2626; border-color:#fca5a5; }
.sm-btn-danger:hover { background:#fecaca; }
.sm-btn-sm { padding:4px 10px; }

.sm-overlay { position:fixed; inset:0; background:rgba(0,0,0,.45); display:flex; align-items:center; justify-content:center; z-index:999; }
.sm-modal { background:#fff; border-radius:14px; padding:28px; min-width:340px; max-width:460px; width:90%; }
.sm-modal-sm { max-width:360px; }
.sm-modal-title { font-size:16px; font-weight:700; color:#1a2236; margin-bottom:20px; }
.sm-form { display:flex; flex-direction:column; gap:14px; margin-bottom:20px; }
.sm-field { display:flex; flex-direction:column; gap:5px; }
.sm-field label { font-size:13px; color:#374151; font-weight:600; }
.sm-field-row { flex-direction:row; align-items:center; gap:12px; }
.sm-modal-actions { display:flex; gap:10px; }
.sm-error-msg { margin-top:12px; color:#dc2626; font-size:13px; }
.sm-confirm-msg { font-size:14px; color:#4b5563; margin-bottom:20px; line-height:1.6; }
</style>
