
let bookingChartInstance = null;
let revenueChartInstance = null;
let latestChartData = null;

function cssVar(name) {
    return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
}

function withAlpha(hex, alpha) {
    const value = hex.replace('#', '');
    const normalized = value.length === 3
        ? value.split('').map(char => char + char).join('')
        : value;
    const number = parseInt(normalized, 16);
    const red = (number >> 16) & 255;
    const green = (number >> 8) & 255;
    const blue = number & 255;
    return 'rgba(' + red + ', ' + green + ', ' + blue + ', ' + alpha + ')';
}

const chartTheme = {
    ink: cssVar('--ink'),
    soft: cssVar('--ink-soft'),
    line: cssVar('--line'),
    accent: cssVar('--accent'),
    accentStrong: cssVar('--accent-strong'),
    success: cssVar('--success'),
    info: cssVar('--info'),
    warning: cssVar('--warning'),
    danger: cssVar('--danger'),
    surface: cssVar('--surface'),
    font: cssVar('--font-sans')
};

Chart.defaults.font.family = chartTheme.font;
Chart.defaults.color = chartTheme.soft;

const colorPalette = [
    chartTheme.accent,
    chartTheme.success,
    chartTheme.info,
    chartTheme.warning,
    chartTheme.danger,
    chartTheme.ink,
    chartTheme.accentStrong,
    chartTheme.soft
].map(color => ({ bg: withAlpha(color, 0.18), border: color }));

function getColor(index) {
    return colorPalette[index % colorPalette.length];
}

