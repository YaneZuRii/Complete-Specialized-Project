import React, { useState, useEffect, useRef } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { userRentalAPI, reviewAPI } from '@/services/api';
import { useAuthStore } from '@/services/store';
import './Rentals.css';

interface RentalOrder {
  id: number;
  product_id: number;
  product_name: string;
  fullname: string;
  phone: string;
  email: string;
  address: string;
  pickup_date: string;
  return_date: string;
  pickup_time: string;
  pickup_method: string;
  rental_type: string;
  payment_method: string;
  deposit: number;
  rental_fee: number;
  gtd: number;
  total_amount: number;
  refund_amount: number;
  current_payment: number;
  status: string;
  created_at: string;
  has_review?: boolean;
}

const Rentals: React.FC = () => {
  const { user } = useAuthStore();
  const navigate = useNavigate();
  const [orders, setOrders] = useState<RentalOrder[]>([]);
  const [loading, setLoading] = useState(true);
  const [filterStatus, setFilterStatus] = useState<string>('all');
  const [cancellingOrderId, setCancellingOrderId] = useState<number | null>(null);
  const [showReviewModal, setShowReviewModal] = useState(false);
  const [reviewingOrder, setReviewingOrder] = useState<RentalOrder | null>(null);
  const [reviewRating, setReviewRating] = useState<number>(0);
  const [reviewContent, setReviewContent] = useState<string>('');
  const [reviewImages, setReviewImages] = useState<File[]>([]);
  const [reviewImagePreviews, setReviewImagePreviews] = useState<string[]>([]);
  const [submittingReview, setSubmittingReview] = useState(false);
  const fileInputRef = useRef<HTMLInputElement>(null);

  useEffect(() => {
    fetchOrders();
  }, []);

  const fetchOrders = async () => {
    try {
      setLoading(true);
      const response = await userRentalAPI.getMyOrders();
      if (response.data.success) {
        setOrders(response.data.orders || []);
      }
    } catch (error) {
      console.error('Error fetching orders:', error);
    } finally {
      setLoading(false);
    }
  };

  const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('vi-VN', {
      style: 'currency',
      currency: 'VND',
    }).format(amount);
  };

  const formatDate = (dateString: string) => {
    const date = new Date(dateString);
    return date.toLocaleDateString('vi-VN', {
      year: 'numeric',
      month: '2-digit',
      day: '2-digit',
    });
  };

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'pending':
        return '#ffc107'; // Vàng
      case 'confirmed':
        return '#28a745'; // Xanh lá
      case 'delivered':
        return '#17a2b8'; // Xanh dương
      case 'completed':
        return '#007bff'; // Xanh đậm
      case 'cancelled':
        return '#dc3545'; // Đỏ
      default:
        return '#6c757d'; // Xám
    }
  };

  const getStatusLabel = (status: string) => {
    switch (status) {
      case 'pending':
        return 'Chờ xác nhận';
      case 'confirmed':
        return 'Đã xác nhận';
      case 'delivered':
        return 'Đã giao';
      case 'completed':
        return 'Hoàn thành';
      case 'cancelled':
        return 'Đã hủy';
      default:
        return status;
    }
  };

  const getRentalTypeLabel = (type: string) => {
    switch (type) {
      case 'test':
        return 'Test';
      case 'fest':
        return 'Fest';
      case 'shoot':
        return 'Shoot';
      default:
        return type;
    }
  };

  const getPaymentMethodLabel = (method: string) => {
    switch (method) {
      case 'full':
        return 'Chuyển khoản 100%';
      case 'deposit':
        return 'Cọc slot + thanh toán khi đến lấy đồ';
      default:
        return method;
    }
  };

  const handleCancelOrder = async (orderId: number) => {
    if (!window.confirm('Bạn có chắc chắn muốn hủy đơn hàng này?\n\nLưu ý: Khi hủy đơn, bạn sẽ:\n- Mất tiền cọc\n- Được hoàn lại GTD và tiền thuê\n\nHành động này không thể hoàn tác.')) {
      return;
    }

    try {
      setCancellingOrderId(orderId);
      const response = await fetch('/api/api_order_action.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        credentials: 'include',
        body: JSON.stringify({
          action: 'cancel',
          order_id: orderId
        })
      });
      const data = await response.json();
      if (data.success) {
        alert(data.message || 'Đơn hàng đã được hủy thành công!');
        fetchOrders();
      } else {
        alert(data.message || 'Có lỗi xảy ra khi hủy đơn hàng.');
      }
    } catch (error: any) {
      console.error('Error cancelling order:', error);
      alert('Có lỗi xảy ra khi hủy đơn hàng.');
    } finally {
      setCancellingOrderId(null);
    }
  };

  const handleOpenReviewModal = (order: RentalOrder) => {
    setReviewingOrder(order);
    setReviewRating(0);
    setReviewContent('');
    setReviewImages([]);
    setReviewImagePreviews([]);
    setShowReviewModal(true);
  };

  const handleCloseReviewModal = () => {
    setShowReviewModal(false);
    setReviewingOrder(null);
    setReviewRating(0);
    setReviewContent('');
    setReviewImages([]);
    setReviewImagePreviews([]);
  };

  const handleImageSelect = (e: React.ChangeEvent<HTMLInputElement>) => {
    const files = Array.from(e.target.files || []);
    if (files.length > 0) {
      setReviewImages([...reviewImages, ...files]);
      files.forEach(file => {
        const reader = new FileReader();
        reader.onloadend = () => {
          setReviewImagePreviews(prev => [...prev, reader.result as string]);
        };
        reader.readAsDataURL(file);
      });
    }
  };

  const handleRemoveImage = (index: number) => {
    setReviewImages(prev => prev.filter((_, i) => i !== index));
    setReviewImagePreviews(prev => prev.filter((_, i) => i !== index));
  };

  const uploadImages = async (files: File[]): Promise<string[]> => {
    const uploadedUrls: string[] = [];
    
    for (const file of files) {
      const formData = new FormData();
      formData.append('image', file);
      formData.append('type', 'feedback');
      
      try {
        const response = await fetch('/api/upload_image.php', {
          method: 'POST',
          credentials: 'include',
          body: formData
        });
        const data = await response.json();
        if (data.success && data.url) {
          uploadedUrls.push(data.url);
        }
      } catch (error) {
        console.error('Error uploading image:', error);
      }
    }
    
    return uploadedUrls;
  };

  const handleSubmitReview = async () => {
    if (!reviewingOrder) return;
    
    if (reviewRating === 0) {
      alert('Vui lòng chọn số sao đánh giá.');
      return;
    }
    
    if (!reviewContent.trim()) {
      alert('Vui lòng nhập nội dung đánh giá.');
      return;
    }

    try {
      setSubmittingReview(true);
      
      let imageUrls: string[] = [];
      if (reviewImages.length > 0) {
        imageUrls = await uploadImages(reviewImages);
      }
      
      // Gửi đánh giá
      const response = await reviewAPI.create({
        order_id: reviewingOrder.id,
        rating: reviewRating,
        content: reviewContent,
        images: imageUrls.length > 0 ? imageUrls : null
      });
      
      if (response.data.success) {
        alert('Đánh giá đã được gửi thành công!');
        handleCloseReviewModal();
        fetchOrders();
      } else {
        alert(response.data.message || 'Có lỗi xảy ra khi gửi đánh giá.');
      }
    } catch (error: any) {
      console.error('Error submitting review:', error);
      alert(error.response?.data?.message || 'Có lỗi xảy ra khi gửi đánh giá.');
    } finally {
      setSubmittingReview(false);
    }
  };

  const filteredOrders = filterStatus === 'all' 
    ? orders 
    : orders.filter(order => order.status === filterStatus);

  if (loading) {
    return (
      <div className="rentals-page">
        <div className="loading">Đang tải...</div>
      </div>
    );
  }

  return (
    <div className="rentals-page">
      <div className="rentals-container">
        <h1>Đơn Thuê Của Tôi</h1>

        {/* Filter */}
        <div className="rentals-filter">
          <button
            className={filterStatus === 'all' ? 'active' : ''}
            onClick={() => setFilterStatus('all')}
          >
            Tất cả ({orders.length})
          </button>
          <button
            className={filterStatus === 'pending' ? 'active' : ''}
            onClick={() => setFilterStatus('pending')}
          >
            Chờ xác nhận ({orders.filter(o => o.status === 'pending').length})
          </button>
          <button
            className={filterStatus === 'confirmed' ? 'active' : ''}
            onClick={() => setFilterStatus('confirmed')}
          >
            Đã xác nhận ({orders.filter(o => o.status === 'confirmed').length})
          </button>
          <button
            className={filterStatus === 'completed' ? 'active' : ''}
            onClick={() => setFilterStatus('completed')}
          >
            Hoàn thành ({orders.filter(o => o.status === 'completed').length})
          </button>
          <button
            className={filterStatus === 'cancelled' ? 'active' : ''}
            onClick={() => setFilterStatus('cancelled')}
          >
            Đã hủy ({orders.filter(o => o.status === 'cancelled').length})
          </button>
        </div>

        {/* Orders List */}
        {filteredOrders.length === 0 ? (
          <div className="no-orders">
            <p>Bạn chưa có đơn thuê nào.</p>
          </div>
        ) : (
          <div className="rentals-list">
            {filteredOrders.map((order) => (
              <div key={order.id} className="rental-card">
                <div className="rental-header">
                  <div className="rental-info">
                    {order.product_id ? (
                      <Link to={`/product/${order.product_id}`} style={{ textDecoration: 'none', color: 'inherit' }}>
                        <h3 style={{ cursor: 'pointer', color: '#007bff' }}>{order.product_name || 'Sản phẩm'}</h3>
                      </Link>
                    ) : (
                      <h3>{order.product_name || 'Sản phẩm'}</h3>
                    )}
                    <span className="rental-date">
                      Ngày đặt: {formatDate(order.created_at)}
                    </span>
                  </div>
                  <span
                    className="status-badge"
                    style={{ backgroundColor: getStatusColor(order.status) }}
                  >
                    {getStatusLabel(order.status)}
                  </span>
                </div>

                <div className="rental-details">
                  <div className="detail-row">
                    <span className="label">Khách hàng:</span>
                    <span className="value">{order.fullname}</span>
                  </div>
                  <div className="detail-row">
                    <span className="label">Địa chỉ:</span>
                    <span className="value">{order.address || 'Chưa có'}</span>
                  </div>
                  <div className="detail-row">
                    <span className="label">Ngày thuê:</span>
                    <span className="value">{formatDate(order.pickup_date)}</span>
                  </div>
                  {order.pickup_time && (
                    <div className="detail-row">
                      <span className="label">Giờ nhận hàng:</span>
                      <span className="value">{order.pickup_time}</span>
                    </div>
                  )}
                  <div className="detail-row">
                    <span className="label">Phương thức nhận hàng:</span>
                    <span className="value">{order.pickup_method || 'Chưa có'}</span>
                  </div>
                  <div className="detail-row">
                    <span className="label">Loại thuê:</span>
                    <span className="value">{getRentalTypeLabel(order.rental_type)}</span>
                  </div>
                  <div className="detail-row">
                    <span className="label">Phương thức thanh toán:</span>
                    <span className="value">{getPaymentMethodLabel(order.payment_method)}</span>
                  </div>
                </div>

                <div className="rental-summary">
                  <div className="summary-row">
                    <span>Cọc slot:</span>
                    <span>{formatCurrency(order.deposit || 0)}</span>
                  </div>
                  <div className="summary-row">
                    <span>Tiền thuê:</span>
                    <span>{formatCurrency(order.rental_fee || 0)}</span>
                  </div>
                  <div className="summary-row">
                    <span>GTD:</span>
                    <span>{formatCurrency(order.gtd || 0)}</span>
                  </div>
                  <div className="summary-row total">
                    <span>Tổng tiền:</span>
                    <span>{formatCurrency(order.total_amount || 0)}</span>
                  </div>
                  <div className="summary-row">
                    <span>Số tiền đã hoàn trả:</span>
                    <span style={{ color: '#28a745', fontWeight: 'bold' }}>
                      {formatCurrency(order.refund_amount || 0)}
                    </span>
                  </div>
                  {order.refund_amount > 0 && (
                    <div className="summary-row">
                      <span>Số tiền hoàn trả:</span>
                      <span style={{ color: '#17a2b8' }}>
                        {formatCurrency(order.refund_amount)}
                      </span>
                    </div>
                  )}
                </div>

                {/* Progress Timeline */}
                {order.status !== 'cancelled' && (
                  <div className="rental-progress">
                    <div className={`progress-step ${['pending', 'confirmed', 'delivered', 'completed'].includes(order.status) ? 'completed' : ''}`}>
                      <div className="step-number">1</div>
                      <div className="step-label">Chờ xác nhận</div>
                    </div>
                    <div className={`progress-line ${['confirmed', 'delivered', 'completed'].includes(order.status) ? 'completed' : ''}`}></div>
                    <div className={`progress-step ${['confirmed', 'delivered', 'completed'].includes(order.status) ? 'completed' : ''}`}>
                      <div className="step-number">2</div>
                      <div className="step-label">Đã xác nhận</div>
                    </div>
                    <div className={`progress-line ${['delivered', 'completed'].includes(order.status) ? 'completed' : ''}`}></div>
                    <div className={`progress-step ${['delivered', 'completed'].includes(order.status) ? 'completed' : ''}`}>
                      <div className="step-number">3</div>
                      <div className="step-label">Đã giao</div>
                    </div>
                    <div className={`progress-line ${order.status === 'completed' ? 'completed' : ''}`}></div>
                    <div className={`progress-step ${order.status === 'completed' ? 'completed' : ''}`}>
                      <div className="step-number">4</div>
                      <div className="step-label">Hoàn thành</div>
                    </div>
                  </div>
                )}

                {/* Action Buttons */}
                <div className="rental-actions">
                  {/* Cancel Button - Chỉ hiển thị khi đơn hàng chưa hoàn thành */}
                  {order.status !== 'cancelled' && order.status !== 'completed' && (
                    <button
                      className="cancel-order-btn"
                      onClick={() => handleCancelOrder(order.id)}
                      disabled={cancellingOrderId === order.id}
                    >
                      {cancellingOrderId === order.id ? 'Đang hủy...' : 'Hủy đơn hàng'}
                    </button>
                  )}
                  
                  {/* Review Button - Chỉ hiển thị khi đơn hàng đã hoàn thành */}
                  {order.status === 'completed' && order.product_id && (
                    <>
                      {order.has_review ? (
                        <span className="reviewed-badge">Đã đánh giá</span>
                      ) : (
                        <button
                          className="review-btn"
                          onClick={() => handleOpenReviewModal(order)}
                        >
                          Đánh giá sản phẩm
                        </button>
                      )}
                    </>
                  )}
                </div>
              </div>
            ))}
          </div>
        )}
      </div>

      {/* Review Modal */}
      {showReviewModal && reviewingOrder && (
        <div className="review-modal-overlay" onClick={handleCloseReviewModal}>
          <div className="review-modal" onClick={(e) => e.stopPropagation()}>
            <div className="review-modal-header">
              <h2>Đánh giá đơn hàng</h2>
              <button className="review-modal-close" onClick={handleCloseReviewModal}>
                ×
              </button>
            </div>
            
            <div className="review-modal-body">
              <div className="review-section">
                <label>Đánh giá sao:</label>
                <div className="star-rating">
                  {[1, 2, 3, 4, 5].map((star) => (
                    <button
                      key={star}
                      type="button"
                      className={`star-btn ${reviewRating >= star ? 'active' : ''}`}
                      onClick={() => setReviewRating(star)}
                    >
                      ★
                    </button>
                  ))}
                </div>
              </div>

              <div className="review-section">
                <label>Lời đánh giá:</label>
                <textarea
                  className="review-textarea"
                  placeholder="Chia sẻ trải nghiệm của bạn..."
                  value={reviewContent}
                  onChange={(e) => setReviewContent(e.target.value)}
                  rows={6}
                />
              </div>

              <div className="review-section">
                <label>Ảnh feedback (tùy chọn):</label>
                <div className="review-image-upload">
                  <input
                    ref={fileInputRef}
                    type="file"
                    multiple
                    accept="image/*"
                    onChange={handleImageSelect}
                    style={{ display: 'none' }}
                  />
                  <button
                    type="button"
                    className="choose-files-btn"
                    onClick={() => fileInputRef.current?.click()}
                  >
                    Chọn ảnh
                  </button>
                  <span className="file-chosen-text">
                    {reviewImages.length > 0 ? `${reviewImages.length} ảnh đã chọn` : 'Chưa chọn ảnh'}
                  </span>
                </div>
                <p className="image-hint">Có thể chọn nhiều ảnh</p>
                
                {reviewImagePreviews.length > 0 && (
                  <div className="review-image-previews">
                    {reviewImagePreviews.map((preview, index) => (
                      <div key={index} className="review-image-preview">
                        <img src={preview} alt={`Preview ${index + 1}`} />
                        <button
                          type="button"
                          className="remove-image-btn"
                          onClick={() => handleRemoveImage(index)}
                        >
                          ×
                        </button>
                      </div>
                    ))}
                  </div>
                )}
              </div>
            </div>

            <div className="review-modal-footer">
              <button
                className="review-cancel-btn"
                onClick={handleCloseReviewModal}
                disabled={submittingReview}
              >
                Hủy
              </button>
              <button
                className="review-submit-btn"
                onClick={handleSubmitReview}
                disabled={submittingReview || reviewRating === 0 || !reviewContent.trim()}
              >
                {submittingReview ? 'Đang gửi...' : 'Gửi đánh giá'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};

export default Rentals;

