import api from './api'

const auth = {
  getToken() {
    return localStorage.getItem('token')
  },

  isAuthenticated() {
    return !!this.getToken()
  },

  async getMe() {
    const response = await api.get('/me')
    return response.data.data
  },

  setUser(user) {
    localStorage.setItem('user', JSON.stringify(user))
  },

  getUser() {
    const user = localStorage.getItem('user')

    if (!user) return null

    try {
      return JSON.parse(user)
    } catch {
      localStorage.removeItem('user')
      return null
    }
  },

  logout() {
    localStorage.removeItem('token')
    localStorage.removeItem('user')
  },
}

export default auth