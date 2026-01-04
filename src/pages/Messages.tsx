import React, { useState, useEffect, useRef } from 'react';
import { messageAPI } from '@/services/api';
import { useAuthStore } from '@/services/store';
import './Messages.css';

interface Message {
  id: number;
  from_user_id: number;
  to_user_id: number;
  message: string;
  is_read: number;
  created_at: string;
  from_name: string;
  from_avatar: string;
  is_me: boolean;
}

interface Conversation {
  user_id: number;
  fullname: string;
  avatar: string;
  role: string;
  unread_count: number;
  last_message: string;
  last_message_time: string;
}

const SHOP_NAME = 'ZuRii Shop';
const SHOP_AVATAR = '/shop-avatar.png';

const Messages: React.FC = () => {
  const { user } = useAuthStore();
  const isStaff = user?.role === 'nhanvien' || user?.role === 'admin';
  
  const [conversations, setConversations] = useState<Conversation[]>([]);
  const [selectedConversation, setSelectedConversation] = useState<number | null>(null);
  const [messages, setMessages] = useState<Message[]>([]);
  const [newMessage, setNewMessage] = useState('');
  const [loading, setLoading] = useState(true);
  const [sending, setSending] = useState(false);
  const messagesEndRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    fetchConversations();
  }, []);

  useEffect(() => {
    if (selectedConversation) {
      fetchMessages(selectedConversation);
      const interval = setInterval(() => {
        fetchMessages(selectedConversation);
        fetchConversations();
      }, 3000);
      return () => clearInterval(interval);
    }
  }, [selectedConversation]);

  const fetchConversations = async () => {
    try {
      const response = await messageAPI.getConversations();
      console.log('Conversations response:', response.data);
      if (response.data.success) {
        const convs = response.data.conversations || [];
        console.log('Conversations:', convs);
        setConversations(convs);
        
        if (!isStaff) {
          if (convs.length > 0 && !selectedConversation) {
            const firstStaff = convs.find((c: Conversation) => 
              c.role === 'nhanvien' || c.role === 'admin'
            );
            if (firstStaff) {
              setSelectedConversation(firstStaff.user_id);
            }
          } else if (convs.length === 0 && !selectedConversation) {
            await initializeCustomerChat();
          }
        } else if (isStaff && convs.length > 0 && !selectedConversation) {
          setSelectedConversation(convs[0].user_id);
        }
      }
    } catch (error) {
      console.error('Error fetching conversations:', error);
    } finally {
      setLoading(false);
    }
  };

  const initializeCustomerChat = async () => {
    try {
      const staffResponse = await fetch('/api/api_user.php?action=get_staff&user_id=' + user?.id, {
        credentials: 'include',
      });
      const staffData = await staffResponse.json();
      if (staffData.success && staffData.staff_id) {
        setSelectedConversation(staffData.staff_id);
      }
    } catch (error) {
      console.error('Error initializing chat:', error);
    }
  };

  const fetchMessages = async (otherUserId: number) => {
    try {
      const response = await messageAPI.getMessages(otherUserId);
      console.log('Messages response:', response.data);
      if (response.data.success) {
        const msgs = response.data.messages || [];
        console.log('Messages:', msgs);
        setMessages(msgs);
        setTimeout(() => {
          messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
        }, 100);
      }
    } catch (error) {
      console.error('Error fetching messages:', error);
    }
  };

  const handleSendMessage = async () => {
    if (!newMessage.trim() || !selectedConversation || sending) return;

    try {
      setSending(true);
      const response = await messageAPI.sendMessage({
        to_user_id: selectedConversation,
        message: newMessage.trim(),
      });

      if (response.data.success) {
        setNewMessage('');
        fetchMessages(selectedConversation);
        fetchConversations();
      } else {
        alert(response.data.message || 'Lỗi gửi tin nhắn');
      }
    } catch (error: any) {
      console.error('Error sending message:', error);
      alert(error.response?.data?.message || 'Lỗi gửi tin nhắn');
    } finally {
      setSending(false);
    }
  };

  const formatTime = (dateString: string) => {
    const date = new Date(dateString);
    const now = new Date();
    const diff = now.getTime() - date.getTime();
    const minutes = Math.floor(diff / 60000);
    
    if (minutes < 1) return 'Vừa xong';
    if (minutes < 60) return `${minutes} phút trước`;
    if (minutes < 1440) return `${Math.floor(minutes / 60)} giờ trước`;
    
    return date.toLocaleDateString('vi-VN', {
      day: '2-digit',
      month: '2-digit',
      year: date.getFullYear() !== now.getFullYear() ? 'numeric' : undefined,
    });
  };

  const getDisplayName = (conversation: Conversation) => {
    if (!isStaff) {
      return SHOP_NAME;
    }
    return conversation.fullname || 'Khách hàng';
  };

  const getDisplayAvatar = (conversation: Conversation) => {
    if (!isStaff) {
      return SHOP_AVATAR;
    }
    return conversation.avatar 
      ? (conversation.avatar.startsWith('http') ? conversation.avatar : `/api/${conversation.avatar}`)
      : '/default-avatar.png';
  };

  const getCurrentChatName = () => {
    if (!selectedConversation) return '';
    const conv = conversations.find(c => c.user_id === selectedConversation);
    if (!conv) return '';
    return getDisplayName(conv);
  };

  const getCurrentChatAvatar = () => {
    if (!selectedConversation) return '';
    const conv = conversations.find(c => c.user_id === selectedConversation);
    if (!conv) return '';
    return getDisplayAvatar(conv);
  };

  if (loading) {
    return (
      <div className="messages-page">
        <div className="loading">Đang tải...</div>
      </div>
    );
  }

  return (
    <div className="messages-page">
      <div className="messages-container">
        {isStaff ? (
          <>
            <div className="conversations-sidebar">
              <h2>Danh sách khách hàng</h2>
              {conversations.length === 0 ? (
                <div className="no-conversations">
                  <p>Chưa có cuộc trò chuyện nào</p>
                </div>
              ) : (
                <div className="conversations-list">
                  {conversations.map((conv) => (
                    <div
                      key={conv.user_id}
                      className={`conversation-item ${selectedConversation === conv.user_id ? 'active' : ''}`}
                      onClick={() => setSelectedConversation(conv.user_id)}
                    >
                      <div className="conversation-avatar">
                        <img
                          src={getDisplayAvatar(conv)}
                          alt={conv.fullname}
                          onError={(e) => {
                            (e.target as HTMLImageElement).src = '/default-avatar.png';
                          }}
                        />
                        {conv.unread_count > 0 && (
                          <span className="unread-badge">{conv.unread_count}</span>
                        )}
                      </div>
                      <div className="conversation-info">
                        <div className="conversation-name">{conv.fullname || 'Khách hàng'}</div>
                        <div className="conversation-preview">{conv.last_message || ''}</div>
                        {conv.last_message_time && (
                          <div className="conversation-time">{formatTime(conv.last_message_time)}</div>
                        )}
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </div>

            <div className="chat-area">
              {selectedConversation ? (
                <>
                  <div className="chat-header">
                    <div className="chat-user-info">
                      <img
                        src={getCurrentChatAvatar()}
                        alt={getCurrentChatName()}
                        className="chat-avatar"
                        onError={(e) => {
                          (e.target as HTMLImageElement).src = '/default-avatar.png';
                        }}
                      />
                      <div className="chat-user-name">{getCurrentChatName()}</div>
                    </div>
                  </div>

                  <div className="messages-list">
                    {messages.length === 0 ? (
                      <div className="no-messages">
                        <p>Chưa có tin nhắn nào. Hãy bắt đầu trò chuyện!</p>
                      </div>
                    ) : (
                      messages.map((msg) => {
                        const senderAvatar = msg.is_me 
                          ? (user?.avatar ? (user.avatar.startsWith('http') ? user.avatar : `/api/${user.avatar}`) : '/default-avatar.png')
                          : getCurrentChatAvatar();
                        const senderName = msg.is_me 
                          ? (user?.fullname || 'Tôi')
                          : getCurrentChatName();
                        
                        return (
                          <div
                            key={msg.id}
                            className={`message-item ${msg.is_me ? 'message-sent' : 'message-received'}`}
                          >
                            {!msg.is_me && (
                              <img
                                src={senderAvatar}
                                alt={senderName}
                                className="message-avatar"
                                onError={(e) => {
                                  (e.target as HTMLImageElement).src = '/default-avatar.png';
                                }}
                              />
                            )}
                            <div className="message-content">
                              <div className="message-text">{msg.message}</div>
                              <div className="message-time">{formatTime(msg.created_at)}</div>
                            </div>
                          </div>
                        );
                      })
                    )}
                    <div ref={messagesEndRef} />
                  </div>

                  <div className="message-input-area">
                    <input
                      type="text"
                      value={newMessage}
                      onChange={(e) => setNewMessage(e.target.value)}
                      onKeyPress={(e) => {
                        if (e.key === 'Enter' && !e.shiftKey) {
                          e.preventDefault();
                          handleSendMessage();
                        }
                      }}
                      placeholder="Nhập tin nhắn..."
                      disabled={sending}
                    />
                    <button
                      onClick={handleSendMessage}
                      disabled={sending || !newMessage.trim()}
                      className="send-button"
                    >
                      {sending ? 'Đang gửi...' : 'Gửi'}
                    </button>
                  </div>
                </>
              ) : (
                <div className="no-chat-selected">
                  <p>Chọn một khách hàng để bắt đầu trò chuyện</p>
                </div>
              )}
            </div>
          </>
        ) : (
          <div className="customer-chat">
            <div className="chat-header">
              <div className="chat-user-info">
                <img
                  src={SHOP_AVATAR}
                  alt={SHOP_NAME}
                  className="chat-avatar"
                  onError={(e) => {
                    (e.target as HTMLImageElement).src = '/default-avatar.png';
                  }}
                />
                <div className="chat-user-name">{SHOP_NAME}</div>
              </div>
            </div>

            <div className="messages-list">
              {messages.map((msg) => (
                <div
                  key={msg.id}
                  className={`message-item ${msg.is_me ? 'message-sent' : 'message-received'}`}
                >
                  {!msg.is_me && (
                    <img
                      src={SHOP_AVATAR}
                      alt={SHOP_NAME}
                      className="message-avatar"
                      onError={(e) => {
                        (e.target as HTMLImageElement).src = '/default-avatar.png';
                      }}
                    />
                  )}
                  <div className="message-content">
                    <div className="message-text">{msg.message}</div>
                    <div className="message-time">{formatTime(msg.created_at)}</div>
                  </div>
                </div>
              ))}
              <div ref={messagesEndRef} />
            </div>

            <div className="message-input-area">
              <input
                type="text"
                value={newMessage}
                onChange={(e) => setNewMessage(e.target.value)}
                onKeyPress={(e) => {
                  if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    handleSendMessage();
                  }
                }}
                placeholder="Nhập tin nhắn..."
                disabled={sending || !selectedConversation}
              />
              <button
                onClick={handleSendMessage}
                disabled={sending || !newMessage.trim() || !selectedConversation}
                className="send-button"
              >
                {sending ? 'Đang gửi...' : 'Gửi'}
              </button>
            </div>
          </div>
        )}
      </div>
    </div>
  );
};

export default Messages;

