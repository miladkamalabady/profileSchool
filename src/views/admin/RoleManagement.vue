<template>
  <div>
    <!-- ── نوار ابزار ── -->
    <div class="rm-toolbar">
      <input v-model="search" class="rm-input" placeholder="جستجو (نام سامانه، نقش)..." />
      <button v-if="isSuperAdmin" class="rm-btn rm-btn-primary" @click="openAdd">+ افزودن نقش</button>
      <button class="rm-btn" @click="load">🔄 به‌روزرسانی</button>
    </div>

    <!-- ── جدول ── -->
    <div class="rm-card">
      <div v-if="loading" class="rm-state"><div class="rm-spinner"></div> در حال بارگذاری...</div>
      <div v-else-if="error" class="rm-state rm-error">⚠ {{ error }}</div>
      <div v-else-if="filtered.length === 0" class="rm-state">نقشی یافت نشد.</div>
      <div v-else class="rm-table-wrap">
        <table class="rm-table">
          <thead>
            <tr>
              <th>#</th>
              <th>سامانه</th>
              <th>نقش</th>
              <th>کد نقش</th>
              <th>توضیحات</th>
              <th>وضعیت</th>
              <th>عملیات</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(role, i) in filtered" :key="role.id || i">
              <td>{{ i + 1 }}</td>
              <td>{{ role.systemName || role.system_name || '—' }}</td>
              <td><span class="rm-role-chip">{{ role.name || role.roleName || role.role_name || '—' }}</span></td>
              <td><code class="rm-code">{{ role.code || role.roleCode || '—' }}</code></td>
              <td>{{ role.description || '—' }}</td>
              <td>
                <span :class="['rm-badge', role.is_active ? 'rm-badge-active' : 'rm-badge-inactive']">
                  {{ role.is_active ? 'فعال' : 'غیرفعال' }}
                </span>
              </td>
              <td class="rm-actions">
                <template v-if="isSuperAdmin">
                  <button
                    :class="['rm-btn rm-btn-sm', role.is_active ? 'rm-btn-deactivate' : 'rm-btn-activate']"
                    @click="toggleRole(role)"
                    :disabled="togglingId === role.id"
                    :title="role.is_active ? 'غیرفعال کردن' : 'فعال کردن'"
                  >{{ role.is_active ? '⏸' : '▶' }}</button>
                  <button class="rm-btn rm-btn-sm" @click="openEdit(role)">✏</button>
                  <button class="rm-btn rm-btn-sm rm-btn-danger" @click="confirmDelete(role)">🗑</button>
                </template>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ── مودال افزودن/ویرایش ── -->
    <div v-if="showModal && isSuperAdmin" class="rm-overlay" @click.self="closeModal">
      <div class="rm-modal">
        <div class="rm-modal-title">{{ form.id ? 'ویرایش نقش' : 'افزودن نقش جدید' }}</div>
        <div class="rm-form">
          <div class="rm-field">
            <label>سامانه *</label>
            <select v-model="form.systemId" class="rm-input">
              <option value="">انتخاب سامانه...</option>
              <option v-for="s in systems" :key="s.id" :value="s.id">{{ s.name || s.title }}</option>
            </select>
          </div>
          <div class="rm-field">
            <label>نام نقش *</label>
            <input v-model="form.name" class="rm-input" placeholder="مثلاً: مدیر سامانه" />
          </div>
          <div class="rm-field">
            <label>کد نقش</label>
            <input v-model="form.code" class="rm-input" placeholder="مثلاً: SYSTEM_ADMIN" />
          </div>
          <div class="rm-field">
            <label>توضیحات</label>
            <textarea v-model="form.description" class="rm-input rm-textarea" placeholder="توضیحات مختصر..."></textarea>
          </div>
        </div>
        <div class="rm-modal-actions">
          <button class="rm-btn rm-btn-primary" @click="save" :disabled="saving">
            {{ saving ? 'در حال ذخیره...' : '💾 ذخیره' }}
          </button>
          <button class="rm-btn" @click="closeModal">انصراف</button>
        </div>
        <div v-if="formError" class="rm-error-msg">{{ formError }}</div>
      </div>
    </div>

    <!-- ── مودال حذف ── -->
    <div v-if="deleteTarget && isSuperAdmin" class="rm-overlay" @click.self="deleteTarget = null">
      <div class="rm-modal rm-modal-sm">
        <div class="rm-modal-title">حذف نقش</div>
        <p class="rm-confirm-msg">آیا از حذف نقش <strong>{{ deleteTarget.name }}</strong> اطمینان دارید؟</p>
        <div class="rm-modal-actions">
          <button class="rm-btn rm-btn-danger" @click="doDelete" :disabled="saving">
            {{ saving ? 'در حال حذف...' : 'بله، حذف شود' }}
          </button>
          <button class="rm-btn" @click="deleteTarget = null">انصراف</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { mapGetters } from 'vuex'
