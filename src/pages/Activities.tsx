import React, { useState, useEffect } from 'react';
import { activityAPI } from '@/services/api';
import { workTimeAPI } from '@/services/api';
import { useAuthStore } from '@/services/store';
import './Activities.css';

interface Activity {
  id: number;
  user_id: number;
  action_type: string;
  action_description: string;
  related_id: number | null;
  related_type: string | null;
  created_at: string;
  user_name: string;
  user_avatar: string | null;
}

interface GroupedActivity {
  date: string;
  activities: Activity[];
  totalWorkTime: string;
}

const Activities: React.FC = () => {
  const { user } = useAuthStore();
  const [activities, setActivities] = useState<Activity[]>([]);
  const [groupedActivities, setGroupedActivities] = useState<GroupedActivity[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    fetchActivities();
  }, []);

  useEffect(() => {
    if (activities.length > 0) {
      groupActivitiesByDate();
    }
  }, [activities]);

  const fetchActivities = async () => {
    try {
      setLoading(true);
      const response = await activityAPI.getAll();
      if (response.data.success) {
        setActivities(response.data.activities || []);
      }
    } catch (error) {
      console.error('Error fetching activities:', error);
    } finally {
      setLoading(false);
    }
  };

  const groupActivitiesByDate = async () => {
    const grouped: { [key: string]: Activity[] } = {};
    
    activities.forEach((activity) => {
      const date = new Date(activity.created_at).toLocaleDateString('vi-VN', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
      });
      if (!grouped[date]) {
        grouped[date] = [];
      }
      grouped[date].push(activity);
    });

    const groupedArray: GroupedActivity[] = [];
    
    for (const [date, acts] of Object.entries(grouped)) {
      // Tính tổng thời gian làm việc cho ngày đó
      const dateParts = date.split('/');
      const sqlDate = `${dateParts[2]}-${dateParts[1]}-${dateParts[0]}`;
      
      let totalWorkTime = '00 : 00 : 00';
      try {
        const workTimeResponse = await workTimeAPI.getTodayWorkTime(sqlDate);
        if (workTimeResponse.data.success) {
          totalWorkTime = workTimeResponse.data.total_time || '00 : 00 : 00';
        }
      } catch (error) {
        console.error('Error fetching work time:', error);
      }

      groupedArray.push({
        date,
        activities: acts.sort((a, b) => 
          new Date(b.created_at).getTime() - new Date(a.created_at).getTime()
        ),
        totalWorkTime,
      });
    }

    // Sắp xếp theo ngày mới nhất
    groupedArray.sort((a, b) => {
      const dateA = new Date(a.date.split('/').reverse().join('-'));
      const dateB = new Date(b.date.split('/').reverse().join('-'));
      return dateB.getTime() - dateA.getTime();
    });

    setGroupedActivities(groupedArray);
  };

  const getActivityIcon = (actionType: string) => {
    const type = actionType.toLowerCase();
    if (type.includes('login') || type.includes('đăng nhập')) {
      return '🟢'; // Green square
    } else if (type.includes('logout') || type.includes('đăng xuất')) {
      return '🔴'; // Red square
    } else if (type.includes('delete') || type.includes('xóa') || type === 'delete_product') {
      return '🗑️'; // Trash can
    } else if (type.includes('create') || type.includes('thêm') || type === 'create_product') {
      return '➕'; // Plus sign
    } else if (type.includes('update') || type.includes('sửa') || type.includes('cập nhật') || type === 'update_product') {
      return '✏️'; // Pencil
    } else if (type.includes('complete') || type.includes('hoàn thành')) {
      return '✓'; // Checkmark
    } else if (type.includes('message') || type.includes('tin nhắn') || type === 'send_message') {
      return '💬'; // Message bubble
    } else if (type.includes('review') || type.includes('đánh giá') || type === 'reply_review') {
      return '⭐'; // Star
    }
    return '⚪'; // Default
  };

  const getActivityColor = (actionType: string) => {
    const type = actionType.toLowerCase();
    if (type.includes('login') || type.includes('đăng nhập')) {
      return '#28a745'; // Green
    } else if (type.includes('logout') || type.includes('đăng xuất')) {
      return '#dc3545'; // Red
    } else if (type.includes('delete') || type.includes('xóa') || type === 'delete_product') {
      return '#dc3545'; // Red
    } else if (type.includes('create') || type.includes('thêm') || type === 'create_product') {
      return '#17a2b8'; // Blue
    } else if (type.includes('update') || type.includes('sửa') || type.includes('cập nhật') || type === 'update_product') {
      return '#ffc107'; // Yellow
    } else if (type.includes('complete') || type.includes('hoàn thành')) {
      return '#000000'; // Black
    } else if (type.includes('message') || type.includes('tin nhắn') || type === 'send_message') {
      return '#007bff'; // Blue
    } else if (type.includes('review') || type.includes('đánh giá') || type === 'reply_review') {
      return '#ff9800'; // Orange
    }
    return '#6c757d'; // Gray
  };

  const formatTime = (dateString: string) => {
    const date = new Date(dateString);
    return date.toLocaleTimeString('vi-VN', {
      hour: '2-digit',
      minute: '2-digit',
    });
  };

  if (loading) {
    return (
      <div className="activities-page">
        <div className="loading">Đang tải...</div>
      </div>
    );
  }

  return (
    <div className="activities-page">
      <div className="activities-header">
        <h1>Lịch sử hoạt động</h1>
      </div>

      <div className="activities-content">
        {groupedActivities.length === 0 ? (
          <div className="no-activities">Chưa có hoạt động nào.</div>
        ) : (
          groupedActivities.map((group) => (
            <div key={group.date} className="activity-date-group">
              <div className="date-header">
                <button className="date-badge">{group.date}</button>
                <button className="work-time-badge">
                  Tổng thời gian làm: {group.totalWorkTime}
                </button>
              </div>

              <div className="activities-timeline">
                {group.activities.map((activity, index) => (
                  <div key={activity.id} className="activity-item">
                    <div className="activity-icon" style={{ color: getActivityColor(activity.action_type) }}>
                      {getActivityIcon(activity.action_type)}
                    </div>
                    <div className="activity-content">
                      <div className="activity-description">
                        {activity.action_description}
                      </div>
                      <div className="activity-meta">
                        {activity.user_name || user?.fullname || 'Người dùng'} {formatTime(activity.created_at)}
                      </div>
                    </div>
                  </div>
                ))}
              </div>
            </div>
          ))
        )}
      </div>
    </div>
  );
};

export default Activities;

