import React, { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { orderAPI } from '@/services/api';
import './Orders.css';

interface Order {
  id: number;
  product_id?: number;
  product_name?: string;
  fullname?: string;
  phone?: string;
  email?: string;
  address?: string;
  total_amount?: number;
  status: string;
  created_at: string;
  confirmed_by?: string;
  user_id?: number;
}

const Orders: React.FC = () => {
  const navigate = useNavigate();
  const [orders, setOrders] = useState<Order[]>([]);
  const [loading, setLoading] = useState(true);
  const [filterStatus, setFilterStatus] = useState<string>('all');
  const [stats, setStats] = useState({
    pending: 0,
    confirmed: 0,
    delivered: 0,
    completed: 0,
    cancelled: 0,
  });

  useEffect(() => {
    fetchOrders();
  }, []);

  const fetchOrders = async () => {
    try {
      setLoading(true);
      const response = await orderAPI.getAll(1);
      console.log('Orders API response:', response.data);
      
      if (response.data.success) {
        const ordersData = response.data.orders || response.data.data || [];
        console.log('Orders data:', ordersData);
        setOrders(ordersData);
        
        const counts = {
          pending: ordersData.filter((o: Order) => o.status === 'pending').length,
          confirmed: ordersData.filter((o: Order) => o.status === 'confirmed').length,
          delivered: ordersData.filter((o: Order) => o.status === 'delivered').length,
          completed: ordersData.filter((o: Order) => o.status === 'completed').length,
          cancelled: ordersData.filter((o: Order) => o.status === 'cancelled').length,
        };
        setStats(counts);
      } else {
        console.error('API returned success=false:', response.data);
      }
    } catch (error: any) {
      console.error('Error fetching orders:', error);
      if (error.response) {
        console.error('Error response:', error.response.data);
        console.error('Error status:', error.response.status);
      }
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

  const formatDateTime = (dateString: string) => {
    const date = new Date(dateString);
    return date.toLocaleDateString('vi-VN', {
      year: 'numeric',
      month: '2-digit',
      day: '2-digit',
      hour: '2-digit',
      minute: '2-digit',
    });
  };

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'pending':
        return '#ffc107';
      case 'confirmed':
        return '#28a745';
      case 'delivered':
        return '#17a2b8';
      case 'completed':
        return '#007bff';
      case 'cancelled':
        return '#dc3545';
      default:
        return '#6c757d';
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

  const filteredOrders = filterStatus === 'all' 
    ? orders 
    : orders.filter(order => order.status === filterStatus);

  if (loading) {
    return (
      <div className="orders-page">
        <div className="loading">Đang tải...</div>
      </div>
    );
  }

  return (
    <div className="orders-page">
      <div className="orders-container">
        <h1>Danh sách đơn hàng</h1>

        <div className="orders-stats">
          <div className="stat-item" style={{ color: '#ffc107' }}>
            Chờ xác nhận: <strong>{stats.pending}</strong>
          </div>
          <div className="stat-item" style={{ color: '#28a745' }}>
            Đã xác nhận: <strong>{stats.confirmed}</strong>
          </div>
          <div className="stat-item" style={{ color: '#17a2b8' }}>
            Đã giao: <strong>{stats.delivered}</strong>
          </div>
          <div className="stat-item" style={{ color: '#007bff' }}>
            Hoàn thành: <strong>{stats.completed}</strong>
          </div>
          <div className="stat-item" style={{ color: '#dc3545' }}>
            Đã hủy: <strong>{stats.cancelled}</strong>
          </div>
        </div>

        {filteredOrders.length === 0 ? (
          <div className="no-orders">
            <p>Chưa có đơn hàng nào.</p>
          </div>
        ) : (
          <div className="orders-list">
            {filteredOrders.map((order) => (
              <div key={order.id} className="order-card">
                <div className="order-header">
                  <h3>{order.product_name || 'Sản phẩm'}</h3>
                  <span
                    className="status-badge"
                    style={{ backgroundColor: getStatusColor(order.status) }}
                  >
                    {getStatusLabel(order.status)}
                  </span>
                </div>
                <div className="order-info">
                  <div className="info-row">
                    <span className="label">Khách hàng:</span>
                    <span className="value">{order.fullname || 'Chưa có'}</span>
                  </div>
                  <div className="info-row">
                    <span className="label">Tổng tiền:</span>
                    <span className="value">{formatCurrency(order.total_amount || 0)}</span>
                  </div>
                  <div className="info-row">
                    <span className="label">Ngày đặt:</span>
                    <span className="value">{formatDateTime(order.created_at)}</span>
                  </div>
                  {order.confirmed_by && (
                    <div className="info-row">
                      <span className="label">Xác nhận bởi:</span>
                      <span className="value">{order.confirmed_by}</span>
                    </div>
                  )}
                </div>
                <button
                  className="view-details-btn"
                  onClick={() => navigate(`/order/${order.id}`)}
                >
                  Xem chi tiết
                </button>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
};

export default Orders;

