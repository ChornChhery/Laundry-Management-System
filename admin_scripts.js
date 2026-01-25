// admin_scripts.js
let bookingChartInstance = null;
let revenueChartInstance = null;

const colorPalette = [
    { bg: 'rgba(54, 162, 235, 0.2)', border: 'rgba(54, 162, 235, 1)' },
    { bg: 'rgba(255, 99, 132, 0.2)', border: 'rgba(255, 99, 132, 1)' },
    { bg: 'rgba(75, 192, 192, 0.2)', border: 'rgba(75, 192, 192, 1)' },
    { bg: 'rgba(255, 206, 86, 0.2)', border: 'rgba(255, 206, 86, 1)' },
    { bg: 'rgba(153, 102, 255, 0.2)', border: 'rgba(153, 102, 255, 1)' },
    { bg: 'rgba(255, 159, 64, 0.2)', border: 'rgba(255, 159, 64, 1)' },
    { bg: 'rgba(199, 199, 199, 0.2)', border: 'rgba(199, 199, 199, 1)' },
    { bg: 'rgba(83, 102, 255, 0.2)', border: 'rgba(83, 102, 255, 1)' },
    { bg: 'rgba(255, 102, 196, 0.2)', border: 'rgba(255, 102, 196, 1)' },
    { bg: 'rgba(102, 255, 178, 0.2)', border: 'rgba(102, 255, 178, 1)' }
];

function getColor(index) {
    return colorPalette[index % colorPalette.length];
}

