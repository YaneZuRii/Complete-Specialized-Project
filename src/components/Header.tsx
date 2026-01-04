import React, { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import { useAuthStore } from '@/services/store';
import { workTimeAPI, staffAPI, userAPI, userRentalAPI, orderAPI, notificationAPI } from '@/services/api';
import './Header.css';

export const Header: React.FC = () => {
  const { user, isAuthenticated, logout, setUser } = useAuthStore();
  const isStaff = user?.role === 'nhanvien' || user?.role === 'admin';
  const [showWorkModal, setShowWorkModal] = useState(false);
  const [isWorking, setIsWorking] = useState(false);
  const [currentSessionId, setCurrentSessionId] = useState<number | null>(null);
  const [startTime, setStartTime] = useState<Date | null>(null);
  const [elapsedTime, setElapsedTime] = useState(0);
  const [completedOrders, setCompletedOrders] = useState(0);
  const [todayWorkTime, setTodayWorkTime] = useState('00:00:00');
  const [workHistory, setWorkHistory] = useState<any[]>([]);
  const [pendingRentalsCount, setPendingRentalsCount] = useState(0);
  const [confirmedRentalsCount, setConfirmedRentalsCount] = useState(0);
  const [pendingOrdersCount, setPendingOrdersCount] = useState(0);
  const [unreadNotificationsCount, setUnreadNotificationsCount] = useState(0);

  useEffect(() => {
    if (showWorkModal && isStaff) {
      fetchUserProfile();
      fetchWorkData();
      checkActiveSession();
    }
  }, [showWorkModal, isStaff]);

  useEffect(() => {
    if (isAuthenticated && !isStaff) {
      fetchPendingRentalsCount();
      fetchConfirmedRentalsCount();
      fetchUnreadNotificationsCount();
      const interval = setInterval(() => {
        fetchPendingRentalsCount();
        fetchConfirmedRentalsCount();
        fetchUnreadNotificationsCount();
      }, 30000);
      
      const handleNotificationRead = () => {
        fetchUnreadNotificationsCount();
      };
      window.addEventListener('notificationRead', handleNotificationRead);
      
      return () => {
        clearInterval(interval);
        window.removeEventListener('notificationRead', handleNotificationRead);
      };
    }
  }, [isAuthenticated, isStaff]);

  useEffect(() => {
    if (isAuthenticated && isStaff) {
      fetchPendingOrdersCount();
      const interval = setInterval(() => {
        fetchPendingOrdersCount();
      }, 30000);
      return () => clearInterval(interval);
    }
  }, [isAuthenticated, isStaff]);

  const fetchPendingRentalsCount = async () => {
    try {
      const response = await userRentalAPI.getPendingCount();
      if (response.data.success) {
        setPendingRentalsCount(response.data.count || 0);
      }
    } catch (error) {
      console.error('Error fetching pending rentals count:', error);
    }
  };

  const fetchConfirmedRentalsCount = async () => {
    try {
      const response = await userRentalAPI.getConfirmedCount();
      if (response.data.success) {
        setConfirmedRentalsCount(response.data.count || 0);
      }
    } catch (error) {
      console.error('Error fetching confirmed rentals count:', error);
    }
  };

  const fetchPendingOrdersCount = async () => {
    try {
      const response = await orderAPI.getPendingCount();
      if (response.data.success) {
        setPendingOrdersCount(response.data.pending_count || 0);
      }
    } catch (error) {
      console.error('Error fetching pending orders count:', error);
    }
  };

  const fetchUnreadNotificationsCount = async () => {
    try {
      const response = await notificationAPI.getUnreadCount();
      if (response.data.success) {
        setUnreadNotificationsCount(response.data.unread_count || 0);
      }
    } catch (error) {
      console.error('Error fetching unread notifications count:', error);
    }
  };

  const fetchUserProfile = async () => {
    try {
      const response = await userAPI.getProfile();
      if (response.data.success && response.data.user) {
        const updatedUser = {
          ...user,
          ...response.data.user,
          avatar: response.data.user.avatar || user?.avatar
        };
        setUser(updatedUser);
      }
    } catch (err) {
      console.error('Error fetching user profile:', err);
    }
  };

  useEffect(() => {
    let interval: NodeJS.Timeout;
    if (isWorking && startTime) {
      const now = new Date();
      const diff = Math.floor((now.getTime() - startTime.getTime()) / 1000);
      setElapsedTime(diff);
      
      interval = setInterval(() => {
        const now = new Date();
        const diff = Math.floor((now.getTime() - startTime.getTime()) / 1000);
        setElapsedTime(diff);
      }, 1000);
    } else {
      setElapsedTime(0);
    }
    return () => {
      if (interval) clearInterval(interval);
    };
  }, [isWorking, startTime]);

  const fetchWorkData = async () => {
    try {
      const today = new Date().toISOString().split('T')[0];
      const [workTimeRes, ordersRes, historyRes] = await Promise.all([
        workTimeAPI.getTodayWorkTime(today),
        staffAPI.getCompletedOrdersCount(),
        workTimeAPI.getHistory()
      ]);
      
      if (workTimeRes.data.success) {
        setTodayWorkTime(workTimeRes.data.total_time || '00:00:00');
      }
      
      if (ordersRes.data.success) {
        setCompletedOrders(ordersRes.data.count || 0);
      }
      
      if (historyRes.data.success) {
        setWorkHistory(historyRes.data.sessions || []);
      }
    } catch (err) {
      console.error('Error fetching work data:', err);
    }
  };

  const checkActiveSession = async () => {
    try {
      const response = await workTimeAPI.getActiveSession();
      if (response.data.success && response.data.session) {
        const startTimeStr = response.data.session.start_time;
        let sessionStartTime: Date;
        
        if (startTimeStr.match(/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/)) {
          const [datePart, timePart] = startTimeStr.split(' ');
          const [year, month, day] = datePart.split('-').map(Number);
          const [hours, minutes, seconds] = timePart.split(':').map(Number);
          sessionStartTime = new Date(year, month - 1, day, hours, minutes, seconds || 0);
        } else {
          sessionStartTime = new Date(startTimeStr);
        }
        
        setIsWorking(true);
        setCurrentSessionId(response.data.session.id);
        setStartTime(sessionStartTime);
        const now = new Date();
        const diff = Math.floor((now.getTime() - sessionStartTime.getTime()) / 1000);
        setElapsedTime(Math.max(0, diff)); // Đảm bảo không âm
      } else {
        setIsWorking(false);
        setCurrentSessionId(null);
        setStartTime(null);
        setElapsedTime(0);
      }
    } catch (err) {
      console.error('Error checking active session:', err);
      setIsWorking(false);
      setCurrentSessionId(null);
      setStartTime(null);
      setElapsedTime(0);
    }
  };

  const handleStartWork = async () => {
    try {
      const response = await workTimeAPI.startWork();
      if (response.data.success) {
        setIsWorking(true);
        setCurrentSessionId(response.data.session_id);
        setStartTime(new Date());
        fetchWorkData();
      }
    } catch (err: any) {
      alert(err.response?.data?.message || 'Lỗi bắt đầu làm việc');
    }
  };

  const handleEndWork = async () => {
    if (!currentSessionId) return;
    
    try {
      const response = await workTimeAPI.endWork(currentSessionId);
      if (response.data.success) {
        setIsWorking(false);
        setCurrentSessionId(null);
        setStartTime(null);
        setElapsedTime(0);
        fetchWorkData();
      }
    } catch (err: any) {
      alert(err.response?.data?.message || 'Lỗi kết thúc làm việc');
    }
  };

  const formatTime = (seconds: number) => {
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    const secs = seconds % 60;
    return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
  };

  const handleLogout = () => {
    logout();
    window.location.href = '/';
  };

  return (
    <header className="header">
      <div className="header-container">
        <div className="logo">
          <Link to="/">乙uRii Shop</Link>
        </div>

        <nav className="nav">
          {isStaff ? (
            <>
              <Link to="/products">Sản phẩm</Link>
              <Link to="/orders" style={{ position: 'relative' }}>
                Đơn hàng
                {pendingOrdersCount > 0 && (
                  <span style={{
                    position: 'absolute',
                    top: '-8px',
                    right: '-8px',
                    background: '#dc3545',
                    color: 'white',
                    borderRadius: '50%',
                    width: '20px',
                    height: '20px',
                    fontSize: '12px',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    fontWeight: 'bold'
                  }}>
                    {pendingOrdersCount}
                  </span>
                )}
              </Link>
              <Link to="/cskh">CSKH</Link>
              <Link to="/activities">Hoạt động</Link>
              <Link to="/messages">Chat</Link>
            </>
          ) : (
            <>
              <Link to="/">Trang chủ</Link>
              <Link to="/products">Sản phẩm cho thuê</Link>
              {isAuthenticated && (
                <>
                  <Link to="/rentals" style={{ position: 'relative' }}>
                    Đơn thuê của tôi
                    {(pendingRentalsCount > 0 || confirmedRentalsCount > 0) && (
                      <span style={{
                        position: 'absolute',
                        top: '-8px',
                        right: '-8px',
                        background: '#dc3545',
                        color: 'white',
                        borderRadius: '50%',
                        width: '20px',
                        height: '20px',
                        fontSize: '12px',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        fontWeight: 'bold'
                      }}>
                        {pendingRentalsCount + confirmedRentalsCount}
                      </span>
                    )}
                  </Link>
                  <Link to="/notifications" style={{ position: 'relative' }}>
                    Thông báo
                    {unreadNotificationsCount > 0 && (
                      <span
                        style={{
                          position: 'absolute',
                          top: '-5px',
                          right: '-8px',
                          width: '8px',
                          height: '8px',
                          backgroundColor: '#dc3545',
                          borderRadius: '50%',
                          display: 'inline-block'
                        }}
                      />
                    )}
                  </Link>
                  <Link to="/balance">Số dư</Link>
                </>
              )}
              <Link to="/rules">Quy định</Link>
            </>
          )}
        </nav>

        <div className="user-section">
          {isAuthenticated && user ? (
            <>
              {!isStaff && (
                <Link to="/messages" className="messages-link">
                  <i className="fas fa-envelope"></i> Nhắn tin
                </Link>
              )}
              {isStaff ? (
                <div className="avatar-wrapper">
                  <img 
                    src={
                      user.avatar 
                        ? (user.avatar.startsWith('http') ? user.avatar : `/php/${user.avatar}`)
                        : '/default-avatar.png'
                    } 
                    alt={user.fullname}
                    className="avatar"
                    onClick={() => setShowWorkModal(true)}
                    style={{ cursor: 'pointer' }}
                  />
                  {showWorkModal && (
                    <StaffWorkModal
                      user={user}
                      isWorking={isWorking}
                      elapsedTime={elapsedTime}
                      completedOrders={completedOrders}
                      todayWorkTime={todayWorkTime}
                      workHistory={workHistory}
                      onStartWork={handleStartWork}
                      onEndWork={handleEndWork}
                      onClose={() => setShowWorkModal(false)}
                      onAvatarUpdate={fetchUserProfile}
                    />
                  )}
                </div>
              ) : (
                <Link to="/account" className="account-link">
                  <img 
                    src={
                      user.avatar 
                        ? (user.avatar.startsWith('http') ? user.avatar : `/php/${user.avatar}`)
                        : '/default-avatar.png'
                    } 
                    alt={user.fullname}
                    className="avatar"
                  />
                </Link>
              )}
              <button onClick={handleLogout} className="logout-btn">
                Đăng xuất
              </button>
            </>
          ) : (
            <>
              <Link to="/login" className="login-btn">Đăng nhập</Link>
              <Link to="/register" className="register-btn">Đăng ký</Link>
            </>
          )}
        </div>
      </div>
    </header>
  );
};

const StaffWorkModal: React.FC<{
  user: any;
  isWorking: boolean;
  elapsedTime: number;
  completedOrders: number;
  todayWorkTime: string;
  workHistory: any[];
  onStartWork: () => void;
  onEndWork: () => void;
  onClose: () => void;
  onAvatarUpdate: () => void;
}> = ({ user, isWorking, elapsedTime, completedOrders, todayWorkTime, workHistory, onStartWork, onEndWork, onClose, onAvatarUpdate }) => {
  const fileInputRef = React.useRef<HTMLInputElement>(null);
  const [uploading, setUploading] = React.useState(false);
  const [currentAvatar, setCurrentAvatar] = React.useState(user?.avatar);
  const [avatarTimestamp, setAvatarTimestamp] = React.useState(Date.now());
  
  React.useEffect(() => {
    if (user?.avatar) {
      setCurrentAvatar(user.avatar);
    }
  }, [user?.avatar]);

  const handleAvatarClick = () => {
    fileInputRef.current?.click();
  };

  const handleFileChange = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;

    if (!file.type.startsWith('image/')) {
      alert('Vui lòng chọn file ảnh');
      return;
    }

    if (file.size > 5 * 1024 * 1024) {
      alert('Kích thước file không được vượt quá 5MB');
      return;
    }

    setUploading(true);
    try {
      const response = await userAPI.uploadAvatar(file);
      if (response.data.success) {
        const newAvatarPath = response.data.avatar_path;
        setCurrentAvatar(newAvatarPath);
        setAvatarTimestamp(Date.now());
        await onAvatarUpdate();
        alert('Cập nhật avatar thành công');
      } else {
        alert(response.data.message || 'Lỗi cập nhật avatar');
      }
    } catch (err: any) {
      console.error('Upload error:', err);
      alert(err.response?.data?.message || 'Lỗi cập nhật avatar');
    } finally {
      setUploading(false);
      if (fileInputRef.current) {
        fileInputRef.current.value = '';
      }
    }
  };
  const formatTime = (seconds: number) => {
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    const secs = seconds % 60;
    return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
  };

  const formatDateTime = (dateStr: string) => {
    if (!dateStr) return '';
    
    
    let date: Date;
    
    if (dateStr.match(/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/)) {

      const [datePart, timePart] = dateStr.split(' ');
      const [year, month, day] = datePart.split('-').map(Number);
      const [hours, minutes, seconds] = timePart.split(':').map(Number);
      date = new Date(year, month - 1, day, hours, minutes, seconds || 0);
    } else if (dateStr.includes('T') || dateStr.includes('Z') || dateStr.includes('+') || dateStr.includes('-', 10)) {
      date = new Date(dateStr);
    } else {
      const parts = dateStr.split(' ');
      if (parts.length >= 2) {
        const [datePart, timePart] = parts;
        const dateParts = datePart.split(/[-\/]/);
        const timeParts = timePart.split(':');
        if (dateParts.length === 3 && timeParts.length >= 2) {
          const year = parseInt(dateParts[0]);
          const month = parseInt(dateParts[1]) - 1;
          const day = parseInt(dateParts[2]);
          const hours = parseInt(timeParts[0]);
          const minutes = parseInt(timeParts[1]);
          const seconds = timeParts[2] ? parseInt(timeParts[2]) : 0;
          date = new Date(year, month, day, hours, minutes, seconds);
        } else {
          date = new Date(dateStr);
        }
      } else {
        date = new Date(dateStr);
      }
    }
    
    if (isNaN(date.getTime())) return dateStr;
    
    const day = String(date.getDate()).padStart(2, '0');
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const year = date.getFullYear();
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    const seconds = String(date.getSeconds()).padStart(2, '0');
    
    return `${day}/${month}/${year} ${hours}:${minutes}:${seconds}`;
  };

  const calculateDuration = (start: string, end: string) => {
    const startTime = new Date(start).getTime();
    const endTime = new Date(end).getTime();
    const diff = Math.floor((endTime - startTime) / 1000);
    return formatTime(diff);
  };

  return (
    <div className="work-modal-overlay" onClick={onClose}>
      <div className="work-modal" onClick={(e) => e.stopPropagation()}>
        <div className="work-modal-header">
          <h2>Quản lý giờ làm</h2>
          <button className="close-btn" onClick={onClose}>×</button>
        </div>
        
        <div className="work-modal-content">
          <div className="work-left">
            <div className="work-avatar-section">
              <div className="avatar-wrapper-relative">
                <img 
                  src={
                    currentAvatar 
                      ? (currentAvatar.startsWith('http') ? currentAvatar : `/php/${currentAvatar}?t=${avatarTimestamp}`)
                      : '/default-avatar.png'
                  } 
                  alt={user.fullname}
                  className="work-avatar"
                  onError={(e) => {
                    const target = e.target as HTMLImageElement;
                    if (target.src !== '/default-avatar.png') {
                      target.src = '/default-avatar.png';
                    }
                  }}
                />
                {uploading && <div className="avatar-upload-overlay">Đang tải...</div>}
              </div>
              <h3>{user.fullname}</h3>
              <input
                type="file"
                ref={fileInputRef}
                accept="image/*"
                style={{ display: 'none' }}
                onChange={handleFileChange}
              />
              <button 
                className="update-avatar-btn"
                onClick={handleAvatarClick}
                disabled={uploading}
              >
                Cập nhật avatar
              </button>
            </div>
            
            <div className="work-stats">
              <div className="work-stat-item">
                <span className="stat-label">Số đơn hàng:</span>
                <span className="stat-value">{completedOrders}</span>
              </div>
              <div className="work-stat-item">
                <span className="stat-label">Tổng giờ làm ngày:</span>
                <span className="stat-value">{todayWorkTime}</span>
              </div>
            </div>
          </div>

          <div className="work-right">
            <div className="work-controls">
              <button 
                className={`work-btn start-btn ${isWorking ? 'disabled' : ''}`}
                onClick={onStartWork}
                disabled={isWorking}
              >
                Bắt đầu làm
              </button>
              <button 
                className={`work-btn end-btn ${!isWorking ? 'disabled' : ''}`}
                onClick={onEndWork}
                disabled={!isWorking}
              >
                Kết thúc làm
              </button>
            </div>

            {isWorking && (
              <div className="work-timer">
                <div className="timer-display">{formatTime(elapsedTime)}</div>
                <div className="timer-label">Đang làm việc</div>
              </div>
            )}
          </div>
        </div>

        <div className="work-history-section">
          <h3>Lịch sử giờ làm</h3>
          <div className="work-history-table">
            <table>
              <thead>
                <tr>
                  <th>Giờ làm</th>
                  <th>Thời gian bắt đầu</th>
                  <th>Thời gian kết thúc</th>
                </tr>
              </thead>
              <tbody>
                {workHistory.length > 0 ? (
                  workHistory.map((session) => (
                    <tr key={session.id}>
                      <td>{session.duration || (session.end_time ? calculateDuration(session.start_time, session.end_time) : 'Đang làm...')}</td>
                      <td>{formatDateTime(session.start_time)}</td>
                      <td>{session.end_time ? formatDateTime(session.end_time) : 'Đang làm...'}</td>
                    </tr>
                  ))
                ) : (
                  <tr>
                    <td colSpan={3} style={{ textAlign: 'center' }}>Chưa có lịch sử</td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  );
};

export default Header;
