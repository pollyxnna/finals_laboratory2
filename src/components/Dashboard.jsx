import React, { useState, useMemo } from 'react';
import StatsCard from './StatsCard';
import ProductTable from './ProductTable';
import FilterBar from './FilterBar';
import './Dashboard.css';

function Dashboard({ products, onRefresh }) {
  const [filterStatus, setFilterStatus] = useState('all');
  const [searchTerm, setSearchTerm] = useState('');
  const [sortBy, setSortBy] = useState('priority');
  const [sortOrder, setSortOrder] = useState('asc');

  // Calculate statistics
  const stats = useMemo(() => {
    const critical = products.filter(p => p.status === 'critical').length;
    const reorderNow = products.filter(p => p.status === 'reorder_now').length;
    const monitor = products.filter(p => p.status === 'monitor').length;
    const sufficient = products.filter(p => p.status === 'sufficient').length;
    
    const totalValue = products.reduce((sum, p) => sum + (p.current_inventory * 10), 0);
    const avgDaysToStockout = products.reduce((sum, p) => sum + p.days_until_stockout, 0) / products.length;

    return {
      critical,
      reorderNow,
      monitor,
      sufficient,
      total: products.length,
      totalValue,
      avgDaysToStockout: avgDaysToStockout.toFixed(1)
    };
  }, [products]);

  // Filter and sort products
  const filteredProducts = useMemo(() => {
    let filtered = products;

    // Filter by status
    if (filterStatus !== 'all') {
      filtered = filtered.filter(p => p.status === filterStatus);
    }

    // Filter by search term
    if (searchTerm) {
      filtered = filtered.filter(p => 
        p.product_name.toLowerCase().includes(searchTerm.toLowerCase())
      );
    }

    // Sort products
    filtered = [...filtered].sort((a, b) => {
      let compareValue = 0;
      
      switch(sortBy) {
        case 'priority':
          compareValue = a.priority - b.priority;
          break;
        case 'name':
          compareValue = a.product_name.localeCompare(b.product_name);
          break;
        case 'inventory':
          compareValue = a.current_inventory - b.current_inventory;
          break;
        case 'sales':
          compareValue = a.avg_sales_per_week - b.avg_sales_per_week;
          break;
        case 'days':
          compareValue = a.days_until_stockout - b.days_until_stockout;
          break;
        default:
          compareValue = 0;
      }

      return sortOrder === 'asc' ? compareValue : -compareValue;
    });

    return filtered;
  }, [products, filterStatus, searchTerm, sortBy, sortOrder]);

  return (
    <div className="dashboard">
      {/* Statistics Cards */}
      <div className="stats-grid">
        <StatsCard
          title="Critical Stock"
          value={stats.critical}
          icon="🚨"
          color="critical"
          subtitle="Immediate action required"
        />
        <StatsCard
          title="Reorder Now"
          value={stats.reorderNow}
          icon="⚠️"
          color="warning"
          subtitle="Below reorder point"
        />
        <StatsCard
          title="Monitor"
          value={stats.monitor}
          icon="👁️"
          color="monitor"
          subtitle="Watch closely"
        />
        <StatsCard
          title="Sufficient"
          value={stats.sufficient}
          icon="✅"
          color="success"
          subtitle="Stock levels good"
        />
      </div>

      {/* Additional Stats */}
      <div className="secondary-stats">
        <div className="stat-item">
          <span className="stat-label">Total Products</span>
          <span className="stat-value">{stats.total}</span>
        </div>
        <div className="stat-item">
          <span className="stat-label">Avg Days to Stockout</span>
          <span className="stat-value">{stats.avgDaysToStockout}</span>
        </div>
        <div className="stat-item">
          <span className="stat-label">Estimated Inventory Value</span>
          <span className="stat-value">${stats.totalValue.toLocaleString()}</span>
        </div>
      </div>

      {/* Filters */}
      <FilterBar
        filterStatus={filterStatus}
        setFilterStatus={setFilterStatus}
        searchTerm={searchTerm}
        setSearchTerm={setSearchTerm}
        sortBy={sortBy}
        setSortBy={setSortBy}
        sortOrder={sortOrder}
        setSortOrder={setSortOrder}
        onRefresh={onRefresh}
        resultCount={filteredProducts.length}
      />

      {/* Product Table */}
      <ProductTable products={filteredProducts} />
    </div>
  );
}

export default Dashboard;
