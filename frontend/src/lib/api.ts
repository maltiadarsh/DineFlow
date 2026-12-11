
import axios from 'axios'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL,
  withCredentials: true,
  withXSRFToken: true,
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
  timeout: 15000,
})

export default api

export const initializeCsrf = async () => {
  const backendUrl = import.meta.env.VITE_API_BASE_URL.replace(/\/api\/?$/, '')

  return axios.get(`${backendUrl}/sanctum/csrf-cookie`, {
    withCredentials: true,
  })
}
