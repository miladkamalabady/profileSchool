import { isAuthGuardActive, apiHerasatUrl } from '../../constants/config'
import { getCurrentUser } from '../../utils'
import axios from 'axios'

function buildUser(herasatData) {
  const h     = herasatData.user || {}
  const roles = Array.isArray(h.roles) ? h.roles : (h.roles ? [h.roles] : [])
  const isAdmin = roles.includes('ADMIN') || !!(h.is_admin || herasatData.is_admin)
  const isAnyAdmin = isAdmin || !!(h.is_any_admin || herasatData.is_any_admin)
  return {
    token:         herasatData.token,
    nationalCode:  h.national_id || h.national_code,
    fullName:      h.full_name || ((h.first_name || '') + ' ' + (h.last_name || '')).trim(),
    firstName:     h.first_name || (h.full_name || '').split(' ')[0] || '',
    lastName:      h.last_name  || (h.full_name || '').split(' ').slice(1).join(' ') || '',
    position:      h.orgPositionDesc || h.position || '',
    personnelCode: h.personnel_code,
    provinceCode:  h.province_code || '',
    regionCode:    h.region_code || h.regionId || '',
    provinceName:  h.province_name || '',
    regionName:    h.region_name || h.regionName || '',
    mobile:        h.mobile || '',
    unitDes:       h.unit_des || '',
    isAdmin:       isAdmin,
    isAnyAdmin:    isAnyAdmin,
    roles:         isAnyAdmin ? ['ADMIN'] : roles,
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
      // if (!/^\d{10}$/.test(nc)) {
      //   commit('setError', 'کد ملی وارد شده معتبر نیست')
      //   commit('setProcessing', false)
      //   return
      // }
      try {
        localStorage.removeItem('user')
        const res = await axios.get(`${apiHerasatUrl}/User/SSOLogin`, {
          params: { code: nc }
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
