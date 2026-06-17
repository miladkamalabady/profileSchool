import store from '../store'
import { isAuthGuardActive } from '../constants/config'

export default (to, from, next) => {
  const baseTitle = 'سامانه مدارس'
  
  if (to.meta.title) {
    document.title = `${to.meta.title} | ${baseTitle}`
  } else {
    document.title = baseTitle
  }
  if (!to.matched.some(r => r.meta.loginRequired)) {
    return next()
  }

  if (!isAuthGuardActive) {
    return next()
  }

  const user = store.getters.currentUser
  const requestStatus = store.getters.requestStatus

  if (!user) {
    return next('/unauthorized')
  }

  // 🔐 Role check
  const requiredRoles = to.matched
    .filter(r => r.meta.roles)
    .flatMap(r => r.meta.roles)

  const userRoles = Array.isArray(user.roles) ? user.roles : []
  const isAdmin   = !!(user.isAdmin || user.isAnyAdmin || userRoles.includes('ADMIN'))

  if (requiredRoles.length && !requiredRoles.some(r => r === 'ADMIN' ? isAdmin : userRoles.includes(r))) {
    return next('/unauthorized')
  }

  // 🔁 RequestStatus check
  const allowedStatuses = to.matched
    .filter(r => r.meta.allowedStatuses)
    .flatMap(r => r.meta.allowedStatuses)

  if (
    allowedStatuses.length &&
    !allowedStatuses.includes(requestStatus)
  ) {
    return next('/unauthorized')
  }

  next()
}