function updateCharts(data) {
    const bookingCtx = document.getElementById('bookingChart').getContext('2d');
    const revenueCtx = document.getElementById('dailyRevenueChart').getContext('2d');
    
    if (bookingChartInstance) bookingChartInstance.destroy();
    if (revenueChartInstance) revenueChartInstance.destroy();
    
    const userFilter = document.getElementById('userFilter').value;
    
    if (userFilter === 'all' && data.userBookings) {
        // Aggregate data for all users (sum totals per date)
        const aggregatedBookings = [];
        const aggregatedRevenue = [];
        
        data.dates.forEach(date => {
            let totalBookings = 0;
            let totalRevenue = 0;
            
            // Sum all users' bookings and revenue for this date
            for (const [username, bookings] of Object.entries(data.userBookings)) {
                totalBookings += bookings[date] || 0;
                totalRevenue += data.userRevenue[username][date] || 0;
            }
            
            aggregatedBookings.push(totalBookings);
            aggregatedRevenue.push(totalRevenue);
        });
        
        // Create booking chart - BAR CHART
        bookingChartInstance = new Chart(bookingCtx, {
            type: 'bar',
            data: {
                labels: data.dates,
                datasets: [{
                    label: 'Number of Bookings',
                    data: aggregatedBookings,
                    backgroundColor: 'rgba(100, 181, 246, 0.85)',
                    borderColor: 'rgba(66, 165, 245, 1)',
                    borderWidth: 0,
                    borderRadius: 8,
                    borderSkipped: false,
                    barPercentage: 0.7,
                    categoryPercentage: 0.8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 2.2,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        align: 'center',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'rect',
                            font: { size: 12, weight: '500' },
                            padding: 20,
                            color: '#666'
                        }
                    },
                    tooltip: {
                        enabled: true,
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        titleFont: { size: 13 },
                        bodyFont: { size: 12 },
                        padding: 10,
                        cornerRadius: 6,
                        displayColors: false,
                        callbacks: {
                            label: function(context) {
                                return 'Bookings: ' + context.parsed.y;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 2,
                            font: { size: 11 },
                            color: '#666',
                            padding: 8
                        },
                        grid: {
                            color: 'rgba(0, 0, 0, 0.06)',
                            drawBorder: false
                        },
                        border: { display: false }
                    },
                    x: {
                        ticks: {
                            font: { size: 11 },
                            color: '#666',
                            maxRotation: 45,
                            minRotation: 45,
                            padding: 5
                        },
                        grid: { display: false },
                        border: { display: false }
                    }
                },
                layout: {
                    padding: {
                        top: 10,
                        right: 10,
                        bottom: 5,
                        left: 5
                    }
                }
            }
        });
        
        // Create revenue chart - LINE CHART
        revenueChartInstance = new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: data.dates,
                datasets: [{
                    label: 'Revenue (฿)',
                    data: aggregatedRevenue,
                    backgroundColor: 'rgba(77, 208, 225, 0.1)',
                    borderColor: 'rgba(77, 208, 225, 1)',
                    borderWidth: 2,
                    tension: 0,
                    fill: false,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: 'rgba(77, 208, 225, 1)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 1,
                    pointHoverBackgroundColor: 'rgba(77, 208, 225, 1)',
                    pointHoverBorderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 2.2,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        align: 'center',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'rect',
                            font: { size: 12, weight: '500' },
                            padding: 20,
                            color: '#666'
                        }
                    },
                    tooltip: {
                        enabled: true,
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        titleFont: { size: 13 },
                        bodyFont: { size: 12 },
                        padding: 10,
                        cornerRadius: 6,
                        displayColors: false,
                        callbacks: {
                            label: function(context) {
                                return 'Revenue: ฿' + context.parsed.y.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '฿' + value.toLocaleString();
                            },
                            font: { size: 11 },
                            color: '#666',
                            padding: 8
                        },
                        grid: {
                            color: 'rgba(0, 0, 0, 0.06)',
                            drawBorder: false
                        },
                        border: { display: false }
                    },
                    x: {
                        ticks: {
                            font: { size: 11 },
                            color: '#666',
                            maxRotation: 45,
                            minRotation: 45,
                            padding: 5
                        },
                        grid: { display: false },
                        border: { display: false }
                    }
                },
                layout: {
                    padding: {
                        top: 10,
                        right: 10,
                        bottom: 5,
                        left: 5
                    }
                }
            }
        });
        
    } else {
        // Single user view
        // Booking chart - BAR CHART
        bookingChartInstance = new Chart(bookingCtx, {
            type: 'bar',
            data: {
                labels: data.dates,
                datasets: [{
                    label: 'Number of Bookings',
                    data: data.bookings,
                    backgroundColor: 'rgba(100, 181, 246, 0.85)',
                    borderColor: 'rgba(66, 165, 245, 1)',
                    borderWidth: 0,
                    borderRadius: 8,
                    borderSkipped: false,
                    barPercentage: 0.7,
                    categoryPercentage: 0.8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 2.2,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        align: 'center',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'rect',
                            font: { size: 12, weight: '500' },
                            padding: 20,
                            color: '#666'
                        }
                    },
                    tooltip: {
                        enabled: true,
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        titleFont: { size: 13 },
                        bodyFont: { size: 12 },
                        padding: 10,
                        cornerRadius: 6,
                        displayColors: false,
                        callbacks: {
                            label: function(context) {
                                return 'Bookings: ' + context.parsed.y;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 2,
                            font: { size: 11 },
                            color: '#666',
                            padding: 8
                        },
                        grid: {
                            color: 'rgba(0, 0, 0, 0.06)',
                            drawBorder: false
                        },
                        border: { display: false }
                    },
                    x: {
                        ticks: {
                            font: { size: 11 },
                            color: '#666',
                            maxRotation: 45,
                            minRotation: 45,
                            padding: 5
                        },
                        grid: { display: false },
                        border: { display: false }
                    }
                },
                layout: {
                    padding: {
                        top: 10,
                        right: 10,
                        bottom: 5,
                        left: 5
                    }
                }
            }
        });
        
        // Revenue chart - LINE CHART
        revenueChartInstance = new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: data.dates,
                datasets: [{
                    label: 'Revenue (฿)',
                    data: data.revenue,
                    backgroundColor: 'rgba(77, 208, 225, 0.1)',
                    borderColor: 'rgba(77, 208, 225, 1)',
                    borderWidth: 2,
                    tension: 0,
                    fill: false,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: 'rgba(77, 208, 225, 1)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 2.2,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        align: 'center',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'rect',
                            font: { size: 12, weight: '500' },
                            padding: 20,
                            color: '#666'
                        }
                    },
                    tooltip: {
                        enabled: true,
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        titleFont: { size: 13 },
                        bodyFont: { size: 12 },
                        padding: 10,
                        cornerRadius: 6,
                        displayColors: false,
                        callbacks: {
                            label: function(context) {
                                return 'Revenue: ฿' + context.parsed.y.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '฿' + value.toLocaleString();
                            },
                            font: { size: 11 },
                            color: '#666',
                            padding: 8
                        },
                        grid: {
                            color: 'rgba(0, 0, 0, 0.06)',
                            drawBorder: false
                        },
                        border: { display: false }
                    },
                    x: {
                        ticks: {
                            font: { size: 11 },
                            color: '#666',
                            maxRotation: 45,
                            minRotation: 45,
                            padding: 5
                        },
                        grid: { display: false },
                        border: { display: false }
                    }
                },
                layout: {
                    padding: {
                        top: 10,
                        right: 10,
                        bottom: 5,
                        left: 5
                    }
                }
            }
        });
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const sections = document.querySelectorAll('.detail-section');
    const navLinks = document.querySelectorAll('.nav-menu a');

    function showSection(sectionId) {
        sections.forEach(section => section.style.display = 'none');
        document.getElementById(sectionId).style.display = 'block';
    }

    navLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            const sectionId = link.getAttribute('href').substring(1);
            showSection(sectionId);
        });
    });

    const initialSection = window.location.hash.substring(1) || 'machines';
    showSection(initialSection);

    document.getElementById('userSearch').addEventListener('input', function() {
        const searchInput = this.value.toLowerCase().trim();
        const tableRows = document.querySelectorAll('.user-table tbody tr');
        
        tableRows.forEach(row => {
            const rowText = Array.from(row.cells).map(cell => cell.textContent.toLowerCase()).join(' ');
            row.style.display = rowText.includes(searchInput) ? '' : 'none';
        });
    });

    document.getElementById('sortBy').addEventListener('change', function() {
        const sortValue = this.value;
        const tbody = document.querySelector('.user-table tbody');
        const rows = Array.from(tbody.querySelectorAll('tr'));

        rows.sort((a, b) => {
            let aValue, bValue;
            
            switch(sortValue) {
                case 'bookings':
                    aValue = parseInt(a.children[2].textContent);
                    bValue = parseInt(b.children[2].textContent);
                    break;
                case 'spent':
                    aValue = parseInt(a.children[3].textContent.replace('฿', '').replace(',', ''));
                    bValue = parseInt(b.children[3].textContent.replace('฿', '').replace(',', ''));
                    break;
                case 'date':
                    aValue = new Date(a.children[1].textContent);
                    bValue = new Date(b.children[1].textContent);
                    break;
            }
            return bValue - aValue;
        });

        tbody.innerHTML = '';
        rows.forEach(row => tbody.appendChild(row));
    });

    const userCtx = document.getElementById('userActivityChart').getContext('2d');
    new Chart(userCtx, {
        type: 'bar',
        data: {
            labels: window.adminData.userStats.map(u => u.username),
            datasets: [{
                label: 'Total Bookings',
                data: window.adminData.userStats.map(u => u.total_bookings),
                backgroundColor: 'rgba(54, 162, 235, 0.5)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: { display: true, text: 'User Booking Activity', font: { size: 16 } },
                legend: { position: 'bottom' }
            },
            scales: { y: { beginAtZero: true } }
        }
    });
    
    document.getElementById('timeFilter').value = 'all';
    document.getElementById('userFilter').value = 'all';
    
    // Initialize with PHP data first, then load filtered data
    const initialData = {
        dates: window.adminData.chartLabels,
        bookings: window.adminData.bookingData,
        revenue: window.adminData.revenueData
    };
    
    // Show initial data if available
    if (initialData.dates && initialData.dates.length > 0) {
        updateCharts(initialData);
    }
    
    // Then automatically load filtered data (which includes all users)
    setTimeout(() => {
        document.getElementById('applyFilters').click();
    }, 300);
    
    document.getElementById('applyFilters').addEventListener('click', function() {
        const timeFilter = document.getElementById('timeFilter').value;
        const userFilter = document.getElementById('userFilter').value;
        
        document.getElementById('bookingChartLoader').style.display = 'block';
        document.getElementById('revenueChartLoader').style.display = 'block';
        
        fetch('admin.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=get_filtered_data&timeFilter=${timeFilter}&userFilter=${encodeURIComponent(userFilter)}`
        })
        .then(response => response.json())
        .then(data => {
            document.getElementById('bookingChartLoader').style.display = 'none';
            document.getElementById('revenueChartLoader').style.display = 'none';
            updateCharts(data);
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('bookingChartLoader').style.display = 'none';
            document.getElementById('revenueChartLoader').style.display = 'none';
        });
    });
    
    document.getElementById('resetFilters').addEventListener('click', function() {
        document.getElementById('timeFilter').value = 'all';
        document.getElementById('userFilter').value = 'all';
        document.getElementById('applyFilters').click();
    });
});

// Delete machine function
function deleteMachine(machineName) {
    if (confirm(`Are you sure you want to delete "${machineName}"? This machine will be hidden from the UI but the record will remain in the database.`)) {
        fetch('admin.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `action=delete_machine&machine_name=${encodeURIComponent(machineName)}`
        })
        .then(response => {
            console.log('Response status:', response.status);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('Response data:', data);
            if (data.success) {
                alert('Machine deleted successfully! It will be hidden from the UI.');
                // Add a small delay before reload to ensure database update
                setTimeout(() => {
                    location.reload();
                }, 500);
            } else {
                alert('Error: ' + (data.error || 'Failed to delete machine'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to delete machine: ' + error.message);
        });
    }
}