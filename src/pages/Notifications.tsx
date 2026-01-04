import React, { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { notificationAPI } from '@/services/api';
import './Notifications.css';

interface Notification {
  id: number;
  type: 'order' | 'review' | 'balance';
  title: string;
  message: string;
  related_id: number;
  product_id?: number;
  is_read: boolean;
  created_at: string;
}

const Notifications: React.FC = () => {
  const [notifications, setNotifications] = useState<Notification[]>([]);
  const [loading, setLoading] = useState(true);
  const navigate = useNavigate();

  useEffect(() => {
    fetchNotifications();
  }, []);

  const fetchNotifications = async () => {
    try {
      setLoading(true);
      const response = await notificationAPI.getAll();
      if (response.data.success) {
        setNotifications(response.data.notifications || []);
      }
    } catch (error) {
      console.error('Error fetching notifications:', error);
    } finally {
      setLoading(false);
    }
  };

  const handleNotificationClick = async (notification: Notification) => {
    // Đánh dấu đã đọc
    if (!notification.is_read) {
      try {
        await notificationAPI.markAsRead(notification.id);
        setNotifications(prev => 
          prev.map(n => n.id === notification.id ? { ...n, is_read: true } : n)
        );
        // Trigger custom event để Header cập nhật số lượng
        window.dispatchEvent(new CustomEvent('notificationRead'));
      } catch (error) {
        console.error('Error marking notification as read:', error);
      }
    }
    
    // Điều hướng dựa trên loại thông báo
    // Kiểm tra nếu là thông báo về biến động số dư (dựa vào title hoặc type)
    if (notification.type === 'balance' || notification.title === 'Biến động số dư') {
      // Nếu là notification về biến động số dư, điều hướng đến trang số dư
      navigate('/balance');
    } else if (notification.type === 'review' && notification.related_id) {
      // Nếu là notification về review, related_id là product_id, điều hướng đến trang sản phẩm
      navigate(`/product/${notification.related_id}`);
    } else if (notification.type === 'order') {
      // Nếu là notification về order, điều hướng đến trang đơn thuê
      navigate('/rentals');
    }
  };

  const formatDate = (dateString: string) => {
    const date = new Date(dateString);
    return date.toLocaleDateString('vi-VN', {
      year: 'numeric',
      month: 'long',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    });
  };

  const getNotificationIcon = (type: string) => {
    switch (type) {
      case 'order':
        return '📦';
      case 'review':
        return '💬';
      case 'balance':
        return '💰';
      default:
        return 'ℹ';
    }
  };

  const getNotificationClass = (type: string, isRead: boolean) => {
    const baseClass = `notification-item notification-${type}`;
    return isRead ? baseClass : `${baseClass} notification-unread`;
  };

  if (loading) {
    return (
      <div className="notifications-page">
        <div className="loading">Đang tải thông báo...</div>
      </div>
    );
  }

  return (
    <div className="notifications-page">
      <div className="notifications-container">
        <h1>Thông Báo</h1>
        
        {notifications.length === 0 ? (
          <div className="no-notifications">
            <p>Bạn chưa có thông báo nào.</p>
          </div>
        ) : (
          <div className="notifications-list">
            {notifications.map((notification) => (
              <div
                key={notification.id}
                className={getNotificationClass(notification.type, notification.is_read)}
                onClick={() => handleNotificationClick(notification)}
                style={{ cursor: 'pointer' }}
              >
                <div className="notification-icon">
                  {getNotificationIcon(notification.type)}
                </div>
                {!notification.is_read && (
                  <span className="notification-dot"></span>
                )}
                <div className="notification-content">
                  <h3 className="notification-title">{notification.title}</h3>
                  <p className="notification-text">{notification.message}</p>
                  <span className="notification-date">
                    {formatDate(notification.created_at)}
                  </span>
                </div>
                {!notification.is_read && (
                  <div className="notification-badge">Mới</div>
                )}
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
};

export default Notifications;

