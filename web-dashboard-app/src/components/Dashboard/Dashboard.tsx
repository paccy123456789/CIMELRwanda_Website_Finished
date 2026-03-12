import React from 'react';
import './Dashboard.css';

const Dashboard: React.FC = () => {
    return (
        <div className="dashboard">
            <h1>Dashboard</h1>
            <div className="stats">
                <div className="stat-card">
                    <h2>Total Users</h2>
                    <p>1,234</p>
                </div>
                <div className="stat-card">
                    <h2>Active Users</h2>
                    <p>567</p>
                </div>
                <div className="stat-card">
                    <h2>Revenue</h2>
                    <p>$12,345</p>
                </div>
            </div>
            <div className="charts">
                <h2>Charts</h2>
                {/* Placeholder for charts */}
            </div>
        </div>
    );
};

export default Dashboard;