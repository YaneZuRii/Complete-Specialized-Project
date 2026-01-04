import axios from 'axios'

const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || '/api'

export const apiClient = axios.create({
  baseURL: API_BASE_URL,
  withCredentials: true,
  timeout: 15000,
  headers: {
    'Content-Type': 'application/json',
  },
})

apiClient.interceptors.request.use((config) => {
  const token = localStorage.getItem('authToken')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})
export const authAPI = {
  login: (email: string, password: string) =>
    apiClient.post('/auth.php', { email, password }),
  logout: () =>
    apiClient.post('/logout.php'),
  getProfile: () =>
    apiClient.get('/auth.php'),
  register: (data: { fullname: string; email: string; password: string }) =>
    apiClient.post('/register.php', data),
};

export const productAPI = {
  getAll: (page = 1, limit = 12, forceReload = false) =>
    apiClient.get('/sanpham.php', { 
      params: { 
        page, 
        limit,
        ...(forceReload && { _t: Date.now() })
      } 
    }),
  getById: (id: number) =>
    apiClient.get(`/sanpham.php?id=${id}`),
  getByCategory: (categories: string[], page = 1, limit = 12, forceReload = false) =>
    apiClient.get('/sanpham.php', { 
      params: { 
        category: categories.join(','), 
        page, 
        limit,
        ...(forceReload && { _t: Date.now() })
      } 
    }),
  create: (data: any) =>
    apiClient.post('/addsanpham.php', data),
  update: (id: number, data: any) =>
    apiClient.post('/api_products.php', { action: 'update', id, ...data }),
  delete: (id: number) =>
    apiClient.post('/api_products.php', { action: 'delete', id }),
  deleteImage: (id: number, imagePath: string) =>
    apiClient.post('/api_products.php', { action: 'delete_image', id, image_path: imagePath }),
  search: (keyword: string, forceReload = false) =>
    apiClient.get('/sanpham.php', { 
      params: { 
        search: keyword,
        ...(forceReload && { _t: Date.now() })
      } 
    }),
};

export const orderAPI = {
  getAll: (page = 1) =>
    apiClient.get('/api_orders_admin.php', { params: { page } }),
  getById: (id: number) =>
    apiClient.get('/api_order_detail.php', { params: { id } }),
  create: (data: any) =>
    apiClient.post('/donhang.php', data),
  updateStatus: (id: number, status: string) =>
    apiClient.post(`/donhangad.php?id=${id}`, { status }),
  getHistory: (userId: number) =>
    apiClient.get(`/lichsu_giaodich.php?user_id=${userId}`),
  getCompletedCount: () =>
    apiClient.get('/api_user_orders_count.php', { params: { status: 'completed' } }),
  getPendingCount: () =>
    apiClient.get('/api_orders_count.php'),
  getProductsByDate: (filterDate: string) =>
    apiClient.get('/api_products_by_date.php', { params: { filter_date: filterDate } }),
};

export const rentalAPI = {
  getAll: (page = 1) =>
    apiClient.get('/thue.php', { params: { page } }),
  getById: (id: number) =>
    apiClient.get(`/thue.php?id=${id}`),
  create: (data: any) =>
    apiClient.post('/thue.php', data),
  submit: (data: any) =>
    apiClient.post('/thue_submit.php', data),
  checkSlot: (productId: number, pickupDate: string, returnDate: string) =>
    apiClient.get('/api_rental.php', { params: { product_id: productId, pickup_date: pickupDate, return_date: returnDate } }),
  createRental: (data: any) =>
    apiClient.post('/api_rental.php', data),
};

export const messageAPI = {
  getConversations: () =>
    apiClient.get('/message_api.php', { params: { action: 'list' } }),
  getMessages: (otherUserId: number) =>
    apiClient.get('/message_api.php', { params: { action: 'get', other_user_id: otherUserId } }),
  sendMessage: (data: any) =>
    apiClient.post('/message_api.php?action=send', data),
};

