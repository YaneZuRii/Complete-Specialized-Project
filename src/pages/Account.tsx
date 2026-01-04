import React, { useEffect, useState } from 'react'
import { userAPI, apiClient } from '@/services/api'
import { useAuthStore } from '@/services/store'
import './Account.css'

const HCM_DISTRICTS = [
  'Quận 1', 'Quận 2', 'Quận 3', 'Quận 4', 'Quận 5', 'Quận 6', 'Quận 7', 'Quận 8',
  'Quận 9', 'Quận 10', 'Quận 11', 'Quận 12', 'Quận Bình Thạnh', 'Quận Tân Bình',
  'Quận Tân Phú', 'Quận Phú Nhuận', 'Quận Gò Vấp', 'Quận Bình Tân',
  'Huyện Bình Chánh', 'Huyện Cần Giờ', 'Huyện Củ Chi', 'Huyện Hóc Môn',
  'Huyện Nhà Bè', 'Thành phố Thủ Đức'
]

export const Account: React.FC = () => {
  const { user: authUser, setUser } = useAuthStore()
  const [user, setUserData] = useState<any>(null)
  const [completedOrdersCount, setCompletedOrdersCount] = useState(0)
  const [isLoading, setIsLoading] = useState(true)
  const [isEditing, setIsEditing] = useState(false)
  const [isSaving, setIsSaving] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [success, setSuccess] = useState<string | null>(null)

  const [formData, setFormData] = useState({
    fullname: '',
    phone: '',
    email: '',
    district: '',
    address_detail: '',
    avatar: ''
  })

  useEffect(() => {
    if (authUser) {
      setFormData({
        fullname: authUser.fullname || '',
        phone: authUser.phone || '',
        email: authUser.email || '',
        district: authUser.district || '',
        address_detail: authUser.ward || authUser.address_detail || '',
        avatar: authUser.avatar || ''
      })
    }
    fetchUserData()
    fetchOrdersCount()
  }, [authUser])

  const fetchUserData = async () => {
    try {
      setIsLoading(true)
      const response = await userAPI.getProfile()
      console.log('User profile response:', response.data)
      if (response.data.success && response.data.user) {
        const userData = response.data.user
        setUserData(userData)
        const newFormData = {
          fullname: userData.fullname || authUser?.fullname || '',
          phone: userData.phone || authUser?.phone || '',
          email: userData.email || authUser?.email || '',
          district: userData.district || authUser?.district || '',
          address_detail: userData.ward || userData.address_detail || authUser?.ward || authUser?.address_detail || '',
          avatar: userData.avatar || authUser?.avatar || ''
        }
        setFormData(newFormData)
        console.log('Form data updated:', newFormData)
      } else if (authUser) {
        const fallbackData = {
          fullname: authUser.fullname || '',
          phone: authUser.phone || '',
          email: authUser.email || '',
          district: authUser.district || '',
          address_detail: authUser.ward || authUser.address_detail || '',
          avatar: authUser.avatar || ''
        }
        setFormData(fallbackData)
        console.log('Using authUser data:', fallbackData)
      }
    } catch (err: any) {
      console.error('Error fetching user data:', err)
      if (authUser) {
        const fallbackData = {
          fullname: authUser.fullname || '',
          phone: authUser.phone || '',
          email: authUser.email || '',
          district: authUser.district || '',
          address_detail: authUser.ward || authUser.address_detail || '',
          avatar: authUser.avatar || ''
        }
        setFormData(fallbackData)
        console.log('Error fallback to authUser:', fallbackData)
      }
    } finally {
      setIsLoading(false)
    }
  }

  const fetchOrdersCount = async () => {
    try {
      const response = await userAPI.getCompletedOrdersCount()
      console.log('Orders count response:', response.data)
      if (response.data.success) {
        const count = response.data.count || 0
        setCompletedOrdersCount(count)
        console.log('Completed orders count:', count)
      } else {
        console.error('Failed to fetch orders count:', response.data.message)
        setCompletedOrdersCount(0)
      }
    } catch (err: any) {
      console.error('Error fetching orders count:', err)
      setCompletedOrdersCount(0)
    }
  }

  const getVipLevel = (count: number) => {
    if (count >= 15) return { level: 3, label: 'VIP 3' }
    if (count >= 8) return { level: 2, label: 'VIP 2' }
    if (count >= 4) return { level: 1, label: 'VIP 1' }
    return { level: 0, label: 'Thường' }
  }

  const handleInputChange = (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement>) => {
    const { name, value } = e.target
    setFormData(prev => ({ ...prev, [name]: value }))
  }

  const handleAvatarChange = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0]
    if (!file) return

    if (file.size > 5 * 1024 * 1024) {
      setError('Kích thước file không được vượt quá 5MB')
      return
    }

    const formDataUpload = new FormData()
    formDataUpload.append('avatar', file)

    try {
      const response = await userAPI.uploadAvatar(file)

      if (response.data.success) {
        const newAvatar = response.data.avatar_path
        setFormData(prev => ({ ...prev, avatar: newAvatar }))
        if (authUser) {
          setUser({
            ...authUser,
            avatar: newAvatar
          })
        }
        setSuccess('Đổi avatar thành công')
        setError(null)
      } else {
        setError(response.data.message || 'Lỗi upload avatar')
        setSuccess(null)
      }
    } catch (err: any) {
      console.error('Error uploading avatar:', err)
      setError(err.response?.data?.message || 'Lỗi upload avatar')
      setSuccess(null)
    }
  }

  const validateForm = () => {
    if (!formData.fullname || formData.fullname.trim().length < 2) {
      return 'Họ và tên phải có tối thiểu 2 ký tự'
    }

    if (formData.phone && !/^0\d{9,10}$/.test(formData.phone)) {
      return 'Số điện thoại phải bắt đầu bằng số 0 và có 10-11 chữ số'
    }

    if (formData.email && !/^[^\s@]+@gmail\.com$/.test(formData.email)) {
      return 'Email phải là địa chỉ @gmail.com'
    }

    return null
  }

  const handleSave = async () => {
    const validationError = validateForm()
    if (validationError) {
      setError(validationError)
      return
    }

    setIsSaving(true)
    setError(null)
    setSuccess(null)

    try {
      console.log('Sending update profile data:', formData)
      const response = await userAPI.updateProfile(formData)
      console.log('Update profile response:', response.data)
      if (response.data.success) {
        const updatedUser = response.data.user
        setUserData(updatedUser)
        
        // Cập nhật formData với dữ liệu mới từ server
        setFormData({
          fullname: updatedUser.fullname || '',
          phone: updatedUser.phone || '',
          email: updatedUser.email || '',
          district: updatedUser.district || '',
          address_detail: updatedUser.ward || updatedUser.address_detail || '',
          avatar: updatedUser.avatar || ''
        })
        
        // Cập nhật authUser với tất cả các trường
        if (authUser) {
          setUser({
            ...authUser,
            fullname: updatedUser.fullname || authUser.fullname,
            avatar: updatedUser.avatar || authUser.avatar,
            email: updatedUser.email || authUser.email,
            phone: updatedUser.phone || authUser.phone,
            district: updatedUser.district || authUser.district,
            ward: updatedUser.ward || authUser.ward,
            address_detail: updatedUser.ward || updatedUser.address_detail || authUser.ward || authUser.address_detail
          })
        }
        setSuccess('Cập nhật thông tin thành công')
        setIsEditing(false)
      } else {
        setError(response.data.message || 'Cập nhật thất bại')
      }
    } catch (err: any) {
      console.error('Error updating profile:', err)
      setError(err.response?.data?.message || 'Lỗi cập nhật thông tin')
    } finally {
      setIsSaving(false)
    }
  }

  const vipInfo = getVipLevel(completedOrdersCount)

  if (isLoading) {
    return <div className="account-loading">Đang tải...</div>
  }

  return (
    <div className="account-container">
      <div className="account-left">
        <div className="avatar-section">
          <div className="avatar-wrapper">
            <img 
              src={
                formData.avatar 
                  ? (formData.avatar.startsWith('http') ? formData.avatar : `/php/${formData.avatar}`)
                  : (user?.avatar 
                      ? (user.avatar.startsWith('http') ? user.avatar : `/php/${user.avatar}`)
                      : (authUser?.avatar 
                          ? (authUser.avatar.startsWith('http') ? authUser.avatar : `/php/${authUser.avatar}`)
                          : '/default-avatar.png'))
              } 
              alt="Avatar" 
              className="avatar-image"
            />
            {isEditing && (
              <label className="avatar-upload-btn">
                <input
                  type="file"
                  accept="image/*"
                  onChange={handleAvatarChange}
                  style={{ display: 'none' }}
                />
                Đổi avatar
              </label>
            )}
          </div>
        </div>
        <div className="stats-section">
          <div className="stat-item">
            <span className="stat-label">Tổng số đơn đã thuê:</span>
            <span className="stat-value">{completedOrdersCount}</span>
          </div>
          <div className="stat-item">
            <span className="stat-label">Khách hàng thân thiết:</span>
            <span className={`stat-value vip-level-${vipInfo.level}`}>{vipInfo.label}</span>
          </div>
        </div>
      </div>

      <div className="account-right">
        <h1>Thông tin tài khoản</h1>
        
        {error && <div className="error-message">{error}</div>}
        {success && <div className="success-message">{success}</div>}

        <div className="info-form">
          <div className="form-group">
            <label>Họ và tên *</label>
            {isEditing ? (
              <input
                type="text"
                name="fullname"
                value={formData.fullname}
                onChange={handleInputChange}
                placeholder="Nhập họ và tên (tối thiểu 2 ký tự)"
                required
              />
            ) : (
              <div className="info-value">{formData.fullname || 'Chưa cập nhật'}</div>
            )}
          </div>

          <div className="form-group">
            <label>Số điện thoại</label>
            {isEditing ? (
              <input
                type="tel"
                name="phone"
                value={formData.phone}
                onChange={handleInputChange}
                placeholder="0xxxxxxxxx"
                pattern="^0\d{9,10}$"
              />
            ) : (
              <div className="info-value">{formData.phone || 'Chưa cập nhật'}</div>
            )}
          </div>

          <div className="form-group">
            <label>Email</label>
            {isEditing ? (
              <input
                type="email"
                name="email"
                value={formData.email}
                onChange={handleInputChange}
                placeholder="example@gmail.com"
                pattern="[^\s@]+@gmail\.com"
              />
            ) : (
              <div className="info-value">{formData.email || 'Chưa cập nhật'}</div>
            )}
          </div>

          <div className="form-group">
            <label>Quận/Huyện</label>
            {isEditing ? (
              <select
                name="district"
                value={formData.district}
                onChange={handleInputChange}
              >
                <option value="">Chọn quận/huyện</option>
                {HCM_DISTRICTS.map(district => (
                  <option key={district} value={district}>{district}</option>
                ))}
              </select>
            ) : (
              <div className="info-value">{formData.district || 'Chưa cập nhật'}</div>
            )}
          </div>

          <div className="form-group">
            <label>Địa chỉ chi tiết</label>
            {isEditing ? (
              <textarea
                name="address_detail"
                value={formData.address_detail}
                onChange={handleInputChange}
                placeholder="Nhập địa chỉ chi tiết"
                rows={3}
              />
            ) : (
              <div className="info-value">{formData.address_detail || 'Chưa cập nhật'}</div>
            )}
          </div>

          <div className="form-actions">
            {isEditing ? (
              <>
                <button 
                  type="button" 
                  className="btn-cancel" 
                  onClick={() => {
                    setIsEditing(false)
                    fetchUserData()
                    setError(null)
                    setSuccess(null)
                  }}
                >
                  Hủy
                </button>
                <button 
                  type="button" 
                  className="btn-save" 
                  onClick={handleSave}
                  disabled={isSaving}
                >
                  {isSaving ? 'Đang lưu...' : 'Lưu'}
                </button>
              </>
            ) : (
              <button 
                type="button" 
                className="btn-update" 
                onClick={() => setIsEditing(true)}
              >
                Cập nhật
              </button>
            )}
          </div>
        </div>
      </div>
    </div>
  )
}

export default Account