function updateCharts(data) {
    latestChartData = data;
    const bookingCtx = document.getElementById('bookingChart').getContext('2d');
    const revenueCtx = document.getElementById('dailyRevenueChart').getContext('2d');
    
    if (bookingChartInstance) bookingChartInstance.destroy();
    if (revenueChartInstance) revenueChartInstance.destroy();
    
    const userFilter = document.getElementById('userFilter').value;
    const tickRotation = data.dates.length > 1 ? 45 : 0;
    
    if (userFilter === 'all' && data.userBookings) {
        
        const aggregatedBookings = [];
        const aggregatedRevenue = [];
        
        data.dates.forEach(date => {
            let totalBookings = 0;
            let totalRevenue = 0;
            
            
            for (const [username, bookings] of Object.entries(data.userBookings)) {
                totalBookings += bookings[date] || 0;
                totalRevenue += data.userRevenue[username][date] || 0;
            }
            
            aggregatedBookings.push(totalBookings);
            aggregatedRevenue.push(totalRevenue);
        });
        
        
        bookingChartInstance = new Chart(bookingCtx, {
            type: 'bar',
            data: {
                labels: data.dates,
                datasets: [{
                    label: 'Number of Bookings',
                    data: aggregatedBookings,
                    backgroundColor: withAlpha(chartTheme.accent, 0.8),
                    borderColor: chartTheme.accent,
                    borderWidth: 0,
                    borderRadius: 8,
                    borderSkipped: false,
                    barPercentage: 0.7,
                    categoryPercentage: 0.8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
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
                            color: chartTheme.soft
                        }
                    },
                    tooltip: {
                        enabled: true,
                        backgroundColor: withAlpha(chartTheme.ink, 0.9),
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
                            color: chartTheme.soft,
                            padding: 8
                        },
                        grid: {
                            color: withAlpha(chartTheme.ink, 0.06),
                            drawBorder: false
                        },
                        border: { display: false }
                    },
                    x: {
                        ticks: {
                            font: { size: 11 },
                            color: chartTheme.soft,
                            maxRotation: tickRotation,
                            minRotation: tickRotation,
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
        
        
        revenueChartInstance = new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: data.dates,
                datasets: [{
                    label: 'Revenue (฿)',
                    data: aggregatedRevenue,
                    backgroundColor: withAlpha(chartTheme.success, 0.1),
                    borderColor: chartTheme.success,
                    borderWidth: 2,
                    tension: 0,
                    fill: false,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: chartTheme.success,
                    pointBorderColor: chartTheme.surface,
                    pointBorderWidth: 1,
                    pointHoverBackgroundColor: chartTheme.success,
                    pointHoverBorderColor: chartTheme.surface
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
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
                            color: chartTheme.soft
                        }
                    },
                    tooltip: {
                        enabled: true,
                        backgroundColor: withAlpha(chartTheme.ink, 0.9),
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
                            color: chartTheme.soft,
                            padding: 8
                        },
                        grid: {
                            color: withAlpha(chartTheme.ink, 0.06),
                            drawBorder: false
                        },
                        border: { display: false }
                    },
                    x: {
                        ticks: {
                            font: { size: 11 },
                            color: chartTheme.soft,
                            maxRotation: tickRotation,
                            minRotation: tickRotation,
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
        
        
        bookingChartInstance = new Chart(bookingCtx, {
            type: 'bar',
            data: {
                labels: data.dates,
                datasets: [{
                    label: 'Number of Bookings',
                    data: data.bookings,
                    backgroundColor: withAlpha(chartTheme.accent, 0.8),
                    borderColor: chartTheme.accent,
                    borderWidth: 0,
                    borderRadius: 8,
                    borderSkipped: false,
                    barPercentage: 0.7,
                    categoryPercentage: 0.8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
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
                            color: chartTheme.soft
                        }
                    },
                    tooltip: {
                        enabled: true,
                        backgroundColor: withAlpha(chartTheme.ink, 0.9),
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
                            color: chartTheme.soft,
                            padding: 8
                        },
                        grid: {
                            color: withAlpha(chartTheme.ink, 0.06),
                            drawBorder: false
                        },
                        border: { display: false }
                    },
                    x: {
                        ticks: {
                            font: { size: 11 },
                            color: chartTheme.soft,
                            maxRotation: tickRotation,
                            minRotation: tickRotation,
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
        
        
        revenueChartInstance = new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: data.dates,
                datasets: [{
                    label: 'Revenue (฿)',
                    data: data.revenue,
                    backgroundColor: withAlpha(chartTheme.success, 0.1),
                    borderColor: chartTheme.success,
                    borderWidth: 2,
                    tension: 0,
                    fill: false,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: chartTheme.success,
                    pointBorderColor: chartTheme.surface,
                    pointBorderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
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
                            color: chartTheme.soft
                        }
                    },
                    tooltip: {
                        enabled: true,
                        backgroundColor: withAlpha(chartTheme.ink, 0.9),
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
                            color: chartTheme.soft,
                            padding: 8
                        },
                        grid: {
                            color: withAlpha(chartTheme.ink, 0.06),
                            drawBorder: false
                        },
                        border: { display: false }
                    },
                    x: {
                        ticks: {
                            font: { size: 11 },
                            color: chartTheme.soft,
                            maxRotation: tickRotation,
                            minRotation: tickRotation,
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
        const target = document.getElementById(sectionId);
        if (!target) return;
        sections.forEach(section => section.style.display = 'none');
        target.style.display = 'block';
        if (sectionId === 'reports') {
            requestAnimationFrame(() => {
                if (latestChartData) updateCharts(latestChartData);
            });
        }
        if (sectionId === 'users') {
            requestAnimationFrame(() => {
                const canvas = document.getElementById('userActivityChart');
                const chart = canvas ? Chart.getChart(canvas) : null;
                if (chart) {
                    chart.resize();
                    chart.update('none');
                }
            });
        }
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
                label: 'Total bookings',
                data: window.adminData.userStats.map(u => u.total_bookings),
                backgroundColor: withAlpha(chartTheme.accent, 0.8),
                borderColor: chartTheme.accent,
                borderWidth: 0,
                borderRadius: 8,
                borderSkipped: false,
                barPercentage: 0.7,
                categoryPercentage: 0.8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    align: 'center',
                    labels: {
                        usePointStyle: true,
                        pointStyle: 'rect',
                        font: { size: 12, weight: '500' },
                        padding: 20,
                        color: chartTheme.soft
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        font: { size: 11 },
                        color: chartTheme.soft,
                        padding: 8
                    },
                    grid: {
                        color: withAlpha(chartTheme.ink, 0.06),
                        drawBorder: false
                    },
                    border: { display: false }
                },
                x: {
                    ticks: {
                        font: { size: 11 },
                        color: chartTheme.soft,
                        maxRotation: 0,
                        minRotation: 0,
                        padding: 5
                    },
                    grid: { display: false },
                    border: { display: false }
                }
            }
        }
    });
    
    document.getElementById('timeFilter').value = 'all';
    document.getElementById('userFilter').value = 'all';
    
    
    const initialData = {
        dates: window.adminData.chartLabels,
        bookings: window.adminData.bookingData,
        revenue: window.adminData.revenueData
    };
    
    
    if (initialData.dates && initialData.dates.length > 0) {
        updateCharts(initialData);
    }
    
    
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