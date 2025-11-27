import React, { useState, useEffect } from 'react';
import axios from 'axios';
import Dashboard from './components/Dashboard';
import './App.css';

const API_URL = 'http://localhost:8080/api';

function App() {
  const [products, setProducts] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [isSeeding, setIsSeeding] = useState(false);

  const fetchProducts = async () => {
    try {
      setLoading(true);
      setError(null);
      const response = await axios.get(`${API_URL}/products`);
      if (response.data.success) {
        setProducts(response.data.products);
      }
    } catch (err) {
      setError('Failed to fetch products. Make sure the API server is running on port 8080.');
      console.error('Error fetching products:', err);
    } finally {
      setLoading(false);
    }
  };

  const seedDatabase = async () => {
    try {
      setIsSeeding(true);
      const response = await axios.get(`${API_URL}/seed`);
      if (response.data.success) {
        alert(response.data.message);
        await fetchProducts();
      }
    } catch (err) {
      alert('Failed to seed database');
      console.error('Error seeding database:', err);
    } finally {
      setIsSeeding(false);
    }
  };

  useEffect(() => {
    fetchProducts();
  }, []);

  return (
    <div className="App">
      <header className="app-header">
        <div className="container">
          <h1>📦 Inventory Reorder Prediction System</h1>
          <p className="subtitle">Smart inventory management with automated reorder suggestions</p>
        </div>
      </header>

      <main className="container">
        {error && (
          <div className="error-banner">
            <p>{error}</p>
            <div className="error-actions">
              <button onClick={seedDatabase} disabled={isSeeding}>
                {isSeeding ? 'Seeding...' : 'Seed Database (120 products)'}
              </button>
              <button onClick={fetchProducts}>Retry</button>
            </div>
          </div>
        )}

        {loading ? (
          <div className="loading-container">
            <div className="spinner"></div>
            <p>Loading inventory data...</p>
          </div>
        ) : products.length === 0 ? (
          <div className="empty-state">
            <h2>No products found</h2>
            <p>Click the button below to seed the database with sample products.</p>
            <button onClick={seedDatabase} disabled={isSeeding} className="btn-primary">
              {isSeeding ? 'Seeding...' : 'Seed Database (120 products)'}
            </button>
          </div>
        ) : (
          <Dashboard products={products} onRefresh={fetchProducts} />
        )}
      </main>

      <footer className="app-footer">
        <p>© 2025 Inventory Reorder System | Total Products: {products.length}</p>
      </footer>
    </div>
  );
}

export default App;
