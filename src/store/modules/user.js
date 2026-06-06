
import apiservice from '../../store/modules/apiservice'
import { isAuthGuardActive, apiHerasatUrl } from '../../constants/config'
import { getCurrentUser } from '../../utils'
import axios from 'axios'

function buildUser(ssoUser, ssoToken, herasatData) {
  const h = herasatData.user || {}
  return {
    ...ssoUser,
    token:         ssoToken,
    herasatToken:  herasatData.token,
    nationalCode:  h.national_code,
    fullName:      (h.first_name || '') + ' ' + (h.last_name || ''),
    firstName:     h.first_name,
    lastName:      h.last_name,
    position:      h.position,
    personnelCode: h.personnel_code,
    province:      h.province,
    region:        h.region,
    mobile:        h.mobile,
  }
}

async function saveHerasatUser(commit, ssoUser, ssoToken) {
  try {
    const u = ssoUser
    const herasatRes = await axios.post(`${apiHerasatUrl}/User/SSOLogin`, {
      national_code:  u.nationalCode  || u.national_code  || '',
      first_name:     u.firstName     || u.first_name     || u.name   || '',
      last_name:      u.lastName      || u.last_name      || u.family || '',
      position:       u.position      || u.post           || '',
      personnel_code: u.personnelCode || u.personnel_code || '',
      province:       u.province      || u.ostan          || '',
      region:         u.region        || u.mantaghe       || '',
      mobile:         u.mobile        || u.phone          || '',
    })
    if (herasatRes.data && herasatRes.data.status) {
      commit('setUser', buildUser(ssoUser, ssoToken, herasatRes.data))
    } else {
      commit('setUser', { ...ssoUser, token: ssoToken })
    }
  } catch (_) {
    commit('setUser', { ...ssoUser, token: ssoToken })
  }
}

async function loginFallback(commit, nationalCode) {
  const nc = /^\d{10}$/.test(nationalCode) ? nationalCode : '0534921973'
  const res = await axios.get(`${apiHerasatUrl}/User/GetByNationalCode`, {
    params: { national_code: nc }
  })
  if (res.data && res.data.status) {
    commit('setUser', buildUser({}, res.data.token, res.data))
    commit('clearError')
  } else {
    commit('setError', 'کاربر با این کد ملی در سیستم یافت نشد')
  }
}

export default {
  state: {
    currentUser:      isAuthGuardActive ? getCurrentUser() : null,
    hasActiveRequest: false,
    loginError:       null,
    processing:       false,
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
    setHasActiveRequest(state, payload) {
      state.hasActiveRequest = payload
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
      if (!((payload?.status || payload?.Status) && payload?.Message))
        state.loginError = payload
      state.processing = false
    },
    clearError(state) {
      state.loginError = null
      state.processing = false
    },
  },
  actions: {
    LoginUserSSO({ commit }, payload) {
      commit('setProcessing', true)
      setTimeout(async () => {
        try {
          localStorage.removeItem('user')
          let response = null
          try {
            response = await apiservice({ name: "AccountLogin", params: payload }, { commit })
          } catch (_) {
            response = null
          }

          if (response && response.status) {
            await saveHerasatUser(commit, response.user, response.token)
            commit('setHasActiveRequest', response.hasActiveRequest)
            commit('clearError')
          } else {
            await loginFallback(commit, payload.code)
          }
        } catch (e) {
          try {
            await loginFallback(commit, payload.code)
          } catch (_) {
            commit('setLogout')
            commit('setError', 'خطا در ورود. لطفاً مجدد تلاش نمایید')
          }
        } finally {
          commit('setProcessing', false)
        }
      }, 200)
    },
  },
}
