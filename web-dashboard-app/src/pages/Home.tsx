import React from 'react';
import Dashboard from '../components/Dashboard/Dashboard';
import Header from '../components/Header/Header';
import Sidebar from '../components/Sidebar/Sidebar';
import './Home.css';

const Home: React.FC = () => {
    return (
        <div className="home">
            <Header />
            <div className="main-content">
                <Sidebar />
                <div className="dashboard">
                    <Dashboard />
                </div>
            </div>
        </div>
    );
};

export default Home;