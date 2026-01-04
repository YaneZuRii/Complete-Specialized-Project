import React, { useState, useEffect } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import { orderAPI } from '@/services/api';
import { useAuthStore } from '@/services/store';
import './OrderDetail.css';

interface OrderDetail {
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
  confirmed_by?: string;
  user_avatar?: string;
}

const OrderDetail: React.FC = () => {
  const { id } = useParams<{ id: string }>();
  const navigate = useNavigate();
  const { user } = useAuthStore();
  const isStaff = user?.role === 'nhanvien' || user?.role === 'admin';
  const [order, setOrder] = useState<OrderDetail | null>(null);
  const [loading, setLoading] = useState(true);
  const [processing, setProcessing] = useState(false);

  useEffect(() => {
    if (id) {
      fetchOrderDetail(parseInt(id));
    }
  }, [id]);

  const fetchOrderDetail = async (orderId: number) => {
    try {
      setLoading(true);
      const response = await orderAPI.getById(orderId);
      if (response.data.success) {
        setOrder(response.data.order || response.data);
      }
    } catch (error) {
      console.error('Error fetching order detail:', error);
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

  const getStatusLabel = (status: string) => {
    switch (status) {
      case 'pending':
        return 'Chờ xác nhận';
      case 'confirmed':
        return 'Đã xác nhận';
      case 'shipped':
        return 'Đã giao hàng';
      case 'delivered':
        return 'Đã giao hàng';
      case 'completed':
        return 'Hoàn thành';
      case 'cancelled':
        return 'Đã hủy';
      default:
        return status;
    }
  };

  const handleConfirmOrder = async () => {
    if (!order || !window.confirm('Bạn có chắc chắn muốn xác nhận đơn hàng này?')) {
      return;
    }

    try {
      setProcessing(true);
      const response = await fetch('/api/api_order_action.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        credentials: 'include',
        body: JSON.stringify({
          action: 'confirm',
          order_id: order.id
        })
      });
      const data = await response.json();
      if (data.success) {
        alert('Đơn hàng đã được xác nhận thành công!');
        fetchOrderDetail(order.id);
      } else {
        alert(data.message || 'Có lỗi xảy ra khi xác nhận đơn hàng.');
      }
    } catch (error: any) {
      console.error('Error confirming order:', error);
      alert('Có lỗi xảy ra khi xác nhận đơn hàng.');
    } finally {
      setProcessing(false);
    }
  };

  const handleCancelOrder = async () => {
    if (!order || !window.confirm('Bạn có chắc chắn muốn hủy đơn hàng này? Hành động này không thể hoàn tác.')) {
      return;
    }

    try {
      setProcessing(true);
      const response = await fetch('/api/api_order_action.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        credentials: 'include',
        body: JSON.stringify({
          action: 'cancel',
          order_id: order.id
        })
      });
      const data = await response.json();
      if (data.success) {
        alert('Đơn hàng đã được hủy thành công!');
        fetchOrderDetail(order.id);
      } else {
        alert(data.message || 'Có lỗi xảy ra khi hủy đơn hàng.');
      }
    } catch (error: any) {
      console.error('Error cancelling order:', error);
      alert('Có lỗi xảy ra khi hủy đơn hàng.');
    } finally {
      setProcessing(false);
    }
  };

  const handleShippedOrder = async () => {
    if (!order || !window.confirm('Bạn có chắc chắn muốn đánh dấu đơn hàng này là đã giao hàng?')) {
      return;
    }

    try {
      setProcessing(true);
      const response = await fetch('/api/api_order_action.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        credentials: 'include',
        body: JSON.stringify({
          action: 'shipped',
          order_id: order.id
        })
      });
      const data = await response.json();
      if (data.success) {
        alert('Đơn hàng đã được đánh dấu là đã giao hàng!');
        fetchOrderDetail(order.id);
      } else {
        alert(data.message || 'Có lỗi xảy ra khi cập nhật trạng thái.');
      }
    } catch (error: any) {
      console.error('Error shipping order:', error);
      alert('Có lỗi xảy ra khi cập nhật trạng thái.');
    } finally {
      setProcessing(false);
    }
  };

  const handleCompleteOrder = async () => {
    if (!order || !window.confirm('Bạn có chắc chắn muốn hoàn thành đơn hàng này?')) {
      return;
    }

    try {
      setProcessing(true);
      const response = await fetch('/api/api_order_action.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        credentials: 'include',
        body: JSON.stringify({
          action: 'completed',
          order_id: order.id
        })
      });
      const data = await response.json();
      if (data.success) {
        alert('Đơn hàng đã được hoàn thành!');
        fetchOrderDetail(order.id);
      } else {
        alert(data.message || 'Có lỗi xảy ra khi hoàn thành đơn hàng.');
      }
    } catch (error: any) {
      console.error('Error completing order:', error);
      alert('Có lỗi xảy ra khi hoàn thành đơn hàng.');
    } finally {
      setProcessing(false);
    }
  };

  if (loading) {
    return (
      <div className="order-detail-page">
        <div className="loading">Đang tải...</div>
      </div>
    );
  }

  if (!order) {
    return (
      <div className="order-detail-page">
        <div className="error">Không tìm thấy đơn hàng</div>
      </div>
    );
  }

  return (
    <div className="order-detail-page">
      <div className="order-detail-container">
        <div className="order-detail-header">
          <button className="back-btn" onClick={() => navigate('/orders')}>
            ← Quay lại
          </button>
        </div>

        <div className="order-detail-content">
          <div className="customer-section">
            <div className="customer-avatar">
              <img
                src={
                  order.user_avatar 
                    ? (order.user_avatar.startsWith('http') ? order.user_avatar : `/api/${order.user_avatar}`)
                    : '/default-avatar.png'
                }
                alt={order.fullname}
                onError={(e) => {
                  (e.target as HTMLImageElement).src = '/default-avatar.png';
                }}
              />
            </div>
            <h2>{order.product_name || 'Sản phẩm'}</h2>
            <div className="customer-info">
              <div className="info-item">
                <span className="label">Tên khách hàng:</span>
                <span className="value">{order.fullname}</span>
              </div>
              <div className="info-item">
                <span className="label">Địa chỉ:</span>
                <span className="value">{order.address || 'Chưa có'}</span>
              </div>
              <div className="info-item">
                <span className="label">Số điện thoại:</span>
                <span className="value">{order.phone}</span>
              </div>
            </div>
          </div>

          <div className="order-info-section">
            <div className="payment-info">
              <h3>Thanh toán:</h3>
              <div className="payment-row">
                <span>Cọc:</span>
                <span>{formatCurrency(order.deposit || 0)}</span>
              </div>
              <div className="payment-row">
                <span>Tiền phải thanh toán:</span>
                <span>{formatCurrency(order.total_amount || 0)}</span>
              </div>
              <div className="payment-row">
                <span>Tiền phải trả còn lại:</span>
                <span>{formatCurrency((order.total_amount || 0) - (order.current_payment || 0))}</span>
              </div>
              {order.refund_amount > 0 && (
                <div className="payment-row">
                  <span>Số tiền hoàn trả:</span>
                  <span style={{ color: '#17a2b8' }}>{formatCurrency(order.refund_amount)}</span>
                </div>
              )}
            </div>

            <div className="order-details">
              <div className="detail-item">
                <span className="label">Ngày thuê:</span>
                <span className="value">{formatDate(order.pickup_date)}</span>
              </div>
              <div className="detail-item">
                <span className="label">Hình thức giao:</span>
                <span className="value">{order.pickup_method || 'Chưa có'}</span>
              </div>
              {order.pickup_time && (
                <div className="detail-item">
                  <span className="label">Thời gian hẹn:</span>
                  <span className="value">{order.pickup_time}</span>
                </div>
              )}
            </div>
          </div>
        </div>

        <div className="order-progress-section">
          <h3>Tiến trình đơn hàng</h3>
          <div className="progress-timeline">
            <div className={`timeline-step ${['pending', 'confirmed', 'delivered', 'completed'].includes(order.status) ? 'completed' : ''}`}>
              <div className="step-circle">1</div>
              <div className="step-content">
                <div className="step-title">Chờ xác nhận</div>
                <div className="step-description">Đơn hàng đang chờ xác nhận</div>
              </div>
            </div>
            <div className={`timeline-line ${['confirmed', 'delivered', 'completed'].includes(order.status) ? 'completed' : ''}`}></div>
            <div className={`timeline-step ${['confirmed', 'delivered', 'completed'].includes(order.status) ? 'completed' : ''}`}>
              <div className="step-circle">2</div>
              <div className="step-content">
                <div className="step-title">Đã xác nhận</div>
                <div className="step-description">Đơn hàng đã được xác nhận</div>
              </div>
            </div>
            <div className={`timeline-line ${['shipped', 'delivered', 'completed'].includes(order.status) ? 'completed' : ''}`}></div>
            <div className={`timeline-step ${['shipped', 'delivered', 'completed'].includes(order.status) ? 'completed' : ''}`}>
              <div className="step-circle">3</div>
              <div className="step-content">
                <div className="step-title">Đã giao hàng</div>
                <div className="step-description">Đơn hàng đã được giao</div>
              </div>
            </div>
            <div className={`timeline-line ${order.status === 'completed' ? 'completed' : ''}`}></div>
            <div className={`timeline-step ${order.status === 'completed' ? 'completed' : ''}`}>
              <div className="step-circle">4</div>
              <div className="step-content">
                <div className="step-title">Hoàn thành</div>
                <div className="step-description">Đơn hàng đã hoàn thành</div>
              </div>
            </div>
          </div>
        </div>

        {isStaff && order.status !== 'completed' && order.status !== 'cancelled' && (
          <div className="order-actions">
            {order.status === 'pending' && (
              <>
                <button
                  className="confirm-btn"
                  onClick={handleConfirmOrder}
                  disabled={processing}
                >
                  {processing ? 'Đang xử lý...' : 'Xác nhận đơn hàng'}
                </button>
                <button
                  className="cancel-btn"
                  onClick={handleCancelOrder}
                  disabled={processing}
                >
                  {processing ? 'Đang xử lý...' : 'Hủy đơn hàng'}
                </button>
              </>
            )}
            {order.status === 'confirmed' && (
              <button
                className="shipped-btn"
                onClick={handleShippedOrder}
                disabled={processing}
              >
                {processing ? 'Đang xử lý...' : 'Đánh dấu đã giao hàng'}
              </button>
            )}
            {order.status === 'shipped' && (
              <button
                className="complete-btn"
                onClick={handleCompleteOrder}
                disabled={processing}
              >
                {processing ? 'Đang xử lý...' : 'Hoàn thành đơn hàng'}
              </button>
            )}
          </div>
        )}

        <div className="order-footer">
          <div className="footer-left">
            Mã đơn hàng: {order.id}
          </div>
          <div className="footer-right">
            {getStatusLabel(order.status)}
          </div>
        </div>
      </div>
    </div>
  );
};

export default OrderDetail;

