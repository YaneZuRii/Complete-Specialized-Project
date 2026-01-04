import { create } from 'zustand';

interface User {
  id: number;
  fullname: string;
  email: string;
  avatar?: string;
  balance?: number;
  role?: 'khach' | 'nhanvien' | 'admin';
}

interface AuthState {
  user: User | null;
  token: string | null;
  isAuthenticated: boolean;
  isLoading: boolean;
  error: string | null;
  login: (user: User, token: string) => void;
  logout: () => void;
  setUser: (user: User) => void;
  setToken: (token: string) => void;
  setLoading: (loading: boolean) => void;
  setError: (error: string | null) => void;
}

export const useAuthStore = create<AuthState>((set) => ({
  user: localStorage.getItem('user') 
    ? JSON.parse(localStorage.getItem('user')!) 
    : null,
  token: localStorage.getItem('authToken'),
  isAuthenticated: !!localStorage.getItem('authToken'),
  isLoading: false,
  error: null,
  
  login: (user, token) => {
    set({ user, token, isAuthenticated: true, error: null });
    localStorage.setItem('user', JSON.stringify(user));
    localStorage.setItem('authToken', token);
  },
  
  logout: () => {
    set({ user: null, token: null, isAuthenticated: false, error: null });
    localStorage.removeItem('user');
    localStorage.removeItem('authToken');
  },
  
  setUser: (user) => {
    const isAuth = !!user && !!localStorage.getItem('authToken');
    set({ user, isAuthenticated: isAuth });
    if (user) {
      localStorage.setItem('user', JSON.stringify(user));
    } else {
      localStorage.removeItem('user');
    }
  },
  setToken: (token) => {
    set({ token, isAuthenticated: !!token });
    if (token) {
      localStorage.setItem('authToken', token);
    } else {
      localStorage.removeItem('authToken');
      set({ isAuthenticated: false });
    }
  },
  setLoading: (isLoading) => set({ isLoading }),
  setError: (error) => set({ error }),
}));

interface Product {
  id: number;
  name: string;
  price: number;
  description?: string;
  image?: string;
  category?: string;
  stock?: number;
}

interface ProductState {
  products: Product[];
  selectedProduct: Product | null;
  isLoading: boolean;
  error: string | null;
  setProducts: (products: Product[]) => void;
  setSelectedProduct: (product: Product | null) => void;
  setLoading: (loading: boolean) => void;
  setError: (error: string | null) => void;
}

export const useProductStore = create<ProductState>((set) => ({
  products: [],
  selectedProduct: null,
  isLoading: false,
  error: null,
  
  setProducts: (products) => set({ products }),
  setSelectedProduct: (selectedProduct) => set({ selectedProduct }),
  setLoading: (isLoading) => set({ isLoading }),
  setError: (error) => set({ error }),
}));

interface CartItem {
  id: number;
  productId: number;
  name: string;
  rentalPrice: number;
  deposit: number;
  rentalDays: number;
  image?: string;
  category?: string;
}

interface CartState {
  items: CartItem[];
  total: number;
  addItem: (item: CartItem) => void;
  removeItem: (itemId: number) => void;
  updateRentalDays: (itemId: number, rentalDays: number) => void;
  clearCart: () => void;
  calculateTotal: () => void;
}

export const useCartStore = create<CartState>((set, get) => ({
  items: localStorage.getItem('rentalCart')
    ? JSON.parse(localStorage.getItem('rentalCart')!)
    : [],
  total: 0,
  
  addItem: (item) => {
    const items = get().items;
    const existingItem = items.find((i) => i.productId === item.productId);
    
    if (existingItem) {
      existingItem.rentalDays = Math.max(existingItem.rentalDays, item.rentalDays);
    } else {
      items.push(item);
    }
    
    set({ items });
    localStorage.setItem('rentalCart', JSON.stringify(items));
    get().calculateTotal();
  },
  
  removeItem: (itemId) => {
    const items = get().items.filter((i) => i.id !== itemId);
    set({ items });
    localStorage.setItem('rentalCart', JSON.stringify(items));
    get().calculateTotal();
  },
  
  updateRentalDays: (itemId, rentalDays) => {
    const items = get().items;
    const item = items.find((i) => i.id === itemId);
    if (item) {
      item.rentalDays = Math.max(1, rentalDays);
    }
    set({ items });
    localStorage.setItem('rentalCart', JSON.stringify(items));
    get().calculateTotal();
  },
  
  clearCart: () => {
    set({ items: [], total: 0 });
    localStorage.removeItem('rentalCart');
  },
  
  calculateTotal: () => {
    const total = get().items.reduce(
      (sum, item) => sum + (item.rentalPrice * item.rentalDays + item.deposit),
      0
    );
    set({ total });
  },
}));
