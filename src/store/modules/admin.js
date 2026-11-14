import { apiHerasatUrl } from '../../constants/config'
import axios from 'axios'

function authHeaders(rootState) {
  const token = rootState?.user?.currentUser?.token
    || JSON.parse(localStorage.getItem('user') || '{}')?.token
  return token ? { Authorization: `Bearer ${token}` } : {}
}

let userRequestSequence = 0

export default {
  namespaced: true,
  state: {
    requests:         [],
    users:            [],
    systems:          [],
    roles:            [],
    provinces:        [],
    myAdminInfo:      null,   // اطلاعات ادمینی کاربر جاری
    adminAssignments: [],     // لیست همه تخصیص‌های ادمین
    loading:          false,
    error:            null,
  },
  getters: {
    requests:         s => s.requests,
    users:            s => s.users,
    systems:          s => s.systems,
    roles:            s => s.roles,
    provinces:        s => s.provinces,
    myAdminInfo:      s => s.myAdminInfo,
    adminAssignments: s => s.adminAssignments,
    loading:          s => s.loading,
    error:            s => s.error,
  },
  mutations: {
    setLoading(state, v)          { state.loading          = v },
    setError(state, v)            { state.error            = v },
    setRequests(state, v)         { state.requests         = v },
    setUsers(state, v)            { state.users            = v },
    setSystems(state, v)          { state.systems          = v },
    setRoles(state, v)            { state.roles            = v },
    setProvinces(state, v)        { state.provinces        = v },
    setMyAdminInfo(state, v)      { state.myAdminInfo      = v },
    setAdminAssignments(state, v) { state.adminAssignments = v },
    removeSystem(state, id)  { state.systems = state.systems.filter(s => s.id !== id) },
    removeRole(state, id)    { state.roles   = state.roles.filter(r => r.id !== id)   },
    setSystemActive(state, { id, is_active }) {
      const s = state.systems.find(s => s.id === id)
      if (s) s.is_active = is_active
    },
    setRoleActive(state, { id, is_active }) {
      const r = state.roles.find(r => r.id === id)
      if (r) r.is_active = is_active
    },
    upsertSystem(state, item) {
      const i = state.systems.findIndex(s => s.id === item.id)
      if (i >= 0) state.systems.splice(i, 1, item); else state.systems.push(item)
    },
    upsertRole(state, item) {
      const i = state.roles.findIndex(r => r.id === item.id)
      if (i >= 0) state.roles.splice(i, 1, item); else state.roles.push(item)
    },
  },
  actions: {
    async fetchRequests({ commit, rootState }) {
      commit('setLoading', true); commit('setError', null)
      try {
        const r = await axios.get(`${apiHerasatUrl}/Admin/GetAllRequests`, { headers: authHeaders(rootState) })
        commit('setRequests', r.data?.data ?? [])
      } catch { commit('setError', 'خطا در دریافت درخواست‌ها') }
      finally  { commit('setLoading', false) }
    },
    async fetchUsers({ commit, rootState }, filters = {}) {
      // Ignore outdated responses when the user changes search or area quickly.
      const requestId = ++userRequestSequence
      commit('setLoading', true); commit('setError', null)
      try {
        const r = await axios.get(`${apiHerasatUrl}/Admin/GetAllUsers`, {
          headers: authHeaders(rootState),
          params: {
            limit: 1000,
            search: filters.search || '',
            role: filters.role || '',
            province_code: filters.province_code || '',
            region_code: filters.region_code || '',
          },
        })
        if (requestId === userRequestSequence) commit('setUsers', r.data?.data ?? [])
      } catch {
        if (requestId === userRequestSequence) commit('setError', 'خطا در دریافت کاربران')
      } finally {
        if (requestId === userRequestSequence) commit('setLoading', false)
      }
    },
    async fetchSystems({ commit, rootState }) {
      commit('setLoading', true); commit('setError', null)
      try {
        const r = await axios.get(`${apiHerasatUrl}/System/AdminGetAll`, { headers: authHeaders(rootState) })
        commit('setSystems', r.data?.data ?? [])
      } catch { commit('setError', 'خطا در دریافت سامانه‌ها') }
      finally  { commit('setLoading', false) }
    },
    async fetchRoles({ commit, rootState }) {
      commit('setLoading', true); commit('setError', null)
      try {
        const r = await axios.get(`${apiHerasatUrl}/Admin/GetAllRoles`, { headers: authHeaders(rootState) })
        commit('setRoles', r.data?.data ?? [])
      } catch { commit('setError', 'خطا در دریافت نقش‌ها') }
      finally  { commit('setLoading', false) }
    },
    async fetchMyAdminInfo({ commit, rootState }) {
      try {
        const r = await axios.get(`${apiHerasatUrl}/Admin/GetMyAdminInfo`, { headers: authHeaders(rootState) })
        commit('setMyAdminInfo', r.data?.data ?? null)
      } catch { commit('setMyAdminInfo', null) }
    },
    async fetchAdminAssignments({ commit, rootState }) {
      try {
        const r = await axios.get(`${apiHerasatUrl}/Admin/GetAdminAssignments`, { headers: authHeaders(rootState) })
        commit('setAdminAssignments', r.data?.data ?? [])
      } catch { commit('setAdminAssignments', []) }
    },
    async findUserByNationalCode({ rootState }, nationalCode) {
      try {
        const r = await axios.get(`${apiHerasatUrl}/Admin/FindUserByNationalCode`, {
          params: { national_code: nationalCode },
          headers: authHeaders(rootState),
        })
        if (!r.data?.status || !r.data?.user) throw new Error('کاربر یافت نشد')
        return r.data.user
      } catch (e) {
        throw new Error(e?.response?.data?.message || e.message || 'خطا در جستجوی کاربر')
      }
    },
    async setAdminAssignment({ rootState }, payload) {
      try {
        const r = await axios.post(`${apiHerasatUrl}/Admin/SetAdminAssignment`, payload, { headers: authHeaders(rootState) })
        if (!r.data?.status) throw new Error(r.data?.message || 'خطا')
      } catch (e) { throw new Error(e?.response?.data?.message || e.message || 'خطا') }
    },
    async removeAdminAssignment({ rootState }, payload) {
      try {
        const r = await axios.post(`${apiHerasatUrl}/Admin/RemoveAdminAssignment`, payload, { headers: authHeaders(rootState) })
        if (!r.data?.status) throw new Error(r.data?.message || 'خطا')
      } catch (e) { throw new Error(e?.response?.data?.message || e.message || 'خطا') }
    },
    async saveSystem({ commit, rootState }, payload) {
      const r = await axios.post(`${apiHerasatUrl}/System/AdminAdd`, payload, { headers: authHeaders(rootState) })
      if (!r.data?.status) throw new Error(r.data?.message || 'خطا')
      commit('upsertSystem', r.data.data)
    },
    async updateSystem({ commit, rootState }, payload) {
      const r = await axios.post(`${apiHerasatUrl}/System/AdminUpdate`, payload, { headers: authHeaders(rootState) })
      if (!r.data?.status) throw new Error(r.data?.message || 'خطا')
      commit('upsertSystem', r.data.data)
    },
    async deleteSystem({ commit, rootState }, id) {
      const r = await axios.post(`${apiHerasatUrl}/System/AdminDelete`, { id }, { headers: authHeaders(rootState) })
      if (!r.data?.status) throw new Error(r.data?.message || 'خطا')
      commit('removeSystem', id)
    },
    async toggleSystem({ commit, rootState }, { id, is_active }) {
      const r = await axios.post(`${apiHerasatUrl}/System/AdminToggle`, { id, is_active }, { headers: authHeaders(rootState) })
      if (!r.data?.status) throw new Error(r.data?.message || 'خطا')
      commit('setSystemActive', { id, is_active: r.data.is_active })
    },
    async toggleRole({ commit, rootState }, { id, is_active }) {
      const r = await axios.post(`${apiHerasatUrl}/Admin/ToggleRole`, { id, is_active }, { headers: authHeaders(rootState) })
      if (!r.data?.status) throw new Error(r.data?.message || 'خطا')
      commit('setRoleActive', { id, is_active: r.data.is_active })
    },
    async saveRole({ commit, rootState }, payload) {
      const method = payload.id ? 'put' : 'post'
      const url    = payload.id
        ? `${apiHerasatUrl}/Admin/UpdateRole/${payload.id}`
        : `${apiHerasatUrl}/Admin/CreateRole`
      const r = await axios[method](url, payload, { headers: authHeaders(rootState) })
      commit('upsertRole', r.data?.data ?? r.data)
    },
    async deleteRole({ commit, rootState }, id) {
      await axios.delete(`${apiHerasatUrl}/Admin/DeleteRole/${id}`, { headers: authHeaders(rootState) })
      commit('removeRole', id)
    },
    async updateUserRoles({ rootState }, { userId, roles }) {
      await axios.post(`${apiHerasatUrl}/Admin/UpdateUserRoles`, { userId, roles }, { headers: authHeaders(rootState) })
    },
    async fetchProvinces({ commit, rootState }) {
      try {
        const r = await axios.get(`${apiHerasatUrl}/Admin/GetProvinces`, { headers: authHeaders(rootState) })
        commit('setProvinces', r.data?.data ?? [])
      } catch { commit('setProvinces', []) }
    },
    async fetchRegions({ rootState }, province_code) {
      const r = await axios.get(`${apiHerasatUrl}/Admin/GetRegions`, {
        params:  { province_code },
        headers: authHeaders(rootState),
      })
      return r.data?.data ?? []
    },
    // body: {national_code, system_code, zone_type, province_code, region_code}
    async setProjectManager({ rootState }, payload) {
      try {
        const r = await axios.post(`${apiHerasatUrl}/Admin/SetProjectManager`, payload, { headers: authHeaders(rootState) })
        if (!r.data?.status) throw new Error(r.data?.message || 'خطا')
      } catch (e) { throw new Error(e?.response?.data?.message || e.message || 'خطا') }
    },
    // body: {system_code, zone_type, province_code, region_code}
    async removeProjectManager({ rootState }, payload) {
      try {
        const r = await axios.post(`${apiHerasatUrl}/Admin/RemoveProjectManager`, payload, { headers: authHeaders(rootState) })
        if (!r.data?.status) throw new Error(r.data?.message || 'خطا')
      } catch (e) { throw new Error(e?.response?.data?.message || e.message || 'خطا') }
    },
    async setSecurityOfficer({ rootState }, payload) {
      try {
        const r = await axios.post(`${apiHerasatUrl}/Admin/SetSecurityOfficer`, payload, { headers: authHeaders(rootState) })
        if (!r.data?.status) throw new Error(r.data?.message || 'خطا')
      } catch (e) { throw new Error(e?.response?.data?.message || e.message || 'خطا') }
    },
    async removeSecurityOfficer({ rootState }, payload) {
      try {
        const r = await axios.post(`${apiHerasatUrl}/Admin/RemoveSecurityOfficer`, payload, { headers: authHeaders(rootState) })
        if (!r.data?.status) throw new Error(r.data?.message || 'خطا')
      } catch (e) { throw new Error(e?.response?.data?.message || e.message || 'خطا') }
    },
    async setUserZone({ rootState }, payload) {
      try {
        const r = await axios.post(`${apiHerasatUrl}/Admin/SetUserZone`, payload, { headers: authHeaders(rootState) })
        if (!r.data?.status) throw new Error(r.data?.message || 'خطا')
        return r.data
      } catch (e) { throw new Error(e?.response?.data?.message || e.message || 'خطا') }
    },
  },
}
