import React, { useState, useRef, useEffect } from 'react';
import { useLocation } from 'react-router-dom';
import { aiAPI, reviewAPI } from '@/services/api';
import { useAuthStore } from '@/services/store';
import './AIChatbot.css';

interface Message {
  id: number;
  text: string;
  isUser: boolean;
  timestamp: Date;
}

const AIChatbot: React.FC = () => {
  const { user } = useAuthStore();
  const isStaff = user?.role === 'nhanvien' || user?.role === 'admin';
  
  if (isStaff) {
    return null;
  }
  const [isOpen, setIsOpen] = useState(false);
  const [messages, setMessages] = useState<Message[]>([
    {
      id: 1,
      text: '👋 Xin chào! Tôi là AI trợ lý của ZuRii Shop. Tôi có thể giúp bạn:\n• Tư vấn về giá thuê và quy định\n• Hướng dẫn cách thuê đồ\n• Gợi ý sản phẩm (ở trang chi tiết sản phẩm)\n• Phân tích đánh giá sản phẩm (ở trang chi tiết sản phẩm)\n• Tổng hợp feedback\n\nBạn cần hỗ trợ gì? 😊',
      isUser: false,
      timestamp: new Date(),
    },
  ]);
  const [inputMessage, setInputMessage] = useState('');
  const [isLoading, setIsLoading] = useState(false);
  const messagesEndRef = useRef<HTMLDivElement>(null);
  const inputRef = useRef<HTMLInputElement>(null);
  const location = useLocation();

  const getCurrentProductId = () => {
    const match = location.pathname.match(/\/product\/(\d+)/);
    return match ? parseInt(match[1]) : null;
  };

  useEffect(() => {
    if (isOpen && inputRef.current) {
      inputRef.current.focus();
    }
  }, [isOpen]);

  useEffect(() => {
    messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
  }, [messages]);

  const handleSendMessage = async () => {
    if (!inputMessage.trim() || isLoading) return;

    const userMessageText = inputMessage.trim().toLowerCase();
    const userMessage: Message = {
      id: Date.now(),
      text: inputMessage.trim(),
      isUser: true,
      timestamp: new Date(),
    };

    setMessages((prev) => [...prev, userMessage]);
    setInputMessage('');
    setIsLoading(true);

    try {
      let response;
      const productId = getCurrentProductId();
      
      if (userMessageText.includes('gợi ý sản phẩm') || userMessageText.includes('sản phẩm tương tự')) {
        if (productId) {
          response = await aiAPI.getSuggestions(productId);
          if (response.data.success && response.data.suggestions) {
            let suggestionText = '🎯 **Gợi ý sản phẩm:**\n\n';
            response.data.suggestions.forEach((prod: any, idx: number) => {
              suggestionText += `${idx + 1}. **${prod.name}**\n`;
              suggestionText += `   - Test: ${prod.test.toLocaleString('vi-VN')}đ\n`;
              suggestionText += `   - Fest: ${prod.fest.toLocaleString('vi-VN')}đ\n`;
              suggestionText += `   - Shoot: ${prod.shoot.toLocaleString('vi-VN')}đ\n\n`;
            });
            suggestionText += 'Bạn có thể xem chi tiết các sản phẩm này tại trang sản phẩm!';
            
            const aiMessage: Message = {
              id: Date.now() + 1,
              text: suggestionText,
              isUser: false,
              timestamp: new Date(),
            };
            setMessages((prev) => [...prev, aiMessage]);
            setIsLoading(false);
            return;
          }
        } else {
          const aiMessage: Message = {
            id: Date.now() + 1,
            text: 'Vui lòng vào trang chi tiết sản phẩm để xem gợi ý sản phẩm tương tự!',
            isUser: false,
            timestamp: new Date(),
          };
          setMessages((prev) => [...prev, aiMessage]);
          setIsLoading(false);
          return;
        }
      }
      
      if (userMessageText.includes('phân tích đánh giá') || userMessageText.includes('đánh giá sản phẩm')) {
        if (productId) {
          response = await aiAPI.analyzeReviews(productId);
          if (response.data.success && response.data.analysis) {
            const aiMessage: Message = {
              id: Date.now() + 1,
              text: response.data.analysis.summary || 'Chưa có đánh giá cho sản phẩm này.',
              isUser: false,
              timestamp: new Date(),
            };
            setMessages((prev) => [...prev, aiMessage]);
            setIsLoading(false);
            return;
          }
        } else {
          const aiMessage: Message = {
            id: Date.now() + 1,
            text: 'Vui lòng vào trang chi tiết sản phẩm để xem phân tích đánh giá!',
            isUser: false,
            timestamp: new Date(),
          };
          setMessages((prev) => [...prev, aiMessage]);
          setIsLoading(false);
          return;
        }
      }
      
      if (userMessageText.includes('tổng hợp feedback') || userMessageText.includes('tổng hợp đánh giá')) {
        response = await aiAPI.getFeedbackSummary();
        if (response.data.success && response.data.summary) {
          const aiMessage: Message = {
            id: Date.now() + 1,
            text: response.data.summary.summary_text || 'Chưa có feedback nào.',
            isUser: false,
            timestamp: new Date(),
          };
          setMessages((prev) => [...prev, aiMessage]);
          setIsLoading(false);
          return;
        }
      }
      
      response = await aiAPI.chatbot(userMessage.text);
      if (response.data.success) {
        const aiMessage: Message = {
          id: Date.now() + 1,
          text: response.data.response || 'Xin lỗi, tôi không thể trả lời câu hỏi này.',
          isUser: false,
          timestamp: new Date(),
        };
        setMessages((prev) => [...prev, aiMessage]);
      } else {
        const errorMessage: Message = {
          id: Date.now() + 1,
          text: 'Xin lỗi, có lỗi xảy ra. Vui lòng thử lại sau.',
          isUser: false,
          timestamp: new Date(),
        };
        setMessages((prev) => [...prev, errorMessage]);
      }
    } catch (error) {
      console.error('Error sending message to AI:', error);
      const errorMessage: Message = {
        id: Date.now() + 1,
        text: 'Xin lỗi, có lỗi xảy ra. Vui lòng thử lại sau hoặc liên hệ trực tiếp với shop.',
        isUser: false,
        timestamp: new Date(),
      };
      setMessages((prev) => [...prev, errorMessage]);
    } finally {
      setIsLoading(false);
    }
  };

  const handleKeyPress = (e: React.KeyboardEvent<HTMLInputElement>) => {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      handleSendMessage();
    }
  };

  const formatMessage = (text: string) => {
    const lines = text.split('\n');
    return lines.map((line, index) => {
      let formatted = line.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
      formatted = formatted.replace(/💵|💳|📋|📝|📏|⏰|📞|👋|🤔|😊|✨|🎭|📊/g, (match) => match);
      return (
        <React.Fragment key={index}>
          <span dangerouslySetInnerHTML={{ __html: formatted }} />
          {index < lines.length - 1 && <br />}
        </React.Fragment>
      );
    });
  };

  return (
    <>
      {!isOpen && (
        <button className="ai-chatbot-toggle" onClick={() => setIsOpen(true)}>
          <svg
            width="24"
            height="24"
            viewBox="0 0 24 24"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
          >
            <path
              d="M20 2H4C2.9 2 2 2.9 2 4V22L6 18H20C21.1 18 22 17.1 22 16V4C22 2.9 21.1 2 20 2ZM20 16H6L4 18V4H20V16Z"
              fill="currentColor"
            />
            <path
              d="M7 9H17V11H7V9ZM7 12H15V14H7V12ZM7 6H17V8H7V6Z"
              fill="currentColor"
            />
          </svg>
          <span>AI Tư vấn</span>
        </button>
      )}

      {isOpen && (
        <div className="ai-chatbot-container">
          <div className="ai-chatbot-header">
            <div className="ai-chatbot-title">
              <div className="ai-avatar">🤖</div>
              <div>
                <h3>AI Tư vấn</h3>
                <p>ZuRii Shop</p>
              </div>
            </div>
            <button className="ai-chatbot-close" onClick={() => setIsOpen(false)}>
              ×
            </button>
          </div>

          <div className="ai-chatbot-messages">
            {messages.map((message) => (
              <div
                key={message.id}
                className={`ai-message ${message.isUser ? 'ai-message-user' : 'ai-message-bot'}`}
              >
                {!message.isUser && (
                  <div className="ai-message-avatar">🤖</div>
                )}
                <div className="ai-message-content">
                  <div className="ai-message-text">{formatMessage(message.text)}</div>
                  <div className="ai-message-time">
                    {message.timestamp.toLocaleTimeString('vi-VN', {
                      hour: '2-digit',
                      minute: '2-digit',
                    })}
                  </div>
                </div>
              </div>
            ))}
            {isLoading && (
              <div className="ai-message ai-message-bot">
                <div className="ai-message-avatar">🤖</div>
                <div className="ai-message-content">
                  <div className="ai-typing-indicator">
                    <span></span>
                    <span></span>
                    <span></span>
                  </div>
                </div>
              </div>
            )}
            <div ref={messagesEndRef} />
          </div>

          <div className="ai-chatbot-input">
            <input
              ref={inputRef}
              type="text"
              value={inputMessage}
              onChange={(e) => setInputMessage(e.target.value)}
              onKeyPress={handleKeyPress}
              placeholder="Nhập câu hỏi của bạn..."
              disabled={isLoading}
            />
            <button
              onClick={handleSendMessage}
              disabled={!inputMessage.trim() || isLoading}
              className="ai-send-button"
            >
              <svg
                width="20"
                height="20"
                viewBox="0 0 24 24"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
              >
                <path
                  d="M2.01 21L23 12L2.01 3L2 10L17 12L2 14L2.01 21Z"
                  fill="currentColor"
                />
              </svg>
            </button>
          </div>
        </div>
      )}
    </>
  );
};

export default AIChatbot;

