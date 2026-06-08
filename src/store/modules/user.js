import { isAuthGuardActive, apiHerasatUrl } from '../../constants/config'
import { getCurrentUser } from '../../utils'
import axios from 'axios'

function buildUser(herasatData) {
  const h          = herasatData.user || {}
  const isSuperAdmin = !!(h.is_admin || herasatData.is_admin)
  // ادمین استانی/منطقه‌ای هم باید به پنل ادمین دسترسی داشته باشند
  const isAnyAdmin   = !!(h.is_any_admin || herasatData.is_any_admin) || isSuperAdmin
  return {
    token:         herasatData.token,
    nationalCode:  h.national_code,
    fullName:      (h.first_name || '') + ' ' + (h.last_name || ''),
    firstName:     h.first_name,
    lastName:      h.last_name,
    position:      h.position,
    personnelCode: h.personnel_code,
    provinceCode:  h.province_code,
    regionCode:    h.region_code,
    mobile:        h.mobile,
    isAdmin:       isSuperAdmin,
    isAnyAdmin:    isAnyAdmin,
    roles:         isAnyAdmin ? ['ADMIN'] : (h.roles || herasatData.roles || []),
  }
}

export default {
  state: {
    currentUser: isAuthGuardActive ? getCurrentUser() : null,
    loginError:  null,
    processing:  false,
  },
  getters: {
    currentUser: state => state.currentUser,
    processing:  state => state.processing,
    loginError:  state => state.loginError,
  },
  mutations: {
    setUser(state, payload) {
      localStorage.setItem('user', JSON.stringify(payload))
      state.currentUser = payload
      state.processing  = false
      state.loginError  = null
    },
    setLogout(state) {
      state.currentUser = null
      state.processing  = false
      state.loginError  = null
    },
    setProcessing(state, payload) {
      state.processing = payload
      state.loginError = null
    },
    setError(state, payload) {
      state.loginError = payload
      state.processing = false
    },
    clearError(state) {
      state.loginError = null
      state.processing = false
    },
  },
  actions: {
    async LoginUserSSO({ commit }, payload) {
      commit('setProcessing', true)
      const nc = payload.code
      if (!/^\d{10}$/.test(nc)) {
        commit('setError', 'کد ملی وارد شده معتبر نیست')
        commit('setProcessing', false)
        return
      }
      try {
        localStorage.removeItem('user')
        const res = await axios.get(`${apiHerasatUrl}/User/GetByNationalCode`, {
          params: { national_code: nc }
        })
        if (res.data?.status) {
          commit('setUser', buildUser(res.data))
          commit('clearError')
        } else {
          commit('setError', 'کاربری با این کد ملی در سیستم یافت نشد')
        }
      } catch (e) {
        const msg = e?.response?.data?.message || 'کاربری با این کد ملی در سیستم یافت نشد'
        commit('setError', msg)
      } finally {
        commit('setProcessing', false)
      }
    },
  },
}
