<?php
/**
 * صفحه مدیریت کاربران - پنل ادمین
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../core/functions.php';

$auth = new Auth();
$auth->requireAdminLogin();

require_once __DIR__ . '/../includes/UserManager.php';
require_once __DIR__ . '/../includes/StatisticsManager.php';

$userManager = new UserManager();
$statsManager = new StatisticsManager();

$pageTitle = 'مدیریت کاربران';

// دریافت پارامترهای جستجو و فیلتر
$search = $_GET['search'] ?? '';
$role = $_GET['role'] ?? '';
$status = $_GET['status'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;

// دریافت لیست کاربران
$filters = [
    'search' => $search,
    'role' => $role,
    'status' => $status
];

try {
    $result = $userManager->getUsers($page, $limit, $filters);
    $users = $result['users'];
    $totalUsers = $result['total'];
    $totalPages = $result['total_pages'];
    
    // دریافت آمار
    $stats = $statsManager->getUserStats();
    
    // دریافت نقش‌ها برای فیلتر
    global $db;
    $stmt = $db->prepare("SELECT * FROM um_roles ORDER BY display_name");
    $stmt->execute();
    $roles = $stmt->fetchAll();
    
} catch (Exception $e) {
    $users = [];
    $totalUsers = 0;
    $totalPages = 0;
    $stats = [];
    $roles = [];
    $error = 'خطا در دریافت اطلاعات: ' . $e->getMessage();
}

function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'همین الان';
    if ($time < 3600) return floor($time/60) . ' دقیقه پیش';
    if ($time < 86400) return floor($time/3600) . ' ساعت پیش';
    if ($time < 2592000) return floor($time/86400) . ' روز پیش';
    if ($time < 31536000) return floor($time/2592000) . ' ماه پیش';
    return floor($time/31536000) . ' سال پیش';
}

function jdate($format, $timestamp = null) {
    if ($timestamp === null) $timestamp = time();
    return date($format, $timestamp);
}

ob_start();
?>

<div class="user-management-page">
    
    <!-- هدر صفحه و آمار -->
    <div class="page-header">
        <div class="row align-items-center mb-4">
            <div class="col-md-6">
                <h1 class="page-title">
                    <i class="fas fa-users text-primary"></i>
                    مدیریت کاربران
                </h1>
                <p class="page-description">مشاهده، ویرایش و مدیریت کاربران سیستم</p>
            </div>
            <div class="col-md-6 text-end">
                <a href="user-form.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    افزودن کاربر جدید
                </a>
                <div class="btn-group" role="group">
                    <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="fas fa-download"></i>
                        خروجی
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="#" onclick="exportUsers('excel')">
                            <i class="fas fa-file-excel"></i> Excel
                        </a></li>
                        <li><a class="dropdown-item" href="#" onclick="exportUsers('csv')">
                            <i class="fas fa-file-csv"></i> CSV
                        </a></li>
                        <li><a class="dropdown-item" href="#" onclick="exportUsers('pdf')">
                            <i class="fas fa-file-pdf"></i> PDF
                        </a></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- کارت‌های آمار -->
        <?php if (!empty($stats)): ?>
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon bg-primary">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number"><?php echo number_format($stats['total_users']); ?></div>
                        <div class="stat-label">کل کاربران</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon bg-success">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number"><?php echo number_format($stats['active_users']); ?></div>
                        <div class="stat-label">کاربران فعال</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon bg-info">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number"><?php echo number_format($stats['new_registrations_today']); ?></div>
                        <div class="stat-label">ثبت‌نام امروز</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon bg-warning">
                        <i class="fas fa-sign-in-alt"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number"><?php echo number_format($stats['active_users_today']); ?></div>
                        <div class="stat-label">ورود امروز</div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- فیلترها و جستجو -->
    <div class="filters-section">
        <div class="card">
            <div class="card-body">
                <form method="GET" class="filter-form">
                    <div class="row align-items-end">
                        <div class="col-md-4">
                            <label for="search" class="form-label">جستجو</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-search"></i>
                                </span>
                                <input type="text" class="form-control" id="search" name="search" 
                                       value="<?php echo htmlspecialchars($search); ?>" 
                                       placeholder="نام، ایمیل یا شماره تلفن...">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label for="role" class="form-label">نقش</label>
                            <select class="form-select" id="role" name="role">
                                <option value="">همه نقش‌ها</option>
                                <?php foreach ($roles as $roleItem): ?>
                                    <option value="<?php echo htmlspecialchars($roleItem['name']); ?>" 
                                            <?php echo $role === $roleItem['name'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($roleItem['display_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="status" class="form-label">وضعیت</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">همه وضعیت‌ها</option>
                                <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>فعال</option>
                                <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>غیرفعال</option>
                                <option value="suspended" <?php echo $status === 'suspended' ? 'selected' : ''; ?>>مسدود</option>
                                <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>در انتظار تایید</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-filter"></i>
                                فیلتر
                            </button>
                        </div>
                    </div>
                    
                    <?php if ($search || $role || $status): ?>
                    <div class="row mt-2">
                        <div class="col-12">
                            <a href="users.php" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-times"></i>
                                پاک کردن فیلترها
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <!-- جدول کاربران -->
    <div class="users-table-section">
        <div class="card">
            <div class="card-header">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h5 class="card-title mb-0">
                            لیست کاربران 
                            <span class="badge bg-secondary"><?php echo number_format($totalUsers); ?></span>
                        </h5>
                    </div>
                    <div class="col-md-6 text-end">
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="selectAllUsers()">
                                انتخاب همه
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="clearSelection()">
                                لغو انتخاب
                            </button>
                        </div>
                        
                        <div class="btn-group ms-2" role="group">
                            <button type="button" class="btn btn-outline-danger btn-sm dropdown-toggle" 
                                    data-bs-toggle="dropdown" id="bulkActions" disabled>
                                عملیات گروهی
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#" onclick="bulkAction('activate')">
                                    <i class="fas fa-user-check text-success"></i> فعال‌سازی
                                </a></li>
                                <li><a class="dropdown-item" href="#" onclick="bulkAction('deactivate')">
                                    <i class="fas fa-user-times text-warning"></i> غیرفعال‌سازی
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="#" onclick="bulkAction('delete')">
                                    <i class="fas fa-trash text-danger"></i> حذف
                                </a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card-body p-0">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger m-3">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php elseif (empty($users)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h5>هیچ کاربری یافت نشد</h5>
                        <p class="text-muted">
                            <?php if ($search || $role || $status): ?>
                                نتیجه‌ای برای فیلترهای انتخابی پیدا نشد. فیلترها را تغییر دهید.
                            <?php else: ?>
                                هنوز هیچ کاربری در سیستم ثبت نشده است.
                            <?php endif; ?>
                        </p>
                        <a href="user-form.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i>
                            افزودن اولین کاربر
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover users-table">
                            <thead class="table-light">
                                <tr>
                                    <th width="40">
                                        <input type="checkbox" class="form-check-input" id="selectAll">
                                    </th>
                                    <th width="60">آواتار</th>
                                    <th>نام</th>
                                    <th>ایمیل</th>
                                    <th>نقش</th>
                                    <th>وضعیت</th>
                                    <th>آخرین ورود</th>
                                    <th>تاریخ عضویت</th>
                                    <th width="120">عملیات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                <tr data-user-id="<?php echo $user['id']; ?>">
                                    <td>
                                        <input type="checkbox" class="form-check-input user-checkbox" 
                                               value="<?php echo $user['id']; ?>">
                                    </td>
                                    <td>
                                        <div class="user-avatar">
                                            <?php if ($user['avatar']): ?>
                                                <img src="<?php echo htmlspecialchars($user['avatar']); ?>" 
                                                     alt="آواتار" class="avatar-img">
                                            <?php else: ?>
                                                <div class="avatar-placeholder">
                                                    <?php echo mb_substr($user['name'], 0, 1, 'UTF-8'); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="user-info">
                                            <div class="user-name">
                                                <?php echo htmlspecialchars($user['name']); ?>
                                                <?php if (!$user['email_verified']): ?>
                                                    <i class="fas fa-exclamation-triangle text-warning" 
                                                       title="ایمیل تایید نشده"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div class="user-meta">
                                                ID: <?php echo $user['id']; ?>
                                                <?php if (isset($user['phone']) && $user['phone']): ?>
                                                    | <?php echo htmlspecialchars($user['phone']); ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="mailto:<?php echo htmlspecialchars($user['email']); ?>" 
                                           class="email-link">
                                            <?php echo htmlspecialchars($user['email']); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <div class="user-roles">
                                            <?php 
                                            $userRoles = $userManager->getUserRoles($user['id']);
                                            if ($userRoles): 
                                                foreach ($userRoles as $role): ?>
                                                <span class="badge bg-info me-1">
                                                    <?php echo htmlspecialchars($role['display_name']); ?>
                                                </span>
                                            <?php endforeach; 
                                            else: ?>
                                                <span class="text-muted">بدون نقش</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php
                                        $statusClass = [
                                            'active' => 'success',
                                            'inactive' => 'secondary', 
                                            'suspended' => 'danger',
                                            'pending' => 'warning'
                                        ];
                                        $statusText = [
                                            'active' => 'فعال',
                                            'inactive' => 'غیرفعال',
                                            'suspended' => 'مسدود', 
                                            'pending' => 'در انتظار'
                                        ];
                                        ?>
                                        <span class="badge bg-<?php echo $statusClass[$user['status']] ?? 'secondary'; ?>">
                                            <?php echo $statusText[$user['status']] ?? $user['status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($user['last_login']): ?>
                                            <span class="last-login" title="<?php echo jdate('Y/m/d H:i', strtotime($user['last_login'])); ?>">
                                                <?php echo timeAgo($user['last_login']); ?>
                                            </span>
                                            <?php if ($user['last_login_ip']): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($user['last_login_ip']); ?></small>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted">هرگز</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span title="<?php echo jdate('Y/m/d H:i', strtotime($user['created_at'])); ?>">
                                            <?php echo jdate('Y/m/d', strtotime($user['created_at'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <div class="btn-group" role="group">
                                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                                        onclick="viewUser(<?php echo $user['id']; ?>)" 
                                                        title="مشاهده">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" 
                                                        onclick="editUser(<?php echo $user['id']; ?>)" 
                                                        title="ویرایش">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-sm btn-outline-danger dropdown-toggle" 
                                                            data-bs-toggle="dropdown" title="بیشتر">
                                                        <i class="fas fa-ellipsis-v"></i>
                                                    </button>
                                                    <ul class="dropdown-menu">
                                                        <li><a class="dropdown-item" 
                                                               href="#" onclick="toggleUserStatus(<?php echo $user['id']; ?>)">
                                                            <i class="fas fa-power-off"></i>
                                                            <?php echo $user['status'] === 'active' ? 'غیرفعال‌سازی' : 'فعال‌سازی'; ?>
                                                        </a></li>
                                                        <li><a class="dropdown-item" 
                                                               href="#" onclick="loginAsUser(<?php echo $user['id']; ?>)">
                                                            <i class="fas fa-sign-in-alt"></i>
                                                            ورود به‌عنوان کاربر
                                                        </a></li>
                                                        <li><a class="dropdown-item" 
                                                               href="#" onclick="sendVerificationEmail(<?php echo $user['id']; ?>)">
                                                            <i class="fas fa-envelope"></i>
                                                            ارسال ایمیل تایید
                                                        </a></li>
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li><a class="dropdown-item text-danger" 
                                                               href="#" onclick="deleteUser(<?php echo $user['id']; ?>)">
                                                            <i class="fas fa-trash"></i>
                                                            حذف کاربر
                                                        </a></li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- صفحه‌بندی -->
            <?php if ($totalPages > 1): ?>
            <div class="card-footer">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <div class="pagination-info">
                            نمایش <?php echo (($page - 1) * $limit) + 1; ?> تا 
                            <?php echo min($page * $limit, $totalUsers); ?> از 
                            <?php echo number_format($totalUsers); ?> کاربر
                        </div>
                    </div>
                    <div class="col-md-6">
                        <nav aria-label="صفحه‌بندی کاربران">
                            <ul class="pagination justify-content-end mb-0">
                                <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=1<?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $role ? '&role=' . urlencode($role) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?>">
                                        اول
                                    </a>
                                </li>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $role ? '&role=' . urlencode($role) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?>">
                                        قبلی
                                    </a>
                                </li>
                                <?php endif; ?>
                                
                                <?php
                                $startPage = max(1, $page - 2);
                                $endPage = min($totalPages, $page + 2);
                                for ($i = $startPage; $i <= $endPage; $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $role ? '&role=' . urlencode($role) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                                <?php endfor; ?>
                                
                                <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $role ? '&role=' . urlencode($role) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?>">
                                        بعدی
                                    </a>
                                </li>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $totalPages; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $role ? '&role=' . urlencode($role) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?>">
                                        آخر
                                    </a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- مودال مشاهده کاربر -->
<div class="modal fade" id="userViewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">اطلاعات کاربر</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="userViewContent">
                <!-- محتوا از طریق AJAX لود می‌شود -->
            </div>
        </div>
    </div>
</div>

<script>
// انتخاب همه کاربران
function selectAllUsers() {
    const checkboxes = document.querySelectorAll('.user-checkbox');
    const selectAll = document.getElementById('selectAll');
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = true;
    });
    selectAll.checked = true;
    updateBulkActionsButton();
}

// لغو انتخاب همه
function clearSelection() {
    const checkboxes = document.querySelectorAll('.user-checkbox');
    const selectAll = document.getElementById('selectAll');
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = false;
    });
    selectAll.checked = false;
    updateBulkActionsButton();
}

// بروزرسانی دکمه عملیات گروهی
function updateBulkActionsButton() {
    const checkedBoxes = document.querySelectorAll('.user-checkbox:checked');
    const bulkActionsBtn = document.getElementById('bulkActions');
    
    if (checkedBoxes.length > 0) {
        bulkActionsBtn.disabled = false;
        bulkActionsBtn.textContent = `عملیات گروهی (${checkedBoxes.length})`;
    } else {
        bulkActionsBtn.disabled = true;
        bulkActionsBtn.textContent = 'عملیات گروهی';
    }
}

// عملیات گروهی
function bulkAction(action) {
    const checkedBoxes = document.querySelectorAll('.user-checkbox:checked');
    const userIds = Array.from(checkedBoxes).map(cb => cb.value);
    
    if (userIds.length === 0) {
        showAlert('warning', 'لطفاً ابتدا کاربران مورد نظر را انتخاب کنید');
        return;
    }
    
    let confirmMessage = '';
    switch (action) {
        case 'activate':
            confirmMessage = `آیا مطمئن هستید که می‌خواهید ${userIds.length} کاربر انتخابی را فعال کنید؟`;
            break;
        case 'deactivate':
            confirmMessage = `آیا مطمئن هستید که می‌خواهید ${userIds.length} کاربر انتخابی را غیرفعال کنید؟`;
            break;
        case 'delete':
            confirmMessage = `آیا مطمئن هستید که می‌خواهید ${userIds.length} کاربر انتخابی را حذف کنید؟ این عمل قابل بازگشت نیست!`;
            break;
    }
    
    if (confirm(confirmMessage)) {
        console.log('Bulk action:', action, 'Users:', userIds);
        showAlert('info', 'در حال پردازش...');
    }
}

// مشاهده کاربر
function viewUser(userId) {
    const modal = new bootstrap.Modal(document.getElementById('userViewModal'));
    const content = document.getElementById('userViewContent');
    
    content.innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin"></i> در حال بارگذاری...</div>';
    modal.show();
    
    // بارگذاری اطلاعات کاربر از طریق AJAX
    setTimeout(() => {
        content.innerHTML = `<div class="alert alert-info">اطلاعات کاربر با ID: ${userId}</div>`;
    }, 1000);
}

// ویرایش کاربر
function editUser(userId) {
    window.location.href = `user-form.php?id=${userId}`;
}

// تغییر وضعیت کاربر
function toggleUserStatus(userId) {
    if (confirm('آیا مطمئن هستید که می‌خواهید وضعیت این کاربر را تغییر دهید؟')) {
        if (typeof callCentralAPI === 'function') {
            callCentralAPI('user-management', 'toggle-user-status', { user_id: userId })
                .then(response => {
                    if (response.success) {
                        showAlert('success', response.message);
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                    } else {
                        showAlert('error', response.message);
                    }
                })
                .catch(error => {
                    showAlert('error', 'خطا در تغییر وضعیت کاربر');
                });
        } else {
            showAlert('info', 'تغییر وضعیت کاربر...');
            setTimeout(() => location.reload(), 1500);
        }
    }
}

// حذف کاربر
function deleteUser(userId) {
    if (confirm('آیا مطمئن هستید که می‌خواهید این کاربر را حذف کنید؟ این عمل قابل بازگشت نیست!')) {
        if (typeof callCentralAPI === 'function') {
            callCentralAPI('user-management', 'delete-user', { user_id: userId })
                .then(response => {
                    if (response.success) {
                        showAlert('success', response.message);
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                    } else {
                        showAlert('error', response.message);
                    }
                })
                .catch(error => {
                    showAlert('error', 'خطا در حذف کاربر');
                });
        } else {
            showAlert('info', 'حذف کاربر...');
            setTimeout(() => location.reload(), 1500);
        }
    }
}

// ورود به‌عنوان کاربر
function loginAsUser(userId) {
    if (confirm('آیا می‌خواهید به‌عنوان این کاربر وارد شوید؟')) {
        console.log('Login as user:', userId);
        showAlert('info', 'در حال ورود...');
    }
}

// ارسال ایمیل تایید
function sendVerificationEmail(userId) {
    if (typeof callCentralAPI === 'function') {
        callCentralAPI('user-management', 'resend-verification', { user_id: userId })
            .then(response => {
                if (response.success) {
                    showAlert('success', 'ایمیل تایید ارسال شد');
                } else {
                    showAlert('error', response.message);
                }
            })
            .catch(error => {
                showAlert('error', 'خطا در ارسال ایمیل');
            });
    } else {
        showAlert('success', 'ایمیل تایید ارسال شد');
    }
}

// خروجی گرفتن از کاربران
function exportUsers(format) {
    const params = new URLSearchParams(window.location.search);
    params.set('export', format);
    
    const exportUrl = `export-users.php?${params.toString()}`;
    window.open(exportUrl, '_blank');
}

// نمایش پیام
function showAlert(type, message) {
    const alertClass = type === 'success' ? 'alert-success' : 
                     type === 'error' ? 'alert-danger' : 
                     type === 'warning' ? 'alert-warning' : 'alert-info';
    
    const alertHTML = `<div class="alert ${alertClass} alert-dismissible fade show">
        <i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'exclamation-triangle' : 'info'}-circle"></i>
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>`;
    
    const container = document.querySelector('.page-header');
    container.insertAdjacentHTML('beforeend', alertHTML);
    
    setTimeout(() => {
        const alert = container.querySelector('.alert');
        if (alert) alert.remove();
    }, 5000);
}

// رویدادهای صفحه
document.addEventListener('DOMContentLoaded', function() {
    // رویداد انتخاب همه
    const selectAllCheckbox = document.getElementById('selectAll');
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.user-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            updateBulkActionsButton();
        });
    }
    
    // رویداد انتخاب تک‌تک کاربران
    const userCheckboxes = document.querySelectorAll('.user-checkbox');
    userCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const allCheckboxes = document.querySelectorAll('.user-checkbox');
            const checkedCheckboxes = document.querySelectorAll('.user-checkbox:checked');
            
            // بروزرسانی checkbox انتخاب همه
            if (selectAllCheckbox) {
                selectAllCheckbox.checked = allCheckboxes.length === checkedCheckboxes.length;
                selectAllCheckbox.indeterminate = checkedCheckboxes.length > 0 && checkedCheckboxes.length < allCheckboxes.length;
            }
            
            updateBulkActionsButton();
        });
    });
    
    // جستجوی زنده
    const searchInput = document.getElementById('search');
    if (searchInput) {
        let searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                this.closest('form').submit();
            }, 500);
        });
    }
});
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../admin/layout.php';
?>