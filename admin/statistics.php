<?php
/**
 * صفحه آمار و گزارشات - پنل ادمین
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../core/functions.php';

$auth = new Auth();
$auth->requireAdminLogin();

require_once __DIR__ . '/../includes/StatisticsManager.php';
require_once __DIR__ . '/../includes/UserManager.php';

$statsManager = new StatisticsManager();
$userManager = new UserManager();

$pageTitle = 'آمار و گزارشات کاربران';

// دریافت آمار
try {
    $userStats = $statsManager->getUserStats();
    $registrationStats = $statsManager->getRegistrationStats('month', 12);
    $loginStats = $statsManager->getLoginStats('day', 30);
    $roleStats = $statsManager->getRoleStats();
    $deviceStats = $statsManager->getDeviceStats(30);
    $securityStats = $statsManager->getSecurityStats(30);
    $performanceStats = $statsManager->getPerformanceStats();
} catch (Exception $e) {
    $error = 'خطا در دریافت آمار: ' . $e->getMessage();
}

function getRoleColor($roleName) {
    $colors = [
        'admin' => '#dc3545',
        'editor' => '#28a745',
        'moderator' => '#17a2b8',
        'user' => '#667eea',
        'subscriber' => '#ffc107'
    ];
    
    return $colors[$roleName] ?? '#6c757d';
}

ob_start();
?>

<div class="statistics-page">
    
    <!-- هدر صفحه -->
    <div class="page-header">
        <div class="row align-items-center mb-4">
            <div class="col-md-6">
                <h1 class="page-title">
                    <i class="fas fa-chart-bar text-primary"></i>
                    آمار و گزارشات
                </h1>
                <p class="page-description">تحلیل جامع فعالیت‌های کاربران و عملکرد سیستم</p>
            </div>
            <div class="col-md-6 text-end">
                <div class="btn-group" role="group">
                    <button type="button" class="btn btn-outline-primary" onclick="refreshStats()">
                        <i class="fas fa-refresh"></i>
                        بروزرسانی
                    </button>
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-success dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="fas fa-download"></i>
                            دریافت گزارش
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="#" onclick="downloadReport('daily')">
                                <i class="fas fa-calendar-day"></i> گزارش روزانه
                            </a></li>
                            <li><a class="dropdown-item" href="#" onclick="downloadReport('weekly')">
                                <i class="fas fa-calendar-week"></i> گزارش هفتگی
                            </a></li>
                            <li><a class="dropdown-item" href="#" onclick="downloadReport('monthly')">
                                <i class="fas fa-calendar-month"></i> گزارش ماهانه
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="#" onclick="downloadReport('custom')">
                                <i class="fas fa-calendar-alt"></i> گزارش سفارشی
                            </a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle"></i>
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php else: ?>

    <!-- کارت‌های آمار کلی -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="stat-card primary">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($userStats['total_users']); ?></div>
                    <div class="stat-label">کل کاربران</div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up"></i>
                        <?php echo $userStats['growth_rate']; ?>% نسبت به ماه قبل
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6">
            <div class="stat-card success">
                <div class="stat-icon">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($userStats['active_users']); ?></div>
                    <div class="stat-label">کاربران فعال</div>
                    <div class="stat-change">
                        <i class="fas fa-percentage"></i>
                        <?php echo round(($userStats['active_users'] / max($userStats['total_users'], 1)) * 100, 1); ?>% از کل
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6">
            <div class="stat-card info">
                <div class="stat-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($userStats['new_registrations_today']); ?></div>
                    <div class="stat-label">ثبت‌نام امروز</div>
                    <div class="stat-change">
                        <i class="fas fa-calendar-month"></i>
                        <?php echo number_format($userStats['new_registrations_this_month']); ?> این ماه
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6">
            <div class="stat-card warning">
                <div class="stat-icon">
                    <i class="fas fa-sign-in-alt"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($userStats['active_users_today']); ?></div>
                    <div class="stat-label">ورود امروز</div>
                    <div class="stat-change">
                        <i class="fas fa-chart-line"></i>
                        میانگین: <?php echo $userStats['avg_daily_logins']; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- نمودارهای اصلی -->
    <div class="row mb-4">
        <!-- نمودار ثبت‌نام‌ها -->
        <div class="col-lg-8">
            <div class="chart-card">
                <div class="chart-header">
                    <h5>آمار ثبت‌نام و ورود</h5>
                    <div class="chart-controls">
                        <div class="btn-group btn-group-sm" role="group">
                            <input type="radio" class="btn-check" name="chartPeriod" id="chart7days" value="7">
                            <label class="btn btn-outline-primary" for="chart7days">7 روز</label>
                            
                            <input type="radio" class="btn-check" name="chartPeriod" id="chart30days" value="30" checked>
                            <label class="btn btn-outline-primary" for="chart30days">30 روز</label>
                            
                            <input type="radio" class="btn-check" name="chartPeriod" id="chart90days" value="90">
                            <label class="btn btn-outline-primary" for="chart90days">90 روز</label>
                        </div>
                    </div>
                </div>
                <div class="chart-body">
                    <canvas id="registrationChart" height="300"></canvas>
                </div>
            </div>
        </div>
        
        <!-- آمار نقش‌ها -->
        <div class="col-lg-4">
            <div class="chart-card">
                <div class="chart-header">
                    <h5>توزیع نقش‌های کاربری</h5>
                </div>
                <div class="chart-body">
                    <canvas id="rolesChart" height="300"></canvas>
                </div>
                <div class="chart-footer">
                    <div class="roles-legend">
                        <?php foreach ($roleStats as $role): ?>
                        <div class="legend-item">
                            <span class="legend-color" style="background-color: <?php echo getRoleColor($role['name']); ?>"></span>
                            <span class="legend-label"><?php echo htmlspecialchars($role['display_name']); ?></span>
                            <span class="legend-value"><?php echo $role['actual_count']; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- جداول تفصیلی -->
    <div class="row mb-4">
        <!-- آمار دستگاه‌ها -->
        <div class="col-lg-4">
            <div class="stats-table-card">
                <div class="card-header">
                    <h6><i class="fas fa-desktop"></i> مرورگرهای محبوب</h6>
                </div>
                <div class="card-body">
                    <div class="stats-list">
                        <?php 
                        $browserColors = ['#4285f4', '#ff6b35', '#00d084', '#ff9500', '#6a1b9a'];
                        $i = 0;
                        foreach ($deviceStats['browsers'] as $browser => $count): 
                        ?>
                        <div class="stats-item">
                            <div class="stats-info">
                                <span class="stats-dot" style="background-color: <?php echo $browserColors[$i % 5]; ?>"></span>
                                <span class="stats-name"><?php echo htmlspecialchars($browser); ?></span>
                            </div>
                            <div class="stats-value">
                                <span class="stats-count"><?php echo number_format($count); ?></span>
                                <span class="stats-percent"><?php echo round(($count / array_sum($deviceStats['browsers'])) * 100, 1); ?>%</span>
                            </div>
                        </div>
                        <?php 
                        $i++;
                        endforeach; 
                        ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- آمار سیستم عامل -->
        <div class="col-lg-4">
            <div class="stats-table-card">
                <div class="card-header">
                    <h6><i class="fas fa-laptop"></i> سیستم‌های عامل</h6>
                </div>
                <div class="card-body">
                    <div class="stats-list">
                        <?php 
                        $osColors = ['#00a1f1', '#f25022', '#7fba00', '#ffb900', '#737373'];
                        $i = 0;
                        foreach ($deviceStats['operating_systems'] as $os => $count): 
                        ?>
                        <div class="stats-item">
                            <div class="stats-info">
                                <span class="stats-dot" style="background-color: <?php echo $osColors[$i % 5]; ?>"></span>
                                <span class="stats-name"><?php echo htmlspecialchars($os); ?></span>
                            </div>
                            <div class="stats-value">
                                <span class="stats-count"><?php echo number_format($count); ?></span>
                                <span class="stats-percent"><?php echo round(($count / array_sum($deviceStats['operating_systems'])) * 100, 1); ?>%</span>
                            </div>
                        </div>
                        <?php 
                        $i++;
                        endforeach; 
                        ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- آمار امنیتی -->
        <div class="col-lg-4">
            <div class="stats-table-card">
                <div class="card-header">
                    <h6><i class="fas fa-shield-alt"></i> وضعیت امنیت</h6>
                </div>
                <div class="card-body">
                    <div class="security-stats">
                        <div class="security-item">
                            <div class="security-icon danger">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div class="security-info">
                                <div class="security-value"><?php echo $securityStats['currently_blocked_ips']; ?></div>
                                <div class="security-label">IP مسدود</div>
                            </div>
                        </div>
                        
                        <div class="security-item">
                            <div class="security-icon warning">
                                <i class="fas fa-user-slash"></i>
                            </div>
                            <div class="security-info">
                                <div class="security-value"><?php echo $securityStats['suspended_users']; ?></div>
                                <div class="security-label">کاربر مسدود</div>
                            </div>
                        </div>
                        
                        <div class="security-item">
                            <div class="security-icon info">
                                <i class="fas fa-key"></i>
                            </div>
                            <div class="security-info">
                                <div class="security-value"><?php echo $securityStats['recent_password_changes']; ?></div>
                                <div class="security-label">تغییر رمز (30 روز)</div>
                            </div>
                        </div>
                        
                        <div class="security-item">
                            <div class="security-icon success">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="security-info">
                                <div class="security-value"><?php echo round(($userStats['active_users'] / max($userStats['total_users'], 1)) * 100, 1); ?>%</div>
                                <div class="security-label">کاربران سالم</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- آخرین فعالیت‌ها -->
    <div class="row">
        <div class="col-12">
            <div class="activity-card">
                <div class="card-header">
                    <h6><i class="fas fa-history"></i> آخرین فعالیت‌های کاربران</h6>
                    <a href="activity-log.php" class="btn btn-sm btn-outline-primary">
                        مشاهده همه
                        <i class="fas fa-arrow-left"></i>
                    </a>
                </div>
                <div class="card-body">
                    <div class="activity-timeline" id="recentActivity">
                        <!-- محتوا از طریق JavaScript لود می‌شود -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php endif; ?>
</div>

<!-- مودال گزارش سفارشی -->
<div class="modal fade" id="customReportModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">گزارش سفارشی</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="customReportForm">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="dateFrom" class="form-label">از تاریخ</label>
                                <input type="date" class="form-control" id="dateFrom" name="date_from" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="dateTo" class="form-label">تا تاریخ</label>
                                <input type="date" class="form-control" id="dateTo" name="date_to" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">بخش‌های گزارش</label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="includeSummary" name="include[]" value="summary" checked>
                            <label class="form-check-label" for="includeSummary">خلاصه آمار</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="includeRegistrations" name="include[]" value="registrations" checked>
                            <label class="form-check-label" for="includeRegistrations">آمار ثبت‌نام</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="includeLogins" name="include[]" value="logins" checked>
                            <label class="form-check-label" for="includeLogins">آمار ورود</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="includeActivity" name="include[]" value="activity">
                            <label class="form-check-label" for="includeActivity">فعالیت‌های کاربران</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="includeSecurity" name="include[]" value="security">
                            <label class="form-check-label" for="includeSecurity">گزارش امنیتی</label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="reportFormat" class="form-label">فرمت گزارش</label>
                        <select class="form-select" id="reportFormat" name="format">
                            <option value="pdf">PDF</option>
                            <option value="excel">Excel</option>
                            <option value="csv">CSV</option>
                            <option value="json">JSON</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">انصراف</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-download"></i>
                        دریافت گزارش
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // داده‌های نمودارها
    const registrationData = <?php echo json_encode($registrationStats); ?>;
    const loginData = <?php echo json_encode($loginStats); ?>;
    const roleData = <?php echo json_encode($roleStats); ?>;
    
    // رنگ‌های نمودار
    const colors = {
        primary: '#667eea',
        success: '#28a745',
        info: '#17a2b8',
        warning: '#ffc107',
        danger: '#dc3545'
    };
    
    initCharts();
    loadRecentActivity();
    setupEventListeners();
    
    function initCharts() {
        // نمودار ثبت‌نام و ورود
        const registrationCtx = document.getElementById('registrationChart').getContext('2d');
        new Chart(registrationCtx, {
            type: 'line',
            data: {
                labels: registrationData.map(item => item.period),
                datasets: [
                    {
                        label: 'ثبت‌نام‌ها',
                        data: registrationData.map(item => item.registrations),
                        borderColor: colors.primary,
                        backgroundColor: colors.primary + '20',
                        fill: true,
                        tension: 0.4
                    },
                    {
                        label: 'تایید شده',
                        data: registrationData.map(item => item.verified_registrations),
                        borderColor: colors.success,
                        backgroundColor: colors.success + '20',
                        fill: false,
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
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
        
        // نمودار نقش‌ها
        const rolesCtx = document.getElementById('rolesChart').getContext('2d');
        new Chart(rolesCtx, {
            type: 'doughnut',
            data: {
                labels: roleData.map(role => role.display_name),
                datasets: [{
                    data: roleData.map(role => role.actual_count),
                    backgroundColor: [
                        colors.primary,
                        colors.success,
                        colors.info,
                        colors.warning,
                        colors.danger,
                        '#6c757d',
                        '#e83e8c',
                        '#fd7e14'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }
    
    function loadRecentActivity() {
        const container = document.getElementById('recentActivity');
        container.innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin"></i> در حال بارگذاری...</div>';
        
        // شبیه‌سازی درخواست API
        setTimeout(() => {
            const sampleActivities = [
                { action: 'user_login', description: 'کاربر علی وارد شد', created_at: new Date().toISOString(), ip_address: '192.168.1.1' },
                { action: 'user_registered', description: 'کاربر جدید ثبت‌نام کرد', created_at: new Date(Date.now() - 3600000).toISOString(), ip_address: '192.168.1.2' },
                { action: 'profile_updated', description: 'پروفایل بروزرسانی شد', created_at: new Date(Date.now() - 7200000).toISOString(), ip_address: '192.168.1.3' }
            ];
            displayActivity(sampleActivities);
        }, 1000);
    }
    
    function displayActivity(activities) {
        const container = document.getElementById('recentActivity');
        let html = '';
        
        activities.forEach(activity => {
            const icon = getActivityIcon(activity.action);
            const time = formatTime(activity.created_at);
            
            html += `
                <div class="activity-item">
                    <div class="activity-icon">
                        <i class="${icon}"></i>
                    </div>
                    <div class="activity-content">
                        <div class="activity-text">${activity.description}</div>
                        <div class="activity-meta">
                            ${time} • ${activity.ip_address}
                        </div>
                    </div>
                </div>
            `;
        });
        
        container.innerHTML = html;
    }
    
    function setupEventListeners() {
        // تغییر دوره نمودار
        document.querySelectorAll('input[name="chartPeriod"]').forEach(radio => {
            radio.addEventListener('change', function() {
                if (this.checked) {
                    updateChartPeriod(this.value);
                }
            });
        });
        
        // فرم گزارش سفارشی
        document.getElementById('customReportForm').addEventListener('submit', function(e) {
            e.preventDefault();
            generateCustomReport();
        });
    }
    
    function updateChartPeriod(days) {
        console.log('Updating chart for', days, 'days');
        // در اینجا می‌توان درخواست Ajax ارسال کرد
    }
    
    function refreshStats() {
        location.reload();
    }
    
    function downloadReport(type) {
        if (type === 'custom') {
            const modal = new bootstrap.Modal(document.getElementById('customReportModal'));
            modal.show();
        } else {
            window.open(`export-report.php?type=${type}`, '_blank');
        }
    }
    
    function generateCustomReport() {
        const form = document.getElementById('customReportForm');
        const formData = new FormData(form);
        
        // تبدیل به query string
        const params = new URLSearchParams();
        for (let [key, value] of formData.entries()) {
            params.append(key, value);
        }
        
        window.open(`export-report.php?${params.toString()}`, '_blank');
        
        const modal = bootstrap.Modal.getInstance(document.getElementById('customReportModal'));
        modal.hide();
    }
    
    // توابع کمکی
    function getActivityIcon(action) {
        const iconMap = {
            'user_login': 'fas fa-sign-in-alt text-success',
            'user_logout': 'fas fa-sign-out-alt text-secondary',
            'user_registered': 'fas fa-user-plus text-primary',
            'profile_updated': 'fas fa-edit text-info',
            'password_changed': 'fas fa-key text-warning',
            'email_verified': 'fas fa-envelope-check text-success',
            'role_assigned': 'fas fa-user-tag text-info'
        };
        return iconMap[action] || 'fas fa-info-circle text-muted';
    }
    
    function formatTime(timestamp) {
        const date = new Date(timestamp);
        const now = new Date();
        const diff = now - date;
        
        if (diff < 60000) return 'همین الان';
        if (diff < 3600000) return Math.floor(diff / 60000) + ' دقیقه پیش';
        if (diff < 86400000) return Math.floor(diff / 3600000) + ' ساعت پیش';
        return Math.floor(diff / 86400000) + ' روز پیش';
    }
});
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../admin/layout.php';
?>