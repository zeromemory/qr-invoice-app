/**
 * Dashboard Charts and Analytics
 * Uses Chart.js for data visualization
 */

class DashboardCharts {
    constructor(data) {
        this.data = data;
        this.charts = {};
        this.init();
    }

    init() {
        // Set Chart.js defaults
        Chart.defaults.font.family = '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';
        Chart.defaults.color = '#6c757d';

        // Initialize charts
        if (document.getElementById('invoiceTrendChart')) {
            this.createTrendChart();
        }

        if (document.getElementById('statusPieChart')) {
            this.createStatusPieChart();
        }

        if (document.getElementById('revenueChart')) {
            this.createRevenueChart();
        }
    }

    createTrendChart() {
        const ctx = document.getElementById('invoiceTrendChart').getContext('2d');

        // Prepare data
        const labels = this.data.daily.map(d => this.formatDate(d.date));
        const totals = this.data.daily.map(d => parseInt(d.total));
        const accepted = this.data.daily.map(d => parseInt(d.accepted));
        const rejected = this.data.daily.map(d => parseInt(d.rejected));

        this.charts.trend = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Total',
                        data: totals,
                        borderColor: '#3498db',
                        backgroundColor: 'rgba(52, 152, 219, 0.1)',
                        fill: true,
                        tension: 0.4
                    },
                    {
                        label: 'Accepted',
                        data: accepted,
                        borderColor: '#27ae60',
                        backgroundColor: 'transparent',
                        borderDash: [5, 5],
                        tension: 0.4
                    },
                    {
                        label: 'Rejected',
                        data: rejected,
                        borderColor: '#e74c3c',
                        backgroundColor: 'transparent',
                        borderDash: [5, 5],
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: false
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            precision: 0
                        }
                    }
                },
                interaction: {
                    mode: 'nearest',
                    axis: 'x',
                    intersect: false
                }
            }
        });
    }

    createStatusPieChart() {
        const ctx = document.getElementById('statusPieChart').getContext('2d');

        this.charts.status = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'Accepted', 'Rejected'],
                datasets: [{
                    data: [
                        this.data.stats.pending || 0,
                        this.data.stats.accepted || 0,
                        this.data.stats.rejected || 0
                    ],
                    backgroundColor: [
                        '#f39c12',
                        '#27ae60',
                        '#e74c3c'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const value = context.parsed;
                                const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                                return `${context.label}: ${value} (${percentage}%)`;
                            }
                        }
                    }
                },
                cutout: '60%'
            }
        });
    }

    createRevenueChart() {
        const ctx = document.getElementById('revenueChart').getContext('2d');

        // Prepare monthly revenue data
        const labels = this.data.monthly_revenue.map(d => this.formatMonth(d.month));
        const revenue = this.data.monthly_revenue.map(d => parseFloat(d.revenue));

        this.charts.revenue = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Revenue',
                    data: revenue,
                    backgroundColor: 'rgba(52, 152, 219, 0.8)',
                    borderColor: '#3498db',
                    borderWidth: 1,
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return '$' + context.parsed.y.toLocaleString('en-US', {
                                    minimumFractionDigits: 2,
                                    maximumFractionDigits: 2
                                });
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }

    formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    }

    formatMonth(monthString) {
        const [year, month] = monthString.split('-');
        const date = new Date(year, parseInt(month) - 1);
        return date.toLocaleDateString('en-US', { month: 'short', year: '2-digit' });
    }

    // Update charts with new data
    update(newData) {
        this.data = newData;

        // Destroy and recreate charts
        Object.values(this.charts).forEach(chart => chart.destroy());
        this.charts = {};
        this.init();
    }

    // Destroy all charts
    destroy() {
        Object.values(this.charts).forEach(chart => chart.destroy());
        this.charts = {};
    }
}

// Stat counter animation
class StatCounter {
    constructor(element, endValue, duration = 1000) {
        this.element = element;
        this.endValue = parseFloat(endValue);
        this.duration = duration;
        this.isCurrency = element.dataset.currency === 'true';
        this.startTime = null;

        this.animate();
    }

    animate() {
        this.startTime = performance.now();
        requestAnimationFrame(this.step.bind(this));
    }

    step(currentTime) {
        const elapsed = currentTime - this.startTime;
        const progress = Math.min(elapsed / this.duration, 1);

        // Easing function (ease-out)
        const easeProgress = 1 - Math.pow(1 - progress, 3);
        const currentValue = this.endValue * easeProgress;

        // Format value
        if (this.isCurrency) {
            this.element.textContent = '$' + currentValue.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        } else {
            this.element.textContent = Math.floor(currentValue).toLocaleString();
        }

        if (progress < 1) {
            requestAnimationFrame(this.step.bind(this));
        }
    }
}

// Initialize stat counters on page load
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.stat-value[data-count]').forEach(element => {
        new StatCounter(element, element.dataset.count);
    });
});

// Export for use
window.DashboardCharts = DashboardCharts;
window.StatCounter = StatCounter;