export default {
  name: 'RoleManagement',
  data() {
    return {
      search: '',
      showModal: false,
      deleteTarget: null,
      saving: false,
      formError: null,
      togglingId: null,
      form: { id: null, systemId: '', name: '', code: '', description: '' },
    }
  },
  computed: {
    ...mapGetters({
      list: 'admin/roles',
      systems: 'admin/systems',
      loading: 'admin/loading',
      error: 'admin/error',
      currentUser: 'currentUser',
    }),
    isSuperAdmin() { return !!(this.currentUser?.isAdmin) },
    filtered() {
      if (!this.search) return this.list
      const q = this.search.toLowerCase()
      return this.list.filter(r =>
        (r.systemName || r.system_name || '').toLowerCase().includes(q) ||
        (r.name || r.roleName || '').toLowerCase().includes(q)
      )
    },
  },
  methods: {
    load() {
      this.$store.dispatch('admin/fetchRoles')
      this.$store.dispatch('admin/fetchSystems')
    },
    openAdd() {
      this.form = { id: null, systemId: '', name: '', code: '', description: '' }
      this.formError = null; this.showModal = true
    },
    openEdit(r) {
      this.form = {
        id: r.id,
        systemId: r.systemId || r.system_id || '',
        name: r.name || r.roleName || '',
        code: r.code || r.roleCode || '',
        description: r.description || '',
      }
      this.formError = null; this.showModal = true
    },
    closeModal() { this.showModal = false },
    confirmDelete(r) { this.deleteTarget = r },
    async save() {
      if (!this.form.name.trim()) { this.formError = 'نام نقش الزامی است'; return }
      if (!this.form.systemId)   { this.formError = 'سامانه الزامی است'; return }
      this.saving = true; this.formError = null
      try {
        await this.$store.dispatch('admin/saveRole', this.form)
        this.showModal = false
      } catch { this.formError = 'خطا در ذخیره اطلاعات' }
      finally { this.saving = false }
    },
    async doDelete() {
      this.saving = true
      try {
        await this.$store.dispatch('admin/deleteRole', this.deleteTarget.id)
        this.deleteTarget = null
      } catch { alert('خطا در حذف') }
      finally { this.saving = false }
    },
    async toggleRole(role) {
      this.togglingId = role.id
      try {
        await this.$store.dispatch('admin/toggleRole', { id: role.id, is_active: role.is_active ? 0 : 1 })
      } catch (e) { alert(e?.message || 'خطا در تغییر وضعیت') }
      finally { this.togglingId = null }
    },
  },
  created() { this.load() },
}
</script>

<style scoped>
.rm-toolbar { display:flex; gap:10px; margin-bottom:16px; flex-wrap:wrap; }
.rm-input { flex:1; min-width:180px; padding:8px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px; font-family:inherit; }
.rm-textarea { resize:vertical; min-height:72px; width:100%; }

.rm-card { background:#fff; border-radius:12px; box-shadow:0 1px 4px rgba(0,0,0,.06); overflow:hidden; }
.rm-state { padding:40px; text-align:center; color:#6b7280; display:flex; align-items:center; justify-content:center; gap:10px; }
.rm-error { color:#dc2626; }
.rm-spinner { width:20px; height:20px; border:3px solid #e5e7eb; border-top-color:#4a90d9; border-radius:50%; animation:spin .8s linear infinite; }
@keyframes spin { to { transform:rotate(360deg) } }

.rm-table-wrap { overflow-x:auto; }
.rm-table { width:100%; border-collapse:collapse; font-size:14px; }
.rm-table th { background:#f8fafc; padding:12px 16px; text-align:right; font-weight:600; color:#374151; border-bottom:1px solid #e5e7eb; }
.rm-table td { padding:11px 16px; border-bottom:1px solid #f3f4f6; color:#4b5563; }
.rm-table tr:last-child td { border-bottom:none; }
.rm-table tr:hover td { background:#f9fafb; }
.rm-actions { display:flex; gap:6px; }

.rm-role-chip { background:#ede9fe; color:#5b21b6; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:600; }
.rm-code { background:#f3f4f6; color:#374151; padding:2px 7px; border-radius:5px; font-size:12px; }
.rm-badge { padding:3px 10px; border-radius:20px; font-size:12px; font-weight:600; }
.rm-badge-active   { background:#d1fae5; color:#065f46; }
.rm-badge-inactive { background:#fee2e2; color:#991b1b; }
.rm-btn-deactivate { background:#fff7ed; color:#c2410c; border-color:#fdba74; }
.rm-btn-deactivate:hover { background:#ffedd5; }
.rm-btn-activate   { background:#f0fdf4; color:#15803d; border-color:#86efac; }
.rm-btn-activate:hover   { background:#dcfce7; }
.rm-btn-deactivate:disabled, .rm-btn-activate:disabled { opacity:.5; cursor:not-allowed; }

.rm-btn { padding:7px 14px; border:1px solid #d1d5db; border-radius:8px; background:#fff; font-size:13px; cursor:pointer; transition:background .2s; white-space:nowrap; }
.rm-btn:hover { background:#f3f4f6; }
.rm-btn-primary { background:#4a90d9; color:#fff; border-color:#4a90d9; }
.rm-btn-primary:hover { background:#357abd; }
.rm-btn-primary:disabled { background:#93c5fd; cursor:not-allowed; }
.rm-btn-danger  { background:#fee2e2; color:#dc2626; border-color:#fca5a5; }
.rm-btn-danger:hover { background:#fecaca; }
.rm-btn-sm { padding:4px 10px; }

.rm-overlay { position:fixed; inset:0; background:rgba(0,0,0,.45); display:flex; align-items:center; justify-content:center; z-index:999; }
.rm-modal { background:#fff; border-radius:14px; padding:28px; min-width:340px; max-width:460px; width:90%; }
.rm-modal-sm { max-width:360px; }
.rm-modal-title { font-size:16px; font-weight:700; color:#1a2236; margin-bottom:20px; }
.rm-form { display:flex; flex-direction:column; gap:14px; margin-bottom:20px; }
.rm-field { display:flex; flex-direction:column; gap:5px; }
.rm-field label { font-size:13px; color:#374151; font-weight:600; }
.rm-modal-actions { display:flex; gap:10px; }
.rm-error-msg { margin-top:12px; color:#dc2626; font-size:13px; }
.rm-confirm-msg { font-size:14px; color:#4b5563; margin-bottom:20px; line-height:1.6; }
</style>
