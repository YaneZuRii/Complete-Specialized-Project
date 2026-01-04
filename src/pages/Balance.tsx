import React, { useState, useEffect } from 'react';
import { userAPI } from '@/services/api';
import { useAuthStore } from '@/services/store';
import './Balance.css';

interface Transaction {
  id: number;
  user_id: number;
  type: 'credit' | 'debit';
  amount: number;
  balance_after: number;
  description: string;
  created_at: string;
}

const Balance: React.FC = () => {
  const { user } = useAuthStore();
  const [balance, setBalance] = useState<number>(0);
  const [transactions, setTransactions] = useState<Transaction[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    fetchBalance();
    fetchTransactions();
  }, []);

  const fetchBalance = async () => {
    try {
      const response = await userAPI.getProfile();
      console.log('Balance API response:', response.data);
      
      if (response.data.success) {
        let userBalance = 0;
        
        if (response.data.user_balance !== undefined && response.data.user_balance !== null) {
          userBalance = parseFloat(response.data.user_balance);
        } else if (response.data.user?.balance !== undefined && response.data.user.balance !== null) {
          userBalance = parseFloat(response.data.user.balance);
        } else if (user?.balance !== undefined && user.balance !== null) {
          userBalance = parseFloat(user.balance);
        }
        
        console.log('Balance value:', userBalance);
        setBalance(userBalance);
      } else {
        if (user?.balance !== undefined) {
          setBalance(parseFloat(user.balance));
        }
      }
    } catch (error) {
      console.error('Error fetching balance:', error);
      if (user?.balance !== undefined) {
        setBalance(parseFloat(user.balance));
      }
    }
  };

  const fetchTransactions = async () => {
    try {
      setLoading(true);
      const response = await userAPI.getBalance();
      if (response.data.success) {
        // API trả về transactions với các trường: id, user_id, type, amount, balance_after, note, created_at
        const transactionsData = response.data.transactions || [];
        const mappedTransactions = transactionsData.map((t: any) => ({
          id: t.id,
          user_id: t.user_id,
          type: t.type || 'debit',
          amount: Math.abs(parseFloat(t.amount || 0)),
          balance_after: parseFloat(t.balance_after || t.balance || 0),
          description: t.note || t.description || 'Giao dịch',
          created_at: t.created_at || t.date || new Date().toISOString(),
        }));
        setTransactions(mappedTransactions);
      }
    } catch (error) {
      console.error('Error fetching transactions:', error);
    } finally {
      setLoading(false);
    }
  };

  const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('vi-VN', {
      style: 'currency',
      currency: 'VND',
    }).format(amount);
  };

  const formatDate = (dateString: string) => {
    const date = new Date(dateString);
    return date.toLocaleDateString('vi-VN', {
      year: 'numeric',
      month: 'long',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    });
  };

  return (
    <div className="balance-page">
      <div className="balance-container">
        <h1>Số Dư</h1>

        {/* Balance Card */}
        <div className="balance-card">
          <div className="balance-label">Số dư hiện tại</div>
          <div className="balance-amount">{formatCurrency(balance)}</div>
          <div className="balance-info">
            <i className="fas fa-wallet"></i>
            <span>Tài khoản của bạn</span>
          </div>
        </div>

        {/* Transactions List */}
        <div className="transactions-section">
          <h2>Lịch sử giao dịch</h2>
          
          {loading ? (
            <div className="loading">Đang tải...</div>
          ) : transactions.length === 0 ? (
            <div className="no-transactions">
              <p>Bạn chưa có giao dịch nào.</p>
            </div>
          ) : (
            <div className="transactions-list">
              {transactions.map((transaction) => (
                <div
                  key={transaction.id}
                  className={`transaction-item transaction-${transaction.type}`}
                >
                  <div className="transaction-icon">
                    {transaction.type === 'credit' ? (
                      <i className="fas fa-arrow-down"></i>
                    ) : (
                      <i className="fas fa-arrow-up"></i>
                    )}
                  </div>
                  <div className="transaction-content">
                    <div className="transaction-description">
                      {transaction.description}
                    </div>
                    <div className="transaction-date">
                      {formatDate(transaction.created_at)}
                    </div>
                  </div>
                  <div className="transaction-amount">
                    <span className={`amount ${transaction.type}`}>
                      {transaction.type === 'credit' ? '+' : '-'}
                      {formatCurrency(Math.abs(transaction.amount))}
                    </span>
                    <span className="balance-after">
                      Số dư: {formatCurrency(transaction.balance_after)}
                    </span>
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>
      </div>
    </div>
  );
};

export default Balance;

