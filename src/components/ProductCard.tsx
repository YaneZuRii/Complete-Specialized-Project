import React from 'react'
import { Link } from 'react-router-dom'
import './ProductCard.css'

interface Product {
  id: number
  name: string
  price: number
  description?: string
  image?: string
  cover_image?: string
  category?: string
  stock?: number
  discount?: number
  fest?: number
}

interface ProductCardProps {
  product: Product
  isStaff?: boolean
  onEdit?: (product: Product) => void
  onDelete?: (productId: number) => void
}

export const ProductCard: React.FC<ProductCardProps> = ({ product, isStaff = false, onEdit, onDelete }) => {
  const festPrice = Number(product.fest || product.price || 0)
  const discount = Number(product.discount || 0)
  const hasDiscount = discount > 0 && discount < 100
  const originalPrice = festPrice
  const discountedPrice = hasDiscount ? festPrice * (1 - discount / 100) : festPrice
  const imageSrc = product.cover_image || product.image || '/placeholder.png'

  const handleEdit = () => {
    if (onEdit) {
      onEdit(product)
    }
  }

  const handleDelete = () => {
    if (onDelete) {
      onDelete(product.id)
    }
  }

  return (
    <div className="product-card">
      {hasDiscount && (
        <div className="discount-badge">
          -{discount.toFixed(0)}%
        </div>
      )}
      <div className="product-image">
        <img 
          src={imageSrc}
          alt={product.name}
          className="product-img"
        />
      </div>
      <div className="product-info">
        <h3 className="product-name">{product.name}</h3>
        <p className="product-category">{product.category || 'Chung'}</p>
        <div className="product-footer">
          <div className="price-info">
            {hasDiscount ? (
              <>
                <span className="original-price">{originalPrice.toLocaleString('vi-VN')}đ</span>
                <span className="rental-price">{discountedPrice.toLocaleString('vi-VN')}đ</span>
              </>
            ) : (
              <span className="rental-price">{originalPrice.toLocaleString('vi-VN')}đ</span>
            )}
          </div>
          {isStaff ? (
            <div className="product-actions">
              <button className="edit-btn" onClick={handleEdit}>
                Cập nhật
              </button>
              <button className="delete-btn" onClick={handleDelete}>
                Xóa
              </button>
            </div>
          ) : (
            <Link to={`/product/${product.id}`} className="view-btn">
              Xem chi tiết
            </Link>
          )}
        </div>
      </div>
    </div>
  )
}

export default ProductCard