export const reviewAPI = {
  getByProduct: (productId: number) =>
    apiClient.get('/api_product_stats.php', { params: { id: productId } }),
  create: (data: any) =>
    apiClient.post('/rate.php', data),
  analyze: (productId: number) =>
    apiClient.get(`/ai_review_analysis.php?product_id=${productId}`),
  getAll: () =>
    apiClient.get('/api_reviews_admin.php'),
  reply: (reviewId: number, responseText: string) =>
    apiClient.post('/api_review_reply.php', { review_id: reviewId, response_text: responseText }),
};

export const completedOrdersAPI = {
  getMine: () => apiClient.get('/api_user_completed_orders.php'),
};

export const aiAPI = {
  chatbot: (message: string) =>
    apiClient.post('/ai_chatbot.php', { message }),
  getSuggestions: (productId: number, limit?: number) =>
    apiClient.get('/ai_product_suggestions.php', { params: { product_id: productId, limit: limit || 4 } }),
  analyzeReviews: (productId: number) =>
    apiClient.get('/ai_review_analysis.php', { params: { product_id: productId } }),
  getFeedbackSummary: () =>
    apiClient.get('/ai_feedback_summary.php'),
};

export const adminAPI = {
  getDashboard: () =>
    apiClient.get('/indexad.php'),
  getProducts: (page = 1) =>
    apiClient.get('/sanphamad.php', { params: { page } }),
  addProduct: (data: any) =>
    apiClient.post('/addsanphamad.php', data),
  getOrders: (page = 1) =>
    apiClient.get('/donhangad.php', { params: { page } }),
  getRentals: (page = 1) =>
    apiClient.get('/donthue.php', { params: { page } }),
};

export const userAPI = {
  getProfile: () =>
    apiClient.get('/TaiKhoan.php'),
  updateProfile: (data: any) =>
    apiClient.post('/TaiKhoan.php', data),
  getBalance: () =>
    apiClient.get('/api_transactions.php'),
  getCompletedOrdersCount: () =>
    apiClient.get('/api_user_orders_count.php', { params: { status: 'completed' } }),
  uploadAvatar: (file: File) => {
    const formData = new FormData();
    formData.append('avatar', file);
    return apiClient.post('/upload_avatar.php', formData, {
      headers: {
        'Content-Type': 'multipart/form-data',
      },
    });
  },
};

export const workTimeAPI = {
  startWork: () =>
    apiClient.post('/api_work_session.php', { action: 'start' }),
  endWork: (sessionId: number) =>
    apiClient.post('/api_work_session.php', { action: 'end', session_id: sessionId }),
  getActiveSession: () =>
    apiClient.get('/api_work_session.php', { params: { action: 'active' } }),
  getTodayWorkTime: (date: string) =>
    apiClient.get('/api_work_time.php', { params: { date } }),
  getHistory: () =>
    apiClient.get('/api_work_session.php', { params: { action: 'history' } }),
};

export const staffAPI = {
  getCompletedOrdersCount: () =>
    apiClient.get('/api_completed_orders_count.php'),
};

export const activityAPI = {
  getAll: () =>
    apiClient.get('/api_activities.php'),
  create: (data: { action_type: string; action_description: string; related_id?: number; related_type?: string }) =>
    apiClient.post('/api_activities.php', data),
  update: (id: number, data: { action_type: string; action_description: string; related_id?: number; related_type?: string }) =>
    apiClient.put('/api_activities.php', { id, ...data }),
  delete: (id: number) =>
    apiClient.delete('/api_activities.php', { data: { id } }),
};

export const userRentalAPI = {
  getPendingCount: () =>
    apiClient.get('/api_user_rentals_count.php', { params: { status: 'pending' } }),
  getConfirmedCount: () =>
    apiClient.get('/api_user_rentals_count.php', { params: { status: 'confirmed' } }),
  getMyOrders: () =>
    apiClient.get('/api_user_orders.php'),
};

export const notificationAPI = {
  getAll: () =>
    apiClient.get('/api_notifications.php'),
  getUnreadCount: () =>
    apiClient.get('/api_notifications.php', { params: { count: 1 } }),
  markAsRead: (id: number) =>
    apiClient.post('/api_notifications.php', { id }),
};

export default apiClient;
