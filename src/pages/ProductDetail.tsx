import React, { useEffect, useState } from 'react'
import { useParams, Link } from 'react-router-dom'
import { productAPI, reviewAPI, rentalAPI, userAPI, orderAPI } from '@/services/api'
import { useCartStore, useAuthStore } from '@/services/store'
import './ProductDetail.css'

interface ExtendedUser {
  fullname?: string
  email?: string
  phone?: string
  ward?: string
  address_detail?: string
  district?: string
  [key: string]: any
}

export const ProductDetail: React.FC = () => {
  const { id } = useParams<{ id: string }>()
  const [product, setProduct] = useState<any>(null)
  const [reviews, setReviews] = useState<any[]>([])
  const [isLoading, setIsLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [rentalDays, setRentalDays] = useState(1)
  const [selectedImage, setSelectedImage] = useState<string | null>(null)
  const [rentCount, setRentCount] = useState(0)
  const [reviewCount, setReviewCount] = useState(0)
  const [showRentalModal, setShowRentalModal] = useState(false)
  const [userProfile, setUserProfile] = useState<any>(null)
  const [imagePage, setImagePage] = useState(0)
  const [rentalForm, setRentalForm] = useState({
    fullname: '',
    email: '',
    phone: '',
    address: '',
    rental_date: '',
    pickup_date: '',
    return_date: '',
    pickup_time: '',
    pickup_method: '',
    rental_type: '',
    payment_method: '',
  })
  const { addItem } = useCartStore()
  const { user, setUser } = useAuthStore()
  const isStaff = user?.role === 'nhanvien' || user?.role === 'admin'

  const toDisplayUrl = (path?: string | null) => {
    if (!path) return '/placeholder.png'
    const cleaned = String(path).trim()
    if (cleaned.startsWith('http://') || cleaned.startsWith('https://')) return cleaned

    const normalized = cleaned.replace(/^\.\/+/, '').replace(/^\/+/, '')
    if (/^(api|php)\//i.test(normalized)) return `/${normalized}`
    return `/api/${normalized}`
  }

  useEffect(() => {
    if (id) {
      fetchProductDetails(parseInt(id))
      fetchReviews(parseInt(id))
    }
  }, [id])

  const fetchProductDetails = async (productId: number) => {
    try {
      setIsLoading(true)
      const response = await productAPI.getById(productId)
      if (response.data.success) {
        setProduct(response.data.product)
      }
    } catch (err) {
      setError('Không thể tải thông tin sản phẩm')
    } finally {
      setIsLoading(false)
    }
  };

  const handleDeleteImage = async (imagePath: string) => {
    if (!product || !isStaff) return
    
    if (!confirm('Bạn có chắc chắn muốn xóa ảnh này?')) {
      return
    }

    try {
      const originalPath = imagePath.replace(/^\/api\//, '').replace(/^\/php\//, '')
      
      const response = await productAPI.deleteImage(product.id, originalPath)
      if (response.data.success) {
        await fetchProductDetails(product.id)
        const newImages = response.data.images || []
        if (selectedImage === imagePath) {
          if (newImages.length > 0) {
            setSelectedImage(toDisplayUrl(newImages[0]))
          } else if (product.cover_image) {
            setSelectedImage(toDisplayUrl(product.cover_image))
          }
        }
        const IMAGES_PER_PAGE = 4
        const currentPageStart = imagePage * IMAGES_PER_PAGE
        if (currentPageStart >= newImages.length && imagePage > 0) {
          setImagePage(0)
        }
        alert('Xóa ảnh thành công')
      } else {
        alert(response.data.message || 'Lỗi xóa ảnh')
      }
    } catch (err: any) {
      console.error('Error deleting image:', err)
      alert(err.response?.data?.message || 'Lỗi xóa ảnh')
    }
  }

  useEffect(() => {
    if (product) {
      const fallbackImages: string[] = Array.isArray(product.images) ? product.images : []
      const firstImage = toDisplayUrl(product.image || product.cover_image || fallbackImages[0])
      setSelectedImage(firstImage)
      setImagePage(0)
    }
  }, [product])

  const fetchReviews = async (productId: number) => {
    try {
      const response = await reviewAPI.getByProduct(productId)
      if (response.data.success) {
        setReviews(response.data.reviews || [])
        setRentCount(Number(response.data.rent_count || 0))
        setReviewCount(Number(response.data.review_count || 0))
      }
    } catch (err) {
      console.error('Lỗi tải đánh giá:', err)
    } finally {
      setIsLoading(false)
    }
  }

  const handleAddToCart = () => {
    if (!user) {
      alert('Vui lòng đăng nhập để thuê sản phẩm')
      return
    }
    setShowRentalModal(true)
    fetchUserProfile()
  };

  const fetchUserProfile = async () => {
    try {
      const response = await userAPI.getProfile()
      
      const profile = response.data?.user || {}
      const userInfo = user || {}
      
      setUserProfile(profile)
      
      const today = new Date()
      today.setHours(0, 0, 0, 0)
      const minRentalDate = new Date(today)
      minRentalDate.setDate(today.getDate() + 2)
      const rentalDate = minRentalDate.toISOString().split('T')[0]
      
      const pickupDate = new Date(minRentalDate)
      const returnDate = new Date(minRentalDate)
      returnDate.setDate(minRentalDate.getDate() + 1)
      
      const fullname = profile.fullname || (userInfo as ExtendedUser).fullname || ''
      const email = profile.email || (userInfo as ExtendedUser).email || ''
      const phone = profile.phone || (userInfo as ExtendedUser).phone || ''
      
      const ward = profile.ward || profile.address_detail || (userInfo as ExtendedUser).ward || (userInfo as ExtendedUser).address_detail || ''
      const district = profile.district || (userInfo as ExtendedUser).district || ''
      let address = ''
      if (ward && district) {
        address = `${ward}, ${district}`
      } else if (ward) {
        address = ward
      } else if (district) {
        address = district
      }
      
      setRentalForm({
        fullname: fullname,
        email: email,
        phone: phone,
        address: address,
        rental_date: rentalDate,
        pickup_date: pickupDate.toISOString().split('T')[0],
        return_date: returnDate.toISOString().split('T')[0],
        pickup_time: '',
        pickup_method: '',
        rental_type: '',
        payment_method: '',
      })
    } catch (error) {
      if (user) {
        const today = new Date()
        today.setHours(0, 0, 0, 0)
        const minRentalDate = new Date(today)
        minRentalDate.setDate(today.getDate() + 2)
        const rentalDate = minRentalDate.toISOString().split('T')[0]
        const pickupDate = new Date(minRentalDate)
        const returnDate = new Date(minRentalDate)
        returnDate.setDate(minRentalDate.getDate() + 1)
        
        const fallbackWard = (user as ExtendedUser).ward || (user as ExtendedUser).address_detail || ''
        const fallbackDistrict = (user as ExtendedUser).district || ''
        let fallbackAddress = ''
        if (fallbackWard && fallbackDistrict) {
          fallbackAddress = `${fallbackWard}, ${fallbackDistrict}`
        } else if (fallbackWard) {
          fallbackAddress = fallbackWard
        } else if (fallbackDistrict) {
          fallbackAddress = fallbackDistrict
        }
        
        setRentalForm({
          fullname: user.fullname || '',
          email: user.email || '',
          phone: (user as ExtendedUser).phone || '',
          address: fallbackAddress,
          rental_date: rentalDate,
          pickup_date: pickupDate.toISOString().split('T')[0],
          return_date: returnDate.toISOString().split('T')[0],
          pickup_time: '',
          pickup_method: '',
          rental_type: '',
          payment_method: '',
        })
      }
    }
  }

  const checkDateAvailability = async (date: string): Promise<{ available: boolean; suggestedDates?: { before: string; after: string } }> => {
    if (!product || !date) return { available: true }
    
    try {
      const response = await orderAPI.getProductsByDate(date)
      if (response.data.success) {
        const bookedProductIds = response.data.product_ids || []
        const isBooked = bookedProductIds.includes(product.id)
        
        if (isBooked) {
          const selectedDate = new Date(date)
          selectedDate.setHours(0, 0, 0, 0)
          
          let beforeDateStr = ''
          let afterDateStr = ''
          
          const checkDates: string[] = []
          for (let i = 1; i <= 3; i++) {
            const beforeDate = new Date(selectedDate)
            beforeDate.setDate(selectedDate.getDate() - i)
            checkDates.push(beforeDate.toISOString().split('T')[0])
            
            const afterDate = new Date(selectedDate)
            afterDate.setDate(selectedDate.getDate() + i)
            checkDates.push(afterDate.toISOString().split('T')[0])
          }
          
          const checkPromises = checkDates.map(checkDate => 
            orderAPI.getProductsByDate(checkDate).then(res => ({
              date: checkDate,
              dateObj: new Date(checkDate),
              available: res.data.success && !(res.data.product_ids || []).includes(product.id)
            })).catch(() => ({ date: checkDate, dateObj: new Date(checkDate), available: false }))
          )
          
          const results = await Promise.all(checkPromises)
          const selectedDateObj = new Date(date)
          
          const beforeResults = results
            .filter(r => r.dateObj < selectedDateObj && r.available)
            .sort((a, b) => b.dateObj.getTime() - a.dateObj.getTime())
          
          if (beforeResults.length > 0) {
            beforeDateStr = beforeResults[0].date
          }
          
          const afterResults = results
            .filter(r => r.dateObj > selectedDateObj && r.available)
            .sort((a, b) => a.dateObj.getTime() - b.dateObj.getTime())
          
          if (afterResults.length > 0) {
            afterDateStr = afterResults[0].date
          }
          
          return {
            available: false,
            suggestedDates: {
              before: beforeDateStr,
              after: afterDateStr
            }
          }
        }
      }
      return { available: true }
    } catch (error) {
      console.error('Error checking date availability:', error)
      return { available: true }
    }
  }

  const handleRentalDateChange = async (date: string) => {
    if (!date) return
    
    const today = new Date()
    today.setHours(0, 0, 0, 0)
    
    const rentalDate = new Date(date)
    rentalDate.setHours(0, 0, 0, 0)
    
    const minDate = new Date(today)
    minDate.setDate(today.getDate() + 1)
    
    if (rentalDate <= minDate) {
      alert('Ngày thuê phải cách ngày hiện tại ít nhất 1 ngày. Ví dụ: hôm nay là ngày 21 thì chỉ được đặt từ ngày 23 trở đi.')
      return
    }
    
    const availability = await checkDateAvailability(date)
    if (!availability.available) {
      const formatDate = (dateStr: string) => {
        if (!dateStr) return ''
        const d = new Date(dateStr)
        return d.toLocaleDateString('vi-VN')
      }
      
      const selectedDateFormatted = new Date(date).toLocaleDateString('vi-VN')
      let message = `Đơn hàng đã có slot thuê ngày ${selectedDateFormatted}. `
      
      const suggestions: string[] = []
      if (availability.suggestedDates?.before) {
        suggestions.push(`trước ngày ${formatDate(availability.suggestedDates.before)}`)
      }
      if (availability.suggestedDates?.after) {
        suggestions.push(`sau ngày ${formatDate(availability.suggestedDates.after)}`)
      }
      
      if (suggestions.length > 0) {
        message += `Vui lòng chọn thuê ${suggestions.join(' hoặc ')} hoặc chọn sản phẩm khác.`
      } else {
        message += `Vui lòng chọn ngày khác hoặc chọn sản phẩm khác.`
      }
      
      alert(message)
      return
    }
    
    const pickupDate = new Date(rentalDate)
    const returnDate = new Date(rentalDate)
    returnDate.setDate(rentalDate.getDate() + 1)
    
    setRentalForm({
      ...rentalForm,
      rental_date: date,
      pickup_date: pickupDate.toISOString().split('T')[0],
      return_date: returnDate.toISOString().split('T')[0],
    })
  }

  const handlePickupMethodChange = (method: string) => {
    let paymentMethod = rentalForm.payment_method
    
    if (method === 'Giao hàng tận nơi') {
      paymentMethod = 'full'
    } else if (method === 'Tại cửa hàng') {
      if (!paymentMethod) {
        paymentMethod = ''
      }
    }
    
    setRentalForm({
      ...rentalForm,
      pickup_method: method,
      payment_method: paymentMethod,
    })
  }

  const checkSlotAvailability = async () => {
    if (!product || !rentalForm.pickup_date || !rentalForm.return_date) return
    
    try {
      const response = await rentalAPI.checkSlot(
        product.id,
        rentalForm.pickup_date,
        rentalForm.return_date
      )
      if (response.data.success && response.data.has_conflict) {
        alert('Đã có slot thuê trong khoảng thời gian này.')
        return false
      }
      return true
    } catch (error) {
      return true
    }
  }

  const calculatePrices = () => {
    if (!product || !rentalForm.rental_type) return { rentalFee: 0, gtd: 0, total: 0, refund: 0, currentPayment: 0 }
    
    const deposit = 100000
    let rentalFee = 0
    
    switch (rentalForm.rental_type) {
      case 'test':
        rentalFee = Number(product.test || 0)
        break
      case 'fest':
        rentalFee = Number(product.fest || 0)
        break
      case 'shoot':
        rentalFee = Number(product.shoot || 0)
        break
      default:
        rentalFee = 0
    }
    
    const discount = Number(product.discount || 0)
    if (discount > 0 && discount < 100) {
      rentalFee = rentalFee * (1 - discount / 100)
    }
    
    const gtd = Number(product.gtd || 0)
    const total = deposit + rentalFee + gtd
    const refund = deposit + gtd
    
    let currentPayment = 0
    if (rentalForm.payment_method === 'full') {
      currentPayment = total
    } else if (rentalForm.payment_method === 'deposit') {
      currentPayment = deposit
    }
    
    return { rentalFee, gtd, total, refund, currentPayment, deposit }
  }

  const handleRentalSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    
    if (rentalForm.rental_date) {
      const today = new Date()
      today.setHours(0, 0, 0, 0)
      const rentalDate = new Date(rentalForm.rental_date)
      rentalDate.setHours(0, 0, 0, 0)
      const minDate = new Date(today)
      minDate.setDate(today.getDate() + 1)
      
      if (rentalDate <= minDate) {
        alert('Ngày thuê phải cách ngày hiện tại ít nhất 1 ngày. Ví dụ: hôm nay là ngày 21 thì chỉ được đặt từ ngày 23 trở đi.')
        return
      }
    }
    
    if (!rentalForm.rental_type) {
      alert('Vui lòng chọn loại thuê')
      return
    }
    
    if (!rentalForm.payment_method) {
      alert('Vui lòng chọn phương thức thanh toán')
      return
    }
    
    const slotAvailable = await checkSlotAvailability()
    if (!slotAvailable) return
    
    const prices = calculatePrices()
    
    try {
      const response = await rentalAPI.createRental({
        product_id: product.id,
        fullname: rentalForm.fullname,
        phone: rentalForm.phone,
        email: rentalForm.email,
        address: rentalForm.address,
        pickup_date: rentalForm.pickup_date,
        return_date: rentalForm.return_date,
        pickup_time: rentalForm.pickup_time,
        pickup_method: rentalForm.pickup_method,
        rental_type: rentalForm.rental_type,
        payment_method: rentalForm.payment_method,
        deposit: prices.deposit,
        rental_fee: prices.rentalFee,
        gtd: prices.gtd,
        total_amount: prices.total,
        refund_amount: prices.refund,
        current_payment: prices.currentPayment,
      })
      
      if (response.data.success) {
        const message = response.data.message || 'Tạo đơn thuê thành công!'
        alert(message)
        setShowRentalModal(false)
        
        if (response.data.new_balance !== undefined && user) {
          const updatedUser = { ...user, balance: response.data.new_balance }
          setUser(updatedUser)
        }
        
        window.location.reload()
      } else {
        alert(response.data.message || 'Lỗi tạo đơn thuê')
      }
    } catch (error: any) {
      console.error('Error creating rental:', error);
      console.error('Error response:', error.response);
      const errorMessage = error.response?.data?.message || error.message || 'Lỗi tạo đơn thuê';
      alert(errorMessage);
    }
  }

  if (isLoading) return <div className="loading">Đang tải...</div>
  if (error) return <div className="error">{error}</div>
  if (!product) return <div className="error">Sản phẩm không tìm thấy</div>

  const rentalsCount = rentCount || product.rentals_count || 0
  const reviewsCount = reviewCount || reviews.length || product.reviews_count || 0
  const discount = Number(product.discount || 0)
  const hasDiscount = discount > 0 && discount < 100
  
  const formatPrice = (value: number) => `${value.toLocaleString('vi-VN')}đ`
  
  const applyDiscount = (price: number) => {
    if (hasDiscount) {
      return price * (1 - discount / 100)
    }
    return price
  }
  
  const priceTiers = [
    { 
      label: 'Test', 
      originalValue: Number(product.test || 0),
      value: applyDiscount(Number(product.test || 0)),
      applyDiscount: true
    },
    { 
      label: 'Fest', 
      originalValue: Number(product.fest || 0),
      value: applyDiscount(Number(product.fest || 0)),
      applyDiscount: true
    },
    { 
      label: 'Shoot', 
      originalValue: Number(product.shoot || 0),
      value: applyDiscount(Number(product.shoot || 0)),
      applyDiscount: true
    },
    { 
      label: 'GTD', 
      originalValue: Number(product.gtd || product.price || 0),
      value: Number(product.gtd || product.price || 0),
      applyDiscount: false
    },
  ].filter((p) => p.originalValue > 0)
  
  let imagesArray: string[] = []
  if (product.images) {
    if (Array.isArray(product.images)) {
      imagesArray = product.images
    } else if (typeof product.images === 'string') {
      try {
        const parsed = JSON.parse(product.images)
        if (Array.isArray(parsed)) {
          imagesArray = parsed
        }
      } catch (e) {
        imagesArray = [product.images]
      }
    }
  }
  
  const imageList: string[] = []
  
  const coverImage = product.cover_image || product.image
  if (coverImage) {
    const coverImageUrl = toDisplayUrl(coverImage)
    if (!imagesArray.some(img => toDisplayUrl(img) === coverImageUrl)) {
      imageList.push(coverImageUrl)
    }
  }
  
  imagesArray.forEach((img: string) => {
    const imgUrl = toDisplayUrl(img)
    if (!imageList.includes(imgUrl)) {
      imageList.push(imgUrl)
    }
  })
  
  if (imageList.length === 0 && coverImage) {
    imageList.push(toDisplayUrl(coverImage))
  }

  const reviewerName = (review: any) => {
    return (
      review.fullname ||
      review.user?.fullname ||
      review.user_name ||
      review.username ||
      review.user ||
      review.name ||
      'Khách hàng'
    )
  }

  return (
    <div className="product-detail">
      <div className="product-main" >
        <div className="image-viewer" style={{padding: "20px"}}>
          <div className="main-image">
            <img src={selectedImage || imageList[0] || toDisplayUrl(product.image)} alt={product.name} />
          </div>
          {imageList.length > 1 && (() => {
            const IMAGES_PER_PAGE = 4
            const startIndex = imagePage * IMAGES_PER_PAGE
            const endIndex = startIndex + IMAGES_PER_PAGE
            const displayedImages = imageList.slice(startIndex, endIndex)
            const remainingCount = imageList.length - endIndex
            const hasMore = remainingCount > 0
            const hasPrevious = imagePage > 0
            
            return (
              <div className="thumb-list">
                {hasPrevious && (
                  <button
                    className="thumb thumb-nav thumb-nav-prev"
                    onClick={() => setImagePage(imagePage - 1)}
                    aria-label="Xem ảnh trước"
                    title="Xem ảnh trước"
                  >
                    ←
                  </button>
                )}
                {displayedImages.map((img: string, idx: number) => {
                  const actualIndex = startIndex + idx
                  return (
                    <button
                      key={`${img}-${actualIndex}`}
                      className={`thumb ${selectedImage === img ? 'active' : ''}`}
                      onClick={() => setSelectedImage(img)}
                      aria-label={`Xem hình ${actualIndex + 1}`}
                    >
                      <img src={img} alt={`thumb-${actualIndex + 1}`} />
                    </button>
                  )
                })}
                {hasMore && (
                  <button
                    className="thumb thumb-more"
                    onClick={() => setImagePage(imagePage + 1)}
                    aria-label={`Xem thêm ${remainingCount} ảnh`}
                    style={{
                      border: '1px solid #e5e7eb',
                      borderRadius: '6px',
                      padding: '4px',
                      background: '#fff',
                      cursor: 'pointer',
                      transition: 'border-color 0.2s ease, box-shadow 0.2s ease',
                      minWidth: '70px',
                      minHeight: '70px',
                      display: 'flex',
                      alignItems: 'center',
                      justifyContent: 'center',
                      fontSize: '18px',
                      fontWeight: 'bold',
                      color: '#0d6efd'
                    }}
                  >
                    +{remainingCount}
                  </button>
                )}
              </div>
            )
          })()}
        </div>
        <div className="product-info">
          <h1>{product.name}</h1>
          <p className="category">{product.category || 'Chung'}</p>
          <div className="metrics">
            <span>Lượt thuê: {rentalsCount}</span>
            <span>Đánh giá: {reviewsCount}</span>
          </div>

          <div className="price-section">
            <h3>Bảng giá thuê</h3>
            {priceTiers.length ? (
              <table className="price-table">
                <thead>
                  <tr>
                    <th>Gói</th>
                    <th>Giá</th>
                  </tr>
                </thead>
                <tbody>
                  {priceTiers.map((tier) => (
                    <tr key={tier.label} className={tier.label === 'GTD' ? 'highlight' : ''}>
                      <td>{tier.label}</td>
                      <td>
                        {tier.applyDiscount && hasDiscount && tier.originalValue !== tier.value ? (
                          <div className="price-with-discount">
                            <span className="original-price">{formatPrice(tier.originalValue)}</span>
                            <span className="discounted-price">{formatPrice(tier.value)}</span>
                          </div>
                        ) : (
                          <span>{formatPrice(tier.value)}</span>
                        )}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            ) : (
              <div className="price-empty">Chưa có bảng giá</div>
            )}
          </div>

          {!isStaff && (
            <div className="purchase-section">
              <Link to="/messages" className="chat-btn">
                Chat
              </Link>
              <button className="add-to-cart-btn" onClick={handleAddToCart}>
                Thuê
              </button>
            </div>
          )}
        </div>
      </div>

        <div className="details-section">
          <h2>THÔNG TIN CHI TIẾT</h2>
          <div className="description">
            {product.description || 'Chưa có thông tin chi tiết'}
          </div>
        </div>

      <div className="reviews-section">
        <h2>Đánh giá sản phẩm ({reviews.length})</h2>
        {reviews.length > 0 ? (
          <div className="reviews-list">
            {reviews.map((review) => (
              <div key={review.id || `${review.user}-${review.created_at}`} className="review-item">
                <div className="review-header">
                  <strong>{reviewerName(review)}</strong>
                  <span className="rating">
                    {'⭐'.repeat(review.rating)}
                  </span>
                </div>
                <p>{review.content || review.text}</p>
                {review.images && Array.isArray(review.images) && review.images.length > 0 && (
                  <div className="review-images">
                    {review.images.map((img: string, idx: number) => (
                      <img key={`${img}-${idx}`} src={toDisplayUrl(img)} alt={`review-${idx + 1}`} />
                    ))}
                  </div>
                )}
                {review.response_text && (
                  <div className="staff-response">
                    <div className="response-header">
                      <strong>Phản hồi của cửa hàng:</strong>
                    </div>
                    <div className="response-content">{review.response_text}</div>
                  </div>
                )}
                {review.created_at && (
                  <small>{new Date(review.created_at).toLocaleDateString('vi-VN')}</small>
                )}
              </div>
            ))}
          </div>
        ) : (
          <p>Chưa có đánh giá nào</p>
        )}
      </div>

      {showRentalModal && product && (
        <div className="modal-overlay" onClick={() => setShowRentalModal(false)}>
          <div className="rental-modal" onClick={(e) => e.stopPropagation()}>
            <h2>Thông Tin Đơn Thuê</h2>
            <form onSubmit={handleRentalSubmit}>
              <div className="rental-section">
                <h3>Thông Tin Đơn Thuê</h3>
                <div className="form-group">
                  <label>Họ và tên:</label>
                  <input
                    type="text"
                    value={rentalForm.fullname}
                    onChange={(e) => setRentalForm({ ...rentalForm, fullname: e.target.value })}
                    required
                  />
                </div>
                <div className="form-group">
                  <label>Gmail:</label>
                  <input
                    type="email"
                    value={rentalForm.email}
                    onChange={(e) => setRentalForm({ ...rentalForm, email: e.target.value })}
                    required
                  />
                </div>
                <div className="form-group">
                  <label>Số điện thoại:</label>
                  <input
                    type="tel"
                    value={rentalForm.phone}
                    onChange={(e) => setRentalForm({ ...rentalForm, phone: e.target.value })}
                    required
                  />
                </div>
                <div className="form-group">
                  <label>Địa chỉ:</label>
                  <input
                    type="text"
                    value={rentalForm.address}
                    onChange={(e) => setRentalForm({ ...rentalForm, address: e.target.value })}
                  />
                </div>
                <div className="form-group">
                  <label>Ngày thuê:</label>
                  <input
                    type="date"
                    value={rentalForm.rental_date}
                    onChange={(e) => handleRentalDateChange(e.target.value)}
                    min={(() => {
                      const today = new Date()
                      const minDate = new Date(today)
                      minDate.setDate(today.getDate() + 2) // Từ ngày mai của ngày mai (cách 2 ngày)
                      return minDate.toISOString().split('T')[0]
                    })()}
                    required
                  />
                  <small style={{ color: '#666', fontSize: '0.85rem', display: 'block', marginTop: '5px' }}>
                    Ngày thuê phải cách ngày hiện tại ít nhất 1 ngày (ví dụ: hôm nay 21 thì chỉ được đặt từ ngày 23 trở đi)
                  </small>
                </div>
                <div className="form-group">
                  <label>Ngày lấy:</label>
                  <input
                    type="date"
                    value={rentalForm.pickup_date}
                    disabled
                  />
                </div>
                <div className="form-group">
                  <label>Ngày trả:</label>
                  <input
                    type="date"
                    value={rentalForm.return_date}
                    disabled
                  />
                </div>
                <div className="form-group">
                  <label>Hẹn giờ nhận hàng:</label>
                  <input
                    type="time"
                    value={rentalForm.pickup_time}
                    onChange={(e) => setRentalForm({ ...rentalForm, pickup_time: e.target.value })}
                  />
                </div>
                <div className="form-group">
                  <label>Phương thức nhận hàng:</label>
                  <select
                    value={rentalForm.pickup_method}
                    onChange={(e) => handlePickupMethodChange(e.target.value)}
                    required
                  >
                    <option value="">-- Chọn phương thức --</option>
                    <option value="Tại cửa hàng">Tại cửa hàng</option>
                    <option value="Giao hàng tận nơi">Giao hàng tận nơi</option>
                  </select>
                </div>
              </div>

              <div className="rental-section">
                <h3>Thanh Toán</h3>
                <div className="form-group">
                  <label>Cọc slot:</label>
                  <input type="text" value="100,000đ" disabled />
                </div>
                <div className="form-group">
                  <label>Loại thuê:</label>
                  <select
                    value={rentalForm.rental_type}
                    onChange={(e) => setRentalForm({ ...rentalForm, rental_type: e.target.value })}
                    required
                  >
                    <option value="">-- Chọn loại thuê --</option>
                    {product.test && <option value="test">Test ({Number(product.test).toLocaleString('vi-VN')}đ)</option>}
                    {product.fest && <option value="fest">Fest ({Number(product.fest).toLocaleString('vi-VN')}đ)</option>}
                    {product.shoot && <option value="shoot">Shoot ({Number(product.shoot).toLocaleString('vi-VN')}đ)</option>}
                  </select>
                </div>
                <div className="form-group">
                  <label>Tiền thuê:</label>
                  <input
                    type="text"
                    value={`${calculatePrices().rentalFee.toLocaleString('vi-VN')}đ`}
                    disabled
                  />
                </div>
                <div className="form-group">
                  <label>GTD:</label>
                  <input
                    type="text"
                    value={`${calculatePrices().gtd.toLocaleString('vi-VN')}đ`}
                    disabled
                  />
                </div>
                <div className="form-group">
                  <label>Tổng tiền phải thanh toán:</label>
                  <input
                    type="text"
                    value={`${calculatePrices().total.toLocaleString('vi-VN')}đ`}
                    disabled
                    style={{ fontWeight: 'bold', color: '#1976d2' }}
                  />
                </div>
                <div className="form-group">
                  <label>Số tiền hoàn trả:</label>
                  <input
                    type="text"
                    value={`${calculatePrices().refund.toLocaleString('vi-VN')}đ`}
                    disabled
                  />
                </div>
                <div className="form-group">
                  <label>Chọn phương thức thanh toán:</label>
                  <select
                    value={rentalForm.payment_method}
                    onChange={(e) => setRentalForm({ ...rentalForm, payment_method: e.target.value })}
                    required
                    disabled={rentalForm.pickup_method === 'Giao hàng tận nơi'}
                  >
                    <option value="">-- Chọn phương thức --</option>
                    <option value="full">Chuyển khoản 100%</option>
                    {rentalForm.pickup_method === 'Tại cửa hàng' && (
                      <option value="deposit">Cọc slot + thanh toán khi đến lấy đồ</option>
                    )}
                  </select>
                  {rentalForm.pickup_method === 'Giao hàng tận nơi' && (
                    <small style={{ color: '#666', display: 'block', marginTop: '4px' }}>
                      Giao hàng tận nơi chỉ chấp nhận thanh toán 100%
                    </small>
                  )}
                </div>
                <div className="form-group">
                  <label>Số tiền thanh toán hiện tại:</label>
                  <input
                    type="text"
                    value={`${calculatePrices().currentPayment.toLocaleString('vi-VN')}đ`}
                    disabled
                    style={{ fontWeight: 'bold', color: '#28a745' }}
                  />
                </div>
              </div>

              <div className="modal-actions">
                <button type="button" onClick={() => setShowRentalModal(false)}>
                  Hủy
                </button>
                <button type="submit">Hoàn thành</button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
};

export default ProductDetail;
