import React, { useEffect, useState, useCallback } from 'react'
import { useSearchParams } from 'react-router-dom'
import { productAPI, orderAPI } from '@/services/api'
import { useAuthStore } from '@/services/store'
import ProductCard from '@/components/ProductCard'
import Toast from '@/components/Toast'
import { mapProductsResponse } from '@/utils/productAdapter'
import './Products.css'
import './Home.css'

interface ProductWithCategory {
  id: number
  name: string
  price: number
  description?: string
  image?: string
  cover_image?: string
  category?: string
  stock?: number
  fest?: number
  discount?: number
}

type GroupedProducts = Record<string, ProductWithCategory[]>

export const Products: React.FC = () => {
  const { user } = useAuthStore()
  const isStaff = user?.role === 'nhanvien' || user?.role === 'admin'
  const [searchParams] = useSearchParams()
  const [products, setProducts] = useState<any[]>([])
  const [groupedProducts, setGroupedProducts] = useState<GroupedProducts>({})
  const [isLoading, setIsLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [searchTerm, setSearchTerm] = useState('')
  const [showAddModal, setShowAddModal] = useState(false)
  const [editingProduct, setEditingProduct] = useState<any>(null)
  const [showDeleteModal, setShowDeleteModal] = useState(false)
  const [productToDelete, setProductToDelete] = useState<any>(null)
  const categoryParam = searchParams.get('category')
  const [filterDate, setFilterDate] = useState<string>('')
  const [bookedProductIds, setBookedProductIds] = useState<number[]>([])
  const [toast, setToast] = useState<{ message: string; type: 'success' | 'error' | 'info' | 'warning' } | null>(null)

  const fetchProducts = useCallback(async (forceReload = false) => {
    setIsLoading(true)
    setError(null)
    
    let bookedIds: number[] = []
    
    if (filterDate) {
      try {
        const bookedResponse = await orderAPI.getProductsByDate(filterDate)
        if (bookedResponse.data.success) {
          bookedIds = bookedResponse.data.product_ids || []
          setBookedProductIds(bookedIds)
        }
      } catch (err) {
        bookedIds = []
        setBookedProductIds([])
      }
    } else {
      setBookedProductIds([])
    }

    try {
      let response
      
      if (searchTerm) {
        response = await productAPI.search(searchTerm, forceReload)
      } else if (categoryParam) {
        const categories = categoryParam.split(',').map(c => c.trim())
        response = await productAPI.getByCategory(categories, 1, 1000, forceReload)
      } else {
        response = await productAPI.getAll(1, 1000, forceReload)
      }

      let normalized = mapProductsResponse(response.data)

      if (filterDate && bookedIds.length > 0) {
        normalized = normalized.filter((product: any) => !bookedIds.includes(product.id))
      }

      if (normalized.length) {
        const newProducts = [...normalized]
        setProducts(newProducts)
        
        const grouped: GroupedProducts = {}
        newProducts.forEach((product) => {
          const category = product.category || 'Khác'
          if (!grouped[category]) grouped[category] = []
          grouped[category].push(product)
        })
        setGroupedProducts({ ...grouped })
      } else {
        setProducts([])
        setGroupedProducts({})
        setError('Không tìm thấy sản phẩm')
      }
    } catch (err) {
      setProducts([])
      setGroupedProducts({})
      setError('Lỗi kết nối')
    } finally {
      setIsLoading(false)
    }
  }, [searchTerm, categoryParam, filterDate])

  useEffect(() => {
    fetchProducts()
  }, [fetchProducts])

  const handleSearch = (e: React.FormEvent) => {
    e.preventDefault()
  }

  const handleAddProduct = () => {
    setEditingProduct(null)
    setShowAddModal(true)
  }

  const handleCloseModal = () => {
    setShowAddModal(false)
    setEditingProduct(null)
  }

  const handleSaveProduct = async (productData: any) => {
    try {
      let response
      if (editingProduct) {
        response = await productAPI.update(editingProduct.id, productData)
        if (response.data.success) {
          handleCloseModal()
          setToast({ message: 'Cập nhật sản phẩm thành công', type: 'success' })
          
          setProducts(prevProducts => {
            const updated = prevProducts.map(p => {
              if (p.id === editingProduct.id) {
                const updatedProduct = {
                  ...p,
                  ...productData,
                  cover_image: productData.cover_image || p.cover_image,
                  images: productData.images || p.images,
                }
                return updatedProduct
              }
              return p
            })
            
            const newGrouped: GroupedProducts = {}
            updated.forEach((product) => {
              const category = product.category || 'Khác'
              if (!newGrouped[category]) newGrouped[category] = []
              newGrouped[category].push(product)
            })
            setGroupedProducts({ ...newGrouped })
            
            return updated
          })
        } else {
          setToast({ message: response.data.message || 'Lỗi cập nhật sản phẩm', type: 'error' })
        }
      } else {
        response = await productAPI.create(productData)
        if (response.data.success) {
          handleCloseModal()
          setToast({ message: 'Thêm sản phẩm thành công', type: 'success' })
          setTimeout(async () => {
            try {
              await fetchProducts(true) 
            } catch (fetchErr) {
              setToast({ message: 'Thêm thành công nhưng không thể tải lại danh sách', type: 'warning' })
            }
          }, 500)
        } else {
          setToast({ message: response.data.message || 'Lỗi thêm sản phẩm', type: 'error' })
        }
      }
    } catch (err: any) {
      setToast({ 
        message: err.response?.data?.message || (editingProduct ? 'Lỗi cập nhật sản phẩm' : 'Lỗi thêm sản phẩm'), 
        type: 'error' 
      })
    }
  }

  const handleEdit = (product: any) => {
    setEditingProduct(product)
    setShowAddModal(true)
  }

  const handleDeleteClick = (product: any) => {
    setProductToDelete(product)
    setShowDeleteModal(true)
  }

  const handleDeleteConfirm = async () => {
    if (!productToDelete) return
    
    try {
      const response = await productAPI.delete(productToDelete.id)
      if (response.data.success) {
        setShowDeleteModal(false)
        setProductToDelete(null)
        setToast({ message: 'Xóa sản phẩm thành công', type: 'success' })
        setTimeout(async () => {
          try {
            await fetchProducts(true) 
          } catch (fetchErr) {
            setToast({ message: 'Xóa thành công nhưng không thể tải lại danh sách', type: 'warning' })
          }
        }, 500)
      } else {
        setToast({ message: response.data.message || 'Lỗi xóa sản phẩm', type: 'error' })
      }
    } catch (err: any) {
      setToast({ message: err.response?.data?.message || 'Lỗi xóa sản phẩm', type: 'error' })
    }
  }

  const handleDeleteCancel = () => {
    setShowDeleteModal(false)
    setProductToDelete(null)
  }

  return (
    <div className="products-page">
      <div className="products-header">
        <h1>Danh sách sản phẩm</h1>

        <div className="header-top">
        <form className="search-form" onSubmit={handleSearch}>
          <input
            type="text"
            placeholder="Tìm kiếm sản phẩm..."
            value={searchTerm}
            onChange={(e) => setSearchTerm(e.target.value)}
          />
          <button type="submit">Tìm kiếm</button>
        </form>
        
        {!isStaff && (
          <div className="date-filter">
            <label htmlFor="filter-date" style={{ marginRight: '10px', fontWeight: '500' }}>
              Lọc theo ngày:
            </label>
            <input
              id="filter-date"
              type="date"
              value={filterDate}
              onChange={(e) => setFilterDate(e.target.value)}
              style={{
                padding: '12px',
                border: '1px solid #ddd',
                borderRadius: '4px',
                fontSize: '1rem'
              }}
            />
            {filterDate && (
              <button
                type="button"
                onClick={() => setFilterDate('')}
                style={{
                  marginLeft: '10px',
                  padding: '12px 16px',
                  background: '#dc3545',
                  color: 'white',
                  border: 'none',
                  borderRadius: '4px',
                  cursor: 'pointer',
                  fontSize: '0.9rem'
                }}
              >
                Xóa lọc
              </button>
            )}
          </div>
        )}
          
          {isStaff && (
            <button className="btn-add-product-top" onClick={handleAddProduct}>
              <i className="fas fa-plus"></i> Thêm sản phẩm
            </button>
          )}
        </div>
      </div>

      {isLoading ? (
        <div className="loading">Đang tải...</div>
      ) : (
        <>
          {error && Object.keys(groupedProducts).length === 0 ? (
            <div className="error">{error}</div>
          ) : Object.keys(groupedProducts).length > 0 ? (
            <section className="products-section">
              {Object.entries(groupedProducts).map(([category, categoryProducts]) => (
                <div className="category-group" key={category}>
                  <h2 className="category-title">{category}</h2>
          <div className="products-grid">
                    {categoryProducts.map((product) => (
                      <ProductCard 
                        key={`product-${product.id}-${product.cover_image || product.image || ''}-${product.name}`} 
                        product={product}
                        isStaff={isStaff}
                        onEdit={handleEdit}
                        onDelete={() => handleDeleteClick(product)}
                      />
            ))}
          </div>
                </div>
              ))}
            </section>
          ) : (
            <div className="error">{error || 'Không tìm thấy sản phẩm'}</div>
          )}
        </>
      )}

      {showAddModal && (
        <ProductModal
          product={editingProduct}
          onClose={handleCloseModal}
          onSave={handleSaveProduct}
        />
      )}

      {showDeleteModal && productToDelete && (
        <DeleteConfirmModal
          productName={productToDelete.name}
          onConfirm={handleDeleteConfirm}
          onCancel={handleDeleteCancel}
        />
      )}

      {toast && (
        <Toast
          message={toast.message}
          type={toast.type}
          onClose={() => setToast(null)}
        />
      )}
    </div>
  )
}

const DeleteConfirmModal: React.FC<{
  productName: string
  onConfirm: () => void
  onCancel: () => void
}> = ({ productName, onConfirm, onCancel }) => {
  return (
    <div className="modal-overlay" onClick={onCancel}>
      <div className="delete-confirm-modal" onClick={(e) => e.stopPropagation()}>
        <h3>Xác nhận xóa sản phẩm</h3>
        <p>Bạn có chắc chắn muốn xóa sản phẩm <strong>"{productName}"</strong>?</p>
        <div className="delete-modal-actions">
          <button className="btn-cancel" onClick={onCancel}>
            Hủy
            </button>
          <button className="btn-confirm-delete" onClick={onConfirm}>
            Xóa
            </button>
          </div>
      </div>
    </div>
  )
}

const ProductModal: React.FC<{
  product?: any
  onClose: () => void
  onSave: (data: any) => void
}> = ({ product, onClose, onSave }) => {
  const [formData, setFormData] = useState({
    name: product?.name || '',
    category: product?.category || '',
    description: product?.description || '',
    test: product?.test || '',
    fest: product?.fest || '',
    shoot: product?.shoot || '',
    gtd: product?.gtd || '',
    discount: product?.discount || 0,
    stock: product?.stock || 0,
    cover_image: product?.cover_image || '',
    images: product?.images || [],
  })
  const [coverFile, setCoverFile] = useState<File | null>(null)
  const [coverPreview, setCoverPreview] = useState<string | null>(null)
  const [productFiles, setProductFiles] = useState<File[]>([])
  const [productPreviews, setProductPreviews] = useState<string[]>([])
  const [uploading, setUploading] = useState(false)

  useEffect(() => {
    if (product) {
      const imagesArray = product.images 
        ? (typeof product.images === 'string' ? JSON.parse(product.images) : product.images)
        : []
      
      setFormData({
        name: product.name || '',
        category: product.category || '',
        description: product.description || '',
        test: product.test || '',
        fest: product.fest || '',
        shoot: product.shoot || '',
        gtd: product.gtd || '',
        discount: product.discount || 0,
        stock: product.stock || 0,
        cover_image: product.cover_image || product.image || '',
        images: imagesArray,
      })
      setCoverFile(null)
      setCoverPreview(null)
      setProductFiles([])
      setProductPreviews([])
    } else {
      setFormData({
        name: '',
        category: '',
        description: '',
        test: '',
        fest: '',
        shoot: '',
        gtd: '',
        discount: 0,
        stock: 0,
        cover_image: '',
        images: [],
      })
      setCoverFile(null)
      setCoverPreview(null)
      setProductFiles([])
      setProductPreviews([])
    }
  }, [product])

  useEffect(() => {
    return () => {
      if (coverPreview) {
        URL.revokeObjectURL(coverPreview)
      }
      productPreviews.forEach(url => URL.revokeObjectURL(url))
    }
  }, [coverPreview, productPreviews])

  const categories = [
    'Genshin Impact',
    'League of Legends',
    'HSR',
    'Valorant',
    'Liên quân',
    'Nhật bình',
    'Áo dài',
    'Áo tất',
    'Váy tiệc'
  ]

  const handleCoverChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0]
    if (file) {
      setCoverFile(file)
      const previewUrl = URL.createObjectURL(file)
      setCoverPreview(previewUrl)
    }
  }

  const handleProductImagesChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const files = Array.from(e.target.files || [])
    if (files.length > 0) {
      setProductFiles(files)
      const previewUrls = files.map(file => URL.createObjectURL(file))
      setProductPreviews(previewUrls)
    }
  }

  const handleRemoveCoverImage = (e: React.MouseEvent) => {
    e.preventDefault()
    e.stopPropagation()
    if (coverPreview) {
      URL.revokeObjectURL(coverPreview)
    }
    setCoverFile(null)
    setCoverPreview(null)
    setFormData(prev => ({ ...prev, cover_image: '' }))
    const fileInput = document.querySelector('input[type="file"][accept="image/*"]:not([multiple])') as HTMLInputElement
    if (fileInput) {
      fileInput.value = ''
    }
  }

  const handleRemoveProductImage = (index: number, e: React.MouseEvent) => {
    e.preventDefault()
    e.stopPropagation()
    if (productPreviews[index]) {
      URL.revokeObjectURL(productPreviews[index])
    }
    const newFiles = productFiles.filter((_, i) => i !== index)
    const newPreviews = productPreviews.filter((_, i) => i !== index)
    setProductFiles(newFiles)
    setProductPreviews(newPreviews)
    if (newFiles.length === 0) {
      const fileInput = document.querySelector('input[type="file"][accept="image/*"][multiple]') as HTMLInputElement
      if (fileInput) {
        fileInput.value = ''
      }
    }
  }

  const handleRemoveExistingProductImage = (index: number, e: React.MouseEvent) => {
    e.preventDefault()
    e.stopPropagation()
    setFormData(prev => {
      const newImages = Array.isArray(prev.images) 
        ? prev.images.filter((_, i) => i !== index)
        : []
      return { ...prev, images: newImages }
    })
  }

  const handleRemoveExistingCoverImage = (e: React.MouseEvent) => {
    e.preventDefault()
    e.stopPropagation()
    setFormData(prev => ({ ...prev, cover_image: '' }))
  }

  const uploadCoverImage = async (file: File): Promise<string> => {
    const formData = new FormData()
    formData.append('image', file)
    
    const response = await fetch('/api/upload_product_image.php', {
      method: 'POST',
      body: formData,
      credentials: 'include'
    })
    
    if (!response.ok) {
      throw new Error('Upload ảnh thất bại')
    }
    
    const data = await response.json()
    return data.image_path || ''
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setUploading(true)
    try {
      let coverImagePath = formData.cover_image || ''
      if (coverFile) {
        coverImagePath = await uploadCoverImage(coverFile)
      }

      let productImages: string[] = Array.isArray(formData.images) ? [...formData.images] : []
      if (productFiles.length > 0) {
        const uploadedImages = await Promise.all(
          productFiles.map(file => uploadCoverImage(file))
        )
        productImages = [...productImages, ...uploadedImages]
      }
      
      const dataToSave = {
        ...formData,
        cover_image: coverImagePath, 
        images: productImages
      }
      onSave(dataToSave)
    } catch (err: any) {
      alert(err.message || 'Lỗi upload ảnh')
    } finally {
      setUploading(false)
    }
  }

  return (
    <div className="modal-overlay" onClick={onClose}>
      <div className="modal-content" onClick={(e) => e.stopPropagation()}>
        <h2>{product ? 'Cập nhật sản phẩm' : 'Thêm sản phẩm mới'}</h2>
        <p style={{ marginBottom: '20px', color: '#666' }}>Điền thông tin sản phẩm bên dưới</p>
        <form onSubmit={handleSubmit}>
          <div className="form-group">
            <label>Tên sản phẩm *</label>
            <input
              type="text"
              value={formData.name}
              onChange={(e) => setFormData({ ...formData, name: e.target.value })}
              placeholder="Nhập tên sản phẩm"
              required
            />
          </div>
          <div className="form-group">
            <label>Phân loại *</label>
            <select
              value={formData.category}
              onChange={(e) => setFormData({ ...formData, category: e.target.value })}
              required
              style={{ width: '100%', padding: '10px', border: '1px solid #ddd', borderRadius: '6px', fontSize: '1rem' }}
            >
              <option value="">-- Chọn phân loại --</option>
              {categories.map(cat => (
                <option key={cat} value={cat}>{cat}</option>
              ))}
            </select>
          </div>
          <div className="form-group">
            <label>Test</label>
            <input
              type="number"
              value={formData.test}
              onChange={(e) => setFormData({ ...formData, test: e.target.value })}
              placeholder="Nhập test"
            />
          </div>
          <div className="form-group">
            <label>Fest</label>
            <input
              type="number"
              value={formData.fest}
              onChange={(e) => setFormData({ ...formData, fest: e.target.value })}
              placeholder="Nhập fest"
            />
          </div>
          <div className="form-group">
            <label>Shoot</label>
            <input
              type="number"
              value={formData.shoot}
              onChange={(e) => setFormData({ ...formData, shoot: e.target.value })}
              placeholder="Nhập shoot"
            />
          </div>
          <div className="form-group">
            <label>GTD</label>
            <input
              type="number"
              value={formData.gtd}
              onChange={(e) => setFormData({ ...formData, gtd: e.target.value })}
              placeholder="Nhập GTD"
            />
          </div>
          <div className="form-group">
            <label>Giảm giá (%)</label>
            <input
              type="number"
              min="0"
              max="100"
              value={formData.discount}
              onChange={(e) => setFormData({ ...formData, discount: Number(e.target.value) })}
              placeholder="Nhập % giảm giá"
            />
          </div>
          <div className="form-group">
            <label>Số lượng</label>
            <input
              type="number"
              min="0"
              value={formData.stock}
              onChange={(e) => setFormData({ ...formData, stock: Number(e.target.value) })}
            />
          </div>
          <div className="form-group">
            <label>Thông tin chi tiết</label>
            <textarea
              value={formData.description}
              onChange={(e) => setFormData({ ...formData, description: e.target.value })}
              rows={4}
              placeholder="Nhập thông tin chi tiết sản phẩm"
            />
          </div>
          <div className="form-group">
            <label>Ảnh bìa (hiển thị ở danh sách sản phẩm)</label>
            <input
              type="file"
              accept="image/*"
              onChange={handleCoverChange}
              style={{ width: '100%', padding: '10px', border: '1px solid #ddd', borderRadius: '6px' }}
            />
            {/* Preview ảnh bìa mới được chọn */}
            {coverPreview && (
              <div style={{ marginTop: '12px', padding: '12px', background: '#f8f9fa', borderRadius: '8px', border: '1px solid #dee2e6', position: 'relative' }}>
                <p style={{ marginBottom: '8px', color: '#495057', fontSize: '0.9rem', fontWeight: '500' }}>Preview ảnh bìa:</p>
                <div style={{ position: 'relative', display: 'inline-block' }}>
                  <img 
                    src={coverPreview} 
                    alt="Ảnh bìa preview" 
                    style={{ 
                      width: '100%', 
                      maxWidth: '300px', 
                      height: 'auto', 
                      maxHeight: '300px', 
                      borderRadius: '8px', 
                      objectFit: 'cover',
                      border: '2px solid #007bff',
                      boxShadow: '0 2px 8px rgba(0,0,0,0.1)'
                    }}
                  />
                  <button
                    type="button"
                    onClick={handleRemoveCoverImage}
                    style={{
                      position: 'absolute',
                      top: '8px',
                      right: '8px',
                      background: 'rgba(220, 53, 69, 0.9)',
                      color: 'white',
                      border: 'none',
                      borderRadius: '50%',
                      width: '32px',
                      height: '32px',
                      cursor: 'pointer',
                      fontSize: '18px',
                      fontWeight: 'bold',
                      display: 'flex',
                      alignItems: 'center',
                      justifyContent: 'center',
                      zIndex: 10,
                      boxShadow: '0 2px 4px rgba(0,0,0,0.2)',
                      transition: 'background 0.2s'
                    }}
                    title="Xóa ảnh bìa"
                    onMouseEnter={(e) => e.currentTarget.style.background = 'rgba(220, 53, 69, 1)'}
                    onMouseLeave={(e) => e.currentTarget.style.background = 'rgba(220, 53, 69, 0.9)'}
                  >
                    ×
                  </button>
                </div>
                <p style={{ marginTop: '8px', color: '#28a745', fontSize: '0.85rem', fontWeight: '500' }}>
                  ✓ Đã chọn: {coverFile?.name}
                </p>
              </div>
            )}
            {/* Hiển thị ảnh bìa hiện tại nếu đang edit và chưa chọn ảnh mới */}
            {formData.cover_image && formData.cover_image.trim() !== '' && !coverFile && (
              <div style={{ marginTop: '12px', padding: '12px', background: '#f8f9fa', borderRadius: '8px', border: '1px solid #dee2e6', position: 'relative' }}>
                <p style={{ marginBottom: '8px', color: '#495057', fontSize: '0.9rem', fontWeight: '500' }}>Ảnh bìa hiện tại:</p>
                <div style={{ position: 'relative', display: 'inline-block' }}>
                  <img 
                    src={formData.cover_image.startsWith('http') ? formData.cover_image : `/api/${formData.cover_image}`} 
                    alt="Ảnh bìa hiện tại" 
                    style={{ 
                      width: '100%', 
                      maxWidth: '300px', 
                      height: 'auto', 
                      maxHeight: '300px', 
                      borderRadius: '8px', 
                      objectFit: 'cover',
                      border: '2px solid #6c757d',
                      boxShadow: '0 2px 8px rgba(0,0,0,0.1)'
                    }}
                  />
                  <button
                    type="button"
                    onClick={handleRemoveExistingCoverImage}
                    style={{
                      position: 'absolute',
                      top: '8px',
                      right: '8px',
                      background: 'rgba(220, 53, 69, 0.9)',
                      color: 'white',
                      border: 'none',
                      borderRadius: '50%',
                      width: '32px',
                      height: '32px',
                      cursor: 'pointer',
                      fontSize: '18px',
                      fontWeight: 'bold',
                      display: 'flex',
                      alignItems: 'center',
                      justifyContent: 'center',
                      zIndex: 10,
                      boxShadow: '0 2px 4px rgba(0,0,0,0.2)',
                      transition: 'background 0.2s'
                    }}
                    title="Xóa ảnh bìa"
                    onMouseEnter={(e) => e.currentTarget.style.background = 'rgba(220, 53, 69, 1)'}
                    onMouseLeave={(e) => e.currentTarget.style.background = 'rgba(220, 53, 69, 0.9)'}
                  >
                    ×
                  </button>
                </div>
              </div>
            )}
          </div>
          <div className="form-group">
            <label>Ảnh sản phẩm (hiển thị ở trang chi tiết, có thể chọn nhiều)</label>
            <input
              type="file"
              accept="image/*"
              multiple
              onChange={handleProductImagesChange}
              style={{ width: '100%', padding: '10px', border: '1px solid #ddd', borderRadius: '6px' }}
            />
            {/* Preview các ảnh sản phẩm mới được chọn */}
            {productPreviews.length > 0 && (
              <div style={{ marginTop: '12px', padding: '12px', background: '#f8f9fa', borderRadius: '8px', border: '1px solid #dee2e6' }}>
                <p style={{ marginBottom: '12px', color: '#495057', fontSize: '0.9rem', fontWeight: '500' }}>
                  Preview ảnh sản phẩm ({productPreviews.length} ảnh):
                </p>
                <div style={{ display: 'flex', gap: '12px', flexWrap: 'wrap' }}>
                  {productPreviews.map((preview, idx) => (
                    <div key={idx} style={{ position: 'relative' }}>
                      <img 
                        src={preview} 
                        alt={`Preview ${idx + 1}`} 
                        style={{ 
                          width: '120px', 
                          height: '120px', 
                          objectFit: 'cover', 
                          borderRadius: '8px', 
                          border: '2px solid #007bff',
                          boxShadow: '0 2px 8px rgba(0,0,0,0.1)'
                        }}
                      />
                      <span style={{
                        position: 'absolute',
                        top: '4px',
                        left: '4px',
                        background: '#007bff',
                        color: 'white',
                        borderRadius: '50%',
                        width: '24px',
                        height: '24px',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        fontSize: '12px',
                        fontWeight: 'bold'
                      }}>
                        {idx + 1}
                      </span>
                      <button
                        type="button"
                        onClick={(e) => handleRemoveProductImage(idx, e)}
                        style={{
                          position: 'absolute',
                          top: '4px',
                          right: '4px',
                          background: 'rgba(220, 53, 69, 0.9)',
                          color: 'white',
                          border: 'none',
                          borderRadius: '50%',
                          width: '24px',
                          height: '24px',
                          cursor: 'pointer',
                          fontSize: '16px',
                          fontWeight: 'bold',
                          display: 'flex',
                          alignItems: 'center',
                          justifyContent: 'center',
                          zIndex: 10,
                          boxShadow: '0 2px 4px rgba(0,0,0,0.2)',
                          transition: 'background 0.2s',
                          lineHeight: '1'
                        }}
                        title="Xóa ảnh"
                        onMouseEnter={(e) => e.currentTarget.style.background = 'rgba(220, 53, 69, 1)'}
                        onMouseLeave={(e) => e.currentTarget.style.background = 'rgba(220, 53, 69, 0.9)'}
                      >
                        ×
                      </button>
                    </div>
                  ))}
                </div>
                <p style={{ marginTop: '12px', color: '#28a745', fontSize: '0.85rem', fontWeight: '500' }}>
                  ✓ Đã chọn {productFiles.length} ảnh: {productFiles.map(f => f.name).join(', ')}
                </p>
              </div>
            )}
            {/* Hiển thị ảnh sản phẩm hiện tại nếu đang edit và chưa chọn ảnh mới */}
            {Array.isArray(formData.images) && formData.images.length > 0 && productFiles.length === 0 && (
              <div style={{ marginTop: '12px', padding: '12px', background: '#f8f9fa', borderRadius: '8px', border: '1px solid #dee2e6' }}>
                <p style={{ marginBottom: '12px', color: '#495057', fontSize: '0.9rem', fontWeight: '500' }}>
                  Ảnh sản phẩm hiện tại ({formData.images.length} ảnh):
                </p>
                <div style={{ display: 'flex', gap: '12px', flexWrap: 'wrap' }}>
                  {formData.images.map((img: string, idx: number) => (
                    <div key={idx} style={{ position: 'relative' }}>
                      <img 
                        src={img.startsWith('http') ? img : `/api/${img}`} 
                        alt={`Ảnh ${idx + 1}`} 
                        style={{ 
                          width: '120px', 
                          height: '120px', 
                          objectFit: 'cover', 
                          borderRadius: '8px', 
                          border: '2px solid #6c757d',
                          boxShadow: '0 2px 8px rgba(0,0,0,0.1)'
                        }}
                      />
                      <button
                        type="button"
                        onClick={(e) => handleRemoveExistingProductImage(idx, e)}
                        style={{
                          position: 'absolute',
                          top: '4px',
                          right: '4px',
                          background: 'rgba(220, 53, 69, 0.9)',
                          color: 'white',
                          border: 'none',
                          borderRadius: '50%',
                          width: '24px',
                          height: '24px',
                          cursor: 'pointer',
                          fontSize: '16px',
                          fontWeight: 'bold',
                          display: 'flex',
                          alignItems: 'center',
                          justifyContent: 'center',
                          zIndex: 10,
                          boxShadow: '0 2px 4px rgba(0,0,0,0.2)',
                          transition: 'background 0.2s',
                          lineHeight: '1'
                        }}
                        title="Xóa ảnh"
                        onMouseEnter={(e) => e.currentTarget.style.background = 'rgba(220, 53, 69, 1)'}
                        onMouseLeave={(e) => e.currentTarget.style.background = 'rgba(220, 53, 69, 0.9)'}
                      >
                        ×
                      </button>
                    </div>
                  ))}
                </div>
              </div>
            )}
          </div>
          <div className="modal-actions">
            <button type="button" onClick={onClose} disabled={uploading}>Hủy</button>
            <button type="submit" disabled={uploading}>{uploading ? 'Đang lưu...' : 'Lưu'}</button>
          </div>
        </form>
      </div>
    </div>
  )
}

export default Products
