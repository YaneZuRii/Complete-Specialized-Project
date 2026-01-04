import React from 'react';
import { Link } from 'react-router-dom';
import { useCartStore } from '@/services/store';
import './Cart.css';

export const Cart: React.FC = () => {
  const { items, total, removeItem, updateRentalDays, clearCart } = useCartStore();

  if (items.length === 0) {
    return (
      <div className="empty-cart">
        <h1>Giỏ thuê trống</h1>
        <p>Bạn chưa thêm sản phẩm nào vào giỏ thuê.</p>
        <Link to="/products" className="continue-shopping">
          Tiếp tục xem sản phẩm
        </Link>
      </div>
    );
  }

  return (
    <div className="cart-page">
      <h1>Giỏ Thuê của bạn</h1>

      <div className="cart-container">
        <div className="cart-items">
          {items.map((item) => (
            <div key={item.id} className="cart-item">
              <img src={item.image || '/placeholder.png'} alt={item.name} />
              <div className="item-details">
                <h3>{item.name}</h3>
                <p className="category">{item.category || 'Chung'}</p>
                <div className="rental-info">
                  <span className="rental-price">{item.rentalPrice.toLocaleString()}đ/ngày</span>
                  {item.deposit > 0 && (
                    <span className="deposit">Cọc: {item.deposit.toLocaleString()}đ</span>
                  )}
                </div>
              </div>
              <div className="item-rental-days">
                <label>Số ngày:</label>
                <input 
                  type="number" 
                  min="1" 
                  value={item.rentalDays}
                  onChange={(e) => updateRentalDays(item.id, parseInt(e.target.value))}
                />
              </div>
              <div className="item-subtotal">
                <div className="subtotal-price">
                  {(item.rentalPrice * item.rentalDays + item.deposit).toLocaleString()}đ
                </div>
                <small>({item.rentalDays} ngày × {item.rentalPrice.toLocaleString()}đ + cọc)</small>
              </div>
              <button 
                className="remove-btn"
                onClick={() => removeItem(item.id)}
              >
                ✕
              </button>
            </div>
          ))}
        </div>

        <div className="cart-summary">
          <h2>Tóm tắt đơn thuê</h2>
          <div className="summary-row">
            <span>Tổng tiền:</span>
            <span className="total">{total.toLocaleString()}đ</span>
          </div>
          <button className="checkout-btn">Tiến hành thuê</button>
          <button className="continue-btn">
            <Link to="/products">Tiếp tục xem sản phẩm</Link>
          </button>
          <button className="clear-btn" onClick={clearCart}>
            Xóa toàn bộ
          </button>
        </div>
      </div>
    </div>
  );
};

export default Cart;
