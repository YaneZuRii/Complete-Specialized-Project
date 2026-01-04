import React, { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { productAPI } from '@/services/api'
import { useProductStore, useAuthStore } from '@/services/store'
import ProductCard from '@/components/ProductCard'
import { mapProductsResponse } from '@/utils/productAdapter'
import './Home.css'

interface ProductWithCategory {
  id: number
  name: string
  price: number
  description?: string
  image?: string
  category?: string
  stock?: number
  fest?: number
  discount?: number
}

type GroupedProducts = Record<string, ProductWithCategory[]>

export const Home: React.FC = () => {
  const { user } = useAuthStore()
  const isStaff = user?.role === 'nhanvien' || user?.role === 'admin'
  const [isLoading, setIsLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [groupedProducts, setGroupedProducts] = useState<GroupedProducts>({})
  const { setProducts } = useProductStore()

  useEffect(() => {
    fetchProducts()
  }, [])

  const fetchProducts = async () => {
    try {
      setIsLoading(true)
      setError(null)

      const response = await productAPI.getAll(1, 200)
      const normalized = mapProductsResponse(response.data)

      if (normalized.length) {
        setProducts(normalized)

        const grouped: GroupedProducts = {}
        normalized.forEach((product) => {
          const category = product.category || 'Khác'
          if (!grouped[category]) grouped[category] = []
          grouped[category].push(product)
        })
        setGroupedProducts(grouped)
      } else {
        setProducts([])
        setGroupedProducts({})
        setError('Không tìm thấy sản phẩm')
      }
    } catch (err) {
      setProducts([])
      setGroupedProducts({})
      setError('Lỗi kết nối')
      console.error(err)
    } finally {
      setIsLoading(false)
    }
  }

  return (
    <div className="home-container">
      {!isStaff && (
        <>
          <section className="banner-section">
            <img src="/img/banner-final.png" alt="Banner" className="banner-image" />
          </section>

          <section className="featured-section">
            <h2 className="featured-title">Sản phẩm nổi bật</h2>
            <div className="featured-grid">
              <div className="featured-card">
                <img src="/img/dahoi.jpg" alt="Váy dạ hội" className="featured-image" />
                <div className="featured-content">
                  <h3>Váy dạ hội</h3>
                  <Link to="/products?category=Váy tiệc" className="featured-button">
                    Xem chi tiết
                  </Link>
                </div>
              </div>
              <div className="featured-card">
                <img src="/img/nhatbinh.jpg" alt="Trang phục Việt" className="featured-image" />
                <div className="featured-content">
                  <h3>Trang phục Việt</h3>
                  <Link to="/products?category=Áo dài,Áo tất,Áo nhật bình,Nhật bình" className="featured-button">
                    Xem chi tiết
                  </Link>
                </div>
              </div>
              <div className="featured-card">
                <img src="/img/cosplay.jpg" alt="Cosplay" className="featured-image" />
                <div className="featured-content">
                  <h3>Cosplay</h3>
                  <Link to="/products?category=League of Legends,Genshin Impact,Valorant,Liên quân,HSR" className="featured-button">
                    Xem chi tiết
                  </Link>
                </div>
              </div>
            </div>
          </section>
        </>
      )}

      <section className="products-section">
        {isLoading ? (
          <div className="loading">Đang tải...</div>
        ) : error ? (
          <div className="error">{error}</div>
        ) : Object.keys(groupedProducts).length > 0 ? (
          Object.entries(groupedProducts).map(([category, products]) => {
            const displayedProducts = isStaff ? products : products.slice(0, 4)
            const hasMore = !isStaff && products.length > 4
            
            return (
              <div className="category-group" key={category}>
                <h2 className="category-title">{category}</h2>
                <div className="products-grid">
                  {displayedProducts.map((product) => (
                    <ProductCard key={product.id} product={product} />
                  ))}
                </div>
                {hasMore && (
                  <div className="view-more-container">
                    <Link to={`/products?category=${encodeURIComponent(category)}`} className="view-more-button">
                      Xem thêm
                    </Link>
                  </div>
                )}
              </div>
            )
          })
        ) : (
          <div className="empty">Không có sản phẩm</div>
        )}
      </section>
    </div>
  )
}

export default Home
