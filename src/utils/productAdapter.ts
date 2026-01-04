export interface NormalizedProduct {
  id: number
  name: string
  price: number
  description?: string
  image?: string
  cover_image?: string
  images?: string[] | string
  category?: string
  stock?: number
  test?: number
  fest?: number
  shoot?: number
  gtd?: number
  discount?: number
}

export const mapProductsResponse = (data: any): NormalizedProduct[] => {
  if (!data) return []

  const items = Array.isArray(data)
    ? data
    : data.products || data.data || data.items || data.result || []

  if (!Array.isArray(items)) return []

  return items.map((item: any, index: number) => {
    const rawImages = getPrimaryImage(item)
    const normalized = normalizePriceFields(item)
    
    let imagesArray: string[] | string = item.images || []
    if (typeof imagesArray === 'string') {
      try {
        const parsed = JSON.parse(imagesArray)
        if (Array.isArray(parsed)) {
          imagesArray = parsed
        }
      } catch (e) {
      }
    }
    
    let coverImagePath: string | undefined
    if (item.cover_image) {
      coverImagePath = String(item.cover_image)
      if (!coverImagePath.startsWith('http://') && !coverImagePath.startsWith('https://')) {
        coverImagePath = `/api/${coverImagePath}`
      }
    }

    return {
      id: Number(item.id ?? item.product_id ?? index),
      name: item.name || item.product_name || item.title || 'Sản phẩm',
      price: normalized.price,
      description: item.description || item.mo_ta || item.details || '',
      image: rawImages,
      cover_image: coverImagePath,
      images: imagesArray,
      category: item.category || item.cat_name || item.type || item.theloai,
      stock: Number(item.stock ?? item.quantity ?? item.so_luong ?? 0),
      test: normalized.test,
      fest: normalized.fest,
      shoot: normalized.shoot,
      gtd: normalized.gtd,
      discount: normalized.discount,
    }
  })
}

const normalizePriceFields = (item: any) => {
  const test = Number(item.test ?? 0) || 0
  const fest = Number(item.fest ?? 0) || 0
  const shoot = Number(item.shoot ?? 0) || 0
  const gtd = Number(item.gtd ?? 0) || 0
  const price = Number(item.price ?? 0) || 0
  const discount = Number(item.discount ?? 0) || 0

  const base = gtd > 0 ? gtd : price > 0 ? price : fest > 0 ? fest : test
  return { price: base, test, fest, shoot, gtd, discount }
}

const getPrimaryImage = (item: any): string | undefined => {
  let imagePath: string | undefined

  if (item.cover_image) imagePath = String(item.cover_image)
  else if (item.image) imagePath = String(item.image)
  else {
    const imagesField = item.images

    if (Array.isArray(imagesField) && imagesField.length) {
      imagePath = String(imagesField[0])
    } else if (typeof imagesField === 'string') {
      try {
        const parsed = JSON.parse(imagesField)
        if (Array.isArray(parsed) && parsed.length) {
          imagePath = String(parsed[0])
        }
      } catch (e) {
      }
    }
  }

  if (!imagePath) return undefined

  if (imagePath.startsWith('http://') || imagePath.startsWith('https://')) {
    return imagePath
  }

  return `/api/${imagePath}`
}
