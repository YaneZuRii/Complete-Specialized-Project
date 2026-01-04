import React from 'react';
import './Footer.css';

export const Footer: React.FC = () => {
  return (
    <footer className="footer">
      <div className="footer-content">
        <div className="footer-section">
          <h4>Về chúng tôi</h4>
          <p>乙uRii Shop - Nền tảng bán và cho thuê sản phẩm đáng tin cậy</p>
        </div>

        <div className="footer-section">
          <h4>Liên hệ</h4>
          <p>
            <a href="https://www.facebook.com/share/1FEHAwFTyQ/?mibextid=wwXIfr" target="_blank" rel="noopener noreferrer">
              <i className="fab fa-facebook"></i> Facebook
            </a>
          </p>
          <p>
            <a href="https://zalo.me/84901234567" target="_blank" rel="noopener noreferrer">
              <i className="fab fa-zalo"></i> Zalo
            </a>
          </p>
        </div>

        <div className="footer-section">
          <h4>Quy định</h4>
          <ul>
            <li><a href="/rules">Điều khoản dịch vụ</a></li>
            <li><a href="/privacy">Chính sách bảo mật</a></li>
          </ul>
        </div>
      </div>

      <div className="footer-bottom">
        <p>&copy; 2025 乙uRii Shop. All rights reserved.</p>
      </div>
    </footer>
  );
};

export default Footer;
