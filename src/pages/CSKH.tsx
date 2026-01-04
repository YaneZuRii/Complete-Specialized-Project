import React, { useState, useEffect } from 'react';
import { reviewAPI } from '@/services/api';
import './CSKH.css';

interface Review {
  id: number;
  user_id: number;
  order_id: number;
  rating: number;
  content: string;
  images: string[] | string;
  created_at: string;
  response_text?: string;
  fullname?: string;
  avatar?: string;
  product_name?: string;
  product_id?: number;
  order_date?: string;
}

const CSKH: React.FC = () => {
  const [reviews, setReviews] = useState<Review[]>([]);
  const [loading, setLoading] = useState(true);
  const [replyingTo, setReplyingTo] = useState<number | null>(null);
  const [replyText, setReplyText] = useState<{ [key: number]: string }>({});

  useEffect(() => {
    fetchReviews();
  }, []);

  const fetchReviews = async () => {
    try {
      setLoading(true);
      const response = await reviewAPI.getAll();
      if (response.data.success) {
        setReviews(response.data.reviews || []);
      }
    } catch (error) {
      console.error('Error fetching reviews:', error);
    } finally {
      setLoading(false);
    }
  };

  const handleReply = async (reviewId: number) => {
    const text = replyText[reviewId]?.trim();
    if (!text) {
      alert('Vui lòng nhập nội dung phản hồi');
      return;
    }

    try {
      const response = await reviewAPI.reply(reviewId, text);
      if (response.data.success) {
        alert('Phản hồi thành công');
        setReplyingTo(null);
        setReplyText({ ...replyText, [reviewId]: '' });
        fetchReviews();
      } else {
        alert(response.data.message || 'Lỗi phản hồi');
      }
    } catch (error) {
      console.error('Error replying:', error);
      alert('Lỗi phản hồi');
    }
  };

  const formatDate = (dateString: string) => {
    const date = new Date(dateString);
    return date.toLocaleDateString('vi-VN', {
      year: 'numeric',
      month: '2-digit',
      day: '2-digit',
      hour: '2-digit',
      minute: '2-digit',
    });
  };

  const renderStars = (rating: number) => {
    return Array.from({ length: 5 }, (_, i) => (
      <span key={i} className={i < rating ? 'star filled' : 'star'}>
        ★
      </span>
    ));
  };

  const getImageUrl = (imagePath: string | string[]) => {
    if (Array.isArray(imagePath)) {
      return imagePath.length > 0 ? `/api/${imagePath[0]}` : '';
    }
    if (typeof imagePath === 'string') {
      try {
        const parsed = JSON.parse(imagePath);
        if (Array.isArray(parsed) && parsed.length > 0) {
          return `/api/${parsed[0]}`;
        }
      } catch {
        return imagePath ? `/api/${imagePath}` : '';
      }
    }
    return '';
  };

  if (loading) {
    return (
      <div className="cskh-page">
        <div className="loading">Đang tải...</div>
      </div>
    );
  }

  return (
    <div className="cskh-page">
      <div className="cskh-container">
        <h1>Chăm Sóc Khách Hàng</h1>
        <p className="subtitle">Quản lý đánh giá và phản hồi khách hàng</p>

        {reviews.length === 0 ? (
          <div className="no-reviews">
            <p>Chưa có đánh giá nào.</p>
          </div>
        ) : (
          <div className="reviews-list">
            {reviews.map((review) => (
              <div key={review.id} className="review-card">
                <div className="review-header">
                  <div className="reviewer-info">
                    <div className="avatar">
                      <img
                        src={
                          review.avatar
                            ? review.avatar.startsWith('http')
                              ? review.avatar
                              : `/api/${review.avatar}`
                            : '/default-avatar.png'
                        }
                        alt={review.fullname || 'Khách hàng'}
                        onError={(e) => {
                          (e.target as HTMLImageElement).src = '/default-avatar.png';
                        }}
                      />
                    </div>
                    <div className="reviewer-details">
                      <div className="reviewer-name">
                        {review.fullname || 'Khách hàng'}
                      </div>
                      <div className="review-rating">{renderStars(review.rating)}</div>
                      <div className="review-date">{formatDate(review.created_at)}</div>
                    </div>
                  </div>
                  {review.product_name && (
                    <div className="product-info">
                      <span className="product-name">{review.product_name}</span>
                    </div>
                  )}
                </div>

                <div className="review-content">
                  <p>{review.content}</p>
                  {review.images && (
                    <div className="review-images">
                      {(() => {
                        let images: string[] = [];
                        if (Array.isArray(review.images)) {
                          images = review.images;
                        } else if (typeof review.images === 'string') {
                          try {
                            const parsed = JSON.parse(review.images);
                            if (Array.isArray(parsed)) {
                              images = parsed;
                            }
                          } catch {
                            images = review.images ? [review.images] : [];
                          }
                        }
                        return images.map((img, idx) => {
                          const imgUrl = getImageUrl(img);
                          return imgUrl ? (
                            <img
                              key={idx}
                              src={imgUrl}
                              alt={`Review image ${idx + 1}`}
                              className="review-image"
                            />
                          ) : null;
                        });
                      })()}
                    </div>
                  )}
                </div>

                {review.response_text ? (
                  <div className="staff-response">
                    <div className="response-header">
                      <strong>Phản hồi của cửa hàng:</strong>
                    </div>
                    <div className="response-content">{review.response_text}</div>
                  </div>
                ) : (
                  <div className="reply-section">
                    {replyingTo === review.id ? (
                      <div className="reply-form">
                        <textarea
                          value={replyText[review.id] || ''}
                          onChange={(e) =>
                            setReplyText({ ...replyText, [review.id]: e.target.value })
                          }
                          placeholder="Nhập phản hồi của bạn..."
                          rows={3}
                        />
                        <div className="reply-actions">
                          <button
                            className="cancel-btn"
                            onClick={() => {
                              setReplyingTo(null);
                              setReplyText({ ...replyText, [review.id]: '' });
                            }}
                          >
                            Hủy
                          </button>
                          <button
                            className="submit-btn"
                            onClick={() => handleReply(review.id)}
                          >
                            Gửi phản hồi
                          </button>
                        </div>
                      </div>
                    ) : (
                      <button
                        className="reply-btn"
                        onClick={() => setReplyingTo(review.id)}
                      >
                        Trả lời đánh giá
                      </button>
                    )}
                  </div>
                )}
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
};

export default CSKH;

