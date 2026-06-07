import { apiHerasatUrl } from '../../constants/config'
import axios from 'axios'

function authHeaders(rootState) {
  const token = rootState?.user?.currentUser?.token
    || JSON.parse(localStorage.getItem('user') || '{}')?.token
  return token ? { Authorization: `Bearer ${token}` } : {}
}

export default {
  namespaced: true,
  state: {
    requests:  [],
    users:     [],
    systems:   [],
    roles:     [],
    provinces: [],
    loading:   false,
    error:     null,
  },
  getters: {
    requests:  s => s.requests,
    users:     s => s.users,
    systems:   s => s.systems,
    roles:     s => s.roles,
    provinces: s => s.provinces,
    loading:   s => s.loading,
    error:     s => s.error,
  },
  mutations: {
    setLoading(state, v)   { state.loading   = v },
    setError(state, v)     { state.error     = v },
    setRequests(state, v)  { state.requests  = v },
    setUsers(state, v)     { state.users     = v },
    setSystems(state, v)   { state.systems   = v },
    setRoles(state, v)     { state.roles     = v },
    setProvinces(state, v) { state.provinces = v },
    removeSystem(state, id) { state.systems = state.systems.filter(s => s.id !== id) },
    removeRole(state, id)   { state.roles = state.roles.filter(r => r.id !== id) },
    upsertSystem(state, item) {
      const i = state.systems.findIndex(s => s.id === item.id)
      if (i >= 0) state.systems.splice(i, 1, item)
      else state.systems.push(item)
    },
    upsertRole(state, item) {
      const i = state.roles.findIndex(r => r.id === item.id)
      if (i >= 0) state.roles.splice(i, 1, item)
      else state.roles.push(item)
    },
  },
  actions: {
    async fetchRequests({ commit, rootState }) {
      commit('setLoading', true); commit('setError', null)
      try {
        const r = await axios.get(`${apiHerasatUrl}/Admin/GetAllRequests`, { headers: authHeaders(rootState) })
        commit('setRequests', r.data?.data ?? r.data ?? [])
      } catch { commit('setError', 'خطا در دریافت درخواست‌ها') }
      finally { commit('setLoading', false) }
    },
    async fetchUsers({ commit, rootState }) {
      commit('setLoading', true); commit('setError', null)
      try {
        const r = await axios.get(`${apiHerasatUrl}/Admin/GetAllUsers`, { headers: authHeaders(rootState) })
        commit('setUsers', r.data?.data ?? r.data ?? [])
      } catch { commit('setError', 'خطا در دریافت کاربران') }
      finally { commit('setLoading', false) }
    },
    async fetchSystems({ commit, rootState }) {
      commit('setLoading', true); commit('setError', null)
      try {
        const r = await axios.get(`${apiHerasatUrl}/System/AdminGetAll`, { headers: authHeaders(rootState) })
        commit('setSystems', r.data?.data ?? [])
      } catch { commit('setError', 'خطا در دریافت سامانه‌ها') }
      finally { commit('setLoading', false) }
    },
    async fetchRoles({ commit, rootState }) {
      commit('setLoading', true); commit('setError', null)
      try {
        const r = await axios.get(`${apiHerasatUrl}/Admin/GetAllRoles`, { headers: authHeaders(rootState) })
        commit('setRoles', r.data?.data ?? r.data ?? [])
      } catch { commit('setError', 'خطا در دریافت نقش‌ها') }
      finally { commit('setLoading', false) }
    },
    async saveSystem({ commit, rootState }, payload) {
      const r = await axios.post(`${apiHerasatUrl}/System/AdminAdd`, payload, { headers: authHeaders(rootState) })
      if (!r.data?.status) throw new Error(r.data?.message || 'خطا')
      commit('upsertSystem', r.data.data)
    },
    async deleteSystem({ commit, rootState }, id) {
      const r = await axios.post(`${apiHerasatUrl}/System/AdminDelete`, { id }, { headers: authHeaders(rootState) })
      if (!r.data?.status) throw new Error(r.data?.message || 'خطا')
      commit('removeSystem', id)
    },
    async saveRole({ commit, rootState }, payload) {
      const method = payload.id ? 'put' : 'post'
      const url = payload.id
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
      await axios.post(`${apiHerasatUrl}/Admin/UpdateUserRoles`,
        { userId, roles }, { headers: authHeaders(rootState) })
    },
    async fetchProvinces({ commit, rootState }) {
      try {
        const r = await axios.get(`${apiHerasatUrl}/Admin/GetProvinces`, { headers: authHeaders(rootState) })
        commit('setProvinces', r.data?.data ?? [])
      } catch { commit('setProvinces', []) }
    },
    async fetchRegions({ rootState }, province_code) {
      const r = await axios.get(`${apiHerasatUrl}/Admin/GetRegions`, {
        params: { province_code },
        headers: authHeaders(rootState),
      })
      return r.data?.data ?? []
    },
    async setProjectManager({ rootState }, { national_code, system_code, zone_type }) {
      const r = await axios.post(`${apiHerasatUrl}/Admin/SetProjectManager`,
        { national_code, system_code, zone_type }, { headers: authHeaders(rootState) })
      if (!r.data?.status) throw new Error(r.data?.message || 'خطا')
    },
    async removeProjectManager({ rootState }, { system_code, zone_type }) {
      const r = await axios.post(`${apiHerasatUrl}/Admin/RemoveProjectManager`,
        { system_code, zone_type }, { headers: authHeaders(rootState) })
      if (!r.data?.status) throw new Error(r.data?.message || 'خطا')
    },
    async setSecurityOfficer({ rootState }, payload) {
      const r = await axios.post(`${apiHerasatUrl}/Admin/SetSecurityOfficer`,
        payload, { headers: authHeaders(rootState) })
      if (!r.data?.status) throw new Error(r.data?.message || 'خطا')
    },
    async removeSecurityOfficer({ rootState }, payload) {
      const r = await axios.post(`${apiHerasatUrl}/Admin/RemoveSecurityOfficer`,
        payload, { headers: authHeaders(rootState) })
      if (!r.data?.status) throw new Error(r.data?.message || 'خطا')
    },
  },
}
