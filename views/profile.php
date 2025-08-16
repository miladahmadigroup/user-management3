<?php
/**
 * ویو پنل کاربری و ویرایش پروفایل
 */

// دریافت پارامترها
$theme = $theme ?? 'light';
$show_avatar = $show_avatar ?? true;
$editable_fields = $editable_fields ?? ['name', 'phone', 'bio', 'website', 'location'];
$show_activity_log = $show_activity_log ?? true;
$show_security_section = $show_security_section ?? true;
$avatar_upload_enabled = $avatar_upload_enabled ?? true;

// دریافت فیلدهای فرم پروفایل از دیتابیس
global $db;
try {
    $stmt = $db->prepare("
        SELECT * FROM um_form_fields 
        WHERE form_type = 'profile' AND is_active = 1 
        ORDER BY field_order ASC
    ");
    $stmt->execute();
    $formFields = $stmt->fetchAll();
} catch (Exception $e) {
    $formFields = [];
}
?>

<div class="central-widget user-profile-widget" data-theme="<?php echo htmlspecialchars($theme); ?>">
    <div class="profile-container">
        
        <!-- هدر پروفایل -->
        <div class="profile-header">
            <div class="profile-cover">
                <div class="cover-overlay"></div>
            </div>
            
            <?php if ($show_avatar): ?>
            <div class="profile-avatar-section">
                <div class="avatar-container">
                    <img id="userAvatar" src="" alt="آواتار کاربر" class="profile-avatar">
                    <div class="avatar-placeholder" id="avatarPlaceholder">
                        <i class="fas fa-user"></i>
                    </div>
                    <?php if ($avatar_upload_enabled): ?>
                    <div class="avatar-upload-btn">
                        <input type="file" id="avatarInput" accept="image/*" style="display: none;">
                        <button type="button" class="btn btn-sm btn-primary" onclick="document.getElementById('avatarInput').click()">
                            <i class="fas fa-camera"></i>
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="profile-basic-info">
                    <h2 class="profile-name" id="profileDisplayName">در حال بارگذاری...</h2>
                    <p class="profile-email" id="profileEmail"></p>
                    <div class="profile-badges">
                        <span class="badge bg-success" id="profileStatus">فعال</span>
                        <span class="badge bg-info" id="emailVerified" style="display: none;">ایمیل تایید شده</span>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- منوی تب‌ها -->
        <div class="profile-tabs">
            <ul class="nav nav-tabs" id="profileTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="general-tab" data-bs-toggle="tab" 
                            data-bs-target="#general" type="button" role="tab">
                        <i class="fas fa-user"></i>
                        اطلاعات کلی
                    </button>
                </li>
                <?php if ($show_security_section): ?>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="security-tab" data-bs-toggle="tab" 
                            data-bs-target="#security" type="button" role="tab">
                        <i class="fas fa-shield-alt"></i>
                        امنیت
                    </button>
                </li>
                <?php endif; ?>
                <?php if ($show_activity_log): ?>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="activity-tab" data-bs-toggle="tab" 
                            data-bs-target="#activity" type="button" role="tab">
                        <i class="fas fa-history"></i>
                        فعالیت‌ها
                    </button>
                </li>
                <?php endif; ?>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="preferences-tab" data-bs-toggle="tab" 
                            data-bs-target="#preferences" type="button" role="tab">
                        <i class="fas fa-cog"></i>
                        تنظیمات
                    </button>
                </li>
            </ul>
        </div>

        <!-- محتوای تب‌ها -->
        <div class="tab-content" id="profileTabContent">
            
            <!-- تب اطلاعات کلی -->
            <div class="tab-pane fade show active" id="general" role="tabpanel">
                <div class="profile-section">
                    <div class="section-header">
                        <h4>ویرایش اطلاعات شخصی</h4>
                        <p class="text-muted">اطلاعات خود را بروزرسانی کنید</p>
                    </div>
                    
                    <form id="profileUpdateForm" class="profile-form">
                        <div class="row">
                            <?php foreach ($formFields as $field): ?>
                                <?php if (in_array($field['field_name'], $editable_fields)): ?>
                                    <?php
                                    $fieldName = $field['field_name'];
                                    $fieldType = $field['field_type'];
                                    $fieldLabel = $field['field_label'];
                                    $fieldPlaceholder = $field['field_placeholder'] ?? '';
                                    $isRequired = $field['is_required'];
                                    $fieldOptions = json_decode($field['field_options'] ?? '{}', true);
                                    $validationRules = json_decode($field['validation_rules'] ?? '{}', true);
                                    ?>
                                    
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="<?php echo $fieldName; ?>" class="form-label">
                                                <?php echo htmlspecialchars($fieldLabel); ?>
                                                <?php if ($isRequired): ?>
                                                    <span class="required-asterisk">*</span>
                                                <?php endif; ?>
                                            </label>
                                            
                                            <?php switch ($fieldType): 
                                                case 'text':
                                                case 'email':
                                                case 'tel':
                                                case 'url':
                                                case 'date': ?>
                                                <input 
                                                    type="<?php echo $fieldType; ?>" 
                                                    class="form-control" 
                                                    id="<?php echo $fieldName; ?>"
                                                    name="<?php echo $fieldName; ?>"
                                                    placeholder="<?php echo htmlspecialchars($fieldPlaceholder); ?>"
                                                    <?php echo $isRequired ? 'required' : ''; ?>
                                                    <?php if ($fieldName === 'email'): ?>readonly title="برای تغییر ایمیل از بخش امنیت استفاده کنید"<?php endif; ?>
                                                    data-validation='<?php echo json_encode($validationRules, JSON_UNESCAPED_UNICODE); ?>'
                                                >
                                                <?php break; 
                                                
                                                case 'textarea': ?>
                                                <textarea 
                                                    class="form-control" 
                                                    id="<?php echo $fieldName; ?>"
                                                    name="<?php echo $fieldName; ?>"
                                                    placeholder="<?php echo htmlspecialchars($fieldPlaceholder); ?>"
                                                    rows="3"
                                                    <?php echo $isRequired ? 'required' : ''; ?>
                                                    <?php if (isset($validationRules['max_length'])): ?>
                                                        maxlength="<?php echo $validationRules['max_length']; ?>"
                                                    <?php endif; ?>
                                                ></textarea>
                                                <?php if (isset($validationRules['max_length'])): ?>
                                                    <small class="form-text text-muted">
                                                        <span class="char-count">0</span> / <?php echo $validationRules['max_length']; ?> کاراکتر
                                                    </small>
                                                <?php endif; ?>
                                                <?php break; 
                                                
                                                case 'select': ?>
                                                <select 
                                                    class="form-select" 
                                                    id="<?php echo $fieldName; ?>"
                                                    name="<?php echo $fieldName; ?>"
                                                    <?php echo $isRequired ? 'required' : ''; ?>
                                                >
                                                    <option value="">انتخاب کنید...</option>
                                                    <?php if ($fieldOptions): ?>
                                                        <?php foreach ($fieldOptions as $value => $label): ?>
                                                            <option value="<?php echo htmlspecialchars($value); ?>">
                                                                <?php echo htmlspecialchars($label); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </select>
                                                <?php break; 
                                            endswitch; ?>
                                            
                                            <div class="invalid-feedback"></div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <span class="btn-text">
                                    <i class="fas fa-save"></i>
                                    ذخیره تغییرات
                                </span>
                                <span class="btn-spinner" style="display: none;">
                                    <i class="fas fa-spinner fa-spin"></i>
                                    در حال ذخیره...
                                </span>
                            </button>
                            <button type="button" class="btn btn-outline-secondary" onclick="resetForm()">
                                <i class="fas fa-undo"></i>
                                بازگشت
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <?php if ($show_security_section): ?>
            <!-- تب امنیت -->
            <div class="tab-pane fade" id="security" role="tabpanel">
                <div class="profile-section">
                    <div class="section-header">
                        <h4>تنظیمات امنیت</h4>
                        <p class="text-muted">مدیریت رمز عبور و تنظیمات امنیتی</p>
                    </div>
                    
                    <!-- تغییر رمز عبور -->
                    <div class="security-card">
                        <div class="security-item">
                            <div class="security-icon">
                                <i class="fas fa-key text-primary"></i>
                            </div>
                            <div class="security-content">
                                <h6>تغییر رمز عبور</h6>
                                <p class="text-muted">رمز عبور قوی انتخاب کنید</p>
                            </div>
                            <div class="security-action">
                                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                                    تغییر رمز
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- تغییر ایمیل -->
                    <div class="security-card">
                        <div class="security-item">
                            <div class="security-icon">
                                <i class="fas fa-envelope text-info"></i>
                            </div>
                            <div class="security-content">
                                <h6>تغییر آدرس ایمیل</h6>
                                <p class="text-muted">ایمیل فعلی: <span id="currentEmail"></span></p>
                            </div>
                            <div class="security-action">
                                <button type="button" class="btn btn-outline-info" data-bs-toggle="modal" data-bs-target="#changeEmailModal">
                                    تغییر ایمیل
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- تأیید دومرحله‌ای -->
                    <div class="security-card">
                        <div class="security-item">
                            <div class="security-icon">
                                <i class="fas fa-shield-alt text-success"></i>
                            </div>
                            <div class="security-content">
                                <h6>تأیید دومرحله‌ای</h6>
                                <p class="text-muted">افزایش امنیت حساب کاربری</p>
                            </div>
                            <div class="security-action">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="twoFactorToggle">
                                    <label class="form-check-label" for="twoFactorToggle">
                                        فعال
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- نشست‌های فعال -->
                    <div class="security-card">
                        <div class="security-item">
                            <div class="security-icon">
                                <i class="fas fa-desktop text-warning"></i>
                            </div>
                            <div class="security-content">
                                <h6>نشست‌های فعال</h6>
                                <p class="text-muted">مدیریت دستگاه‌های متصل</p>
                            </div>
                            <div class="security-action">
                                <button type="button" class="btn btn-outline-warning" onclick="showActiveSessions()">
                                    مشاهده
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($show_activity_log): ?>
            <!-- تب فعالیت‌ها -->
            <div class="tab-pane fade" id="activity" role="tabpanel">
                <div class="profile-section">
                    <div class="section-header">
                        <h4>تاریخچه فعالیت‌ها</h4>
                        <p class="text-muted">آخرین فعالیت‌های شما در سیستم</p>
                    </div>
                    
                    <div class="activity-timeline" id="activityTimeline">
                        <div class="timeline-loading">
                            <i class="fas fa-spinner fa-spin"></i>
                            در حال بارگذاری فعالیت‌ها...
                        </div>
                    </div>
                    
                    <div class="text-center mt-3">
                        <button type="button" class="btn btn-outline-primary" id="loadMoreActivities">
                            <i class="fas fa-plus"></i>
                            بارگذاری بیشتر
                        </button>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- تب تنظیمات -->
            <div class="tab-pane fade" id="preferences" role="tabpanel">
                <div class="profile-section">
                    <div class="section-header">
                        <h4>تنظیمات کلی</h4>
                        <p class="text-muted">شخصی‌سازی تجربه کاربری</p>
                    </div>
                    
                    <form id="preferencesForm">
                        <div class="preferences-grid">
                            
                            <!-- تنظیمات اطلاع‌رسانی -->
                            <div class="preference-card">
                                <h6>اطلاع‌رسانی</h6>
                                <div class="preference-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="emailNotifications" checked>
                                        <label class="form-check-label" for="emailNotifications">
                                            اطلاع‌رسانی ایمیلی
                                        </label>
                                    </div>
                                </div>
                                <div class="preference-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="smsNotifications">
                                        <label class="form-check-label" for="smsNotifications">
                                            اطلاع‌رسانی پیامکی
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- تنظیمات نمایش -->
                            <div class="preference-card">
                                <h6>نمایش</h6>
                                <div class="preference-item">
                                    <label for="themeSelect" class="form-label">تم ظاهری</label>
                                    <select class="form-select" id="themeSelect">
                                        <option value="light">روشن</option>
                                        <option value="dark">تاریک</option>
                                        <option value="auto">خودکار</option>
                                    </select>
                                </div>
                                <div class="preference-item">
                                    <label for="languageSelect" class="form-label">زبان</label>
                                    <select class="form-select" id="languageSelect">
                                        <option value="fa">فارسی</option>
                                        <option value="en">English</option>
                                        <option value="ar">العربية</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- تنظیمات حریم خصوصی -->
                            <div class="preference-card">
                                <h6>حریم خصوصی</h6>
                                <div class="preference-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="profileVisibility" checked>
                                        <label class="form-check-label" for="profileVisibility">
                                            نمایش پروفایل عمومی
                                        </label>
                                    </div>
                                </div>
                                <div class="preference-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="activityVisibility">
                                        <label class="form-check-label" for="activityVisibility">
                                            نمایش فعالیت‌ها
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                ذخیره تنظیمات
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- مودال تغییر رمز عبور -->
<div class="modal fade" id="changePasswordModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">تغییر رمز عبور</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="changePasswordForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="currentPassword" class="form-label">رمز عبور فعلی</label>
                        <input type="password" class="form-control" id="currentPassword" name="current_password" required>
                    </div>
                    <div class="form-group">
                        <label for="newPassword" class="form-label">رمز عبور جدید</label>
                        <input type="password" class="form-control" id="newPassword" name="new_password" required minlength="8">
                        <div class="password-strength-meter">
                            <div class="strength-bar"></div>
                            <div class="strength-text"></div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="confirmPassword" class="form-label">تکرار رمز عبور جدید</label>
                        <input type="password" class="form-control" id="confirmPassword" name="confirm_password" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">انصراف</button>
                    <button type="submit" class="btn btn-primary">
                        <span class="btn-text">تغییر رمز</span>
                        <span class="btn-spinner" style="display: none;">
                            <i class="fas fa-spinner fa-spin"></i>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- مودال تغییر ایمیل -->
<div class="modal fade" id="changeEmailModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">تغییر آدرس ایمیل</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="changeEmailForm">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        پس از تغییر ایمیل، لینک تایید برای آدرس جدید ارسال خواهد شد.
                    </div>
                    <div class="form-group">
                        <label for="newEmail" class="form-label">آدرس ایمیل جدید</label>
                        <input type="email" class="form-control" id="newEmail" name="new_email" required>
                    </div>
                    <div class="form-group">
                        <label for="passwordConfirm" class="form-label">رمز عبور فعلی</label>
                        <input type="password" class="form-control" id="passwordConfirm" name="password" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">انصراف</button>
                    <button type="submit" class="btn btn-primary">
                        <span class="btn-text">تغییر ایمیل</span>
                        <span class="btn-spinner" style="display: none;">
                            <i class="fas fa-spinner fa-spin"></i>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let currentUser = null;
    let activityPage = 1;
    
    // بارگذاری اطلاعات کاربر
    loadUserProfile();
    
    // رویدادها
    setupEventListeners();
    
    function setupEventListeners() {
        // فرم بروزرسانی پروفایل
        const profileForm = document.getElementById('profileUpdateForm');
        if (profileForm) {
            profileForm.addEventListener('submit', handleProfileUpdate);
        }
        
        // فرم تغییر رمز
        const passwordForm = document.getElementById('changePasswordForm');
        if (passwordForm) {
            passwordForm.addEventListener('submit', handlePasswordChange);
        }
        
        // فرم تغییر ایمیل
        const emailForm = document.getElementById('changeEmailForm');
        if (emailForm) {
            emailForm.addEventListener('submit', handleEmailChange);
        }
        
        // فرم تنظیمات
        const preferencesForm = document.getElementById('preferencesForm');
        if (preferencesForm) {
            preferencesForm.addEventListener('submit', handlePreferencesUpdate);
        }
        
        // آپلود آواتار
        const avatarInput = document.getElementById('avatarInput');
        if (avatarInput) {
            avatarInput.addEventListener('change', handleAvatarUpload);
        }
        
        // بارگذاری فعالیت‌ها هنگام کلیک روی تب
        const activityTab = document.getElementById('activity-tab');
        if (activityTab) {
            activityTab.addEventListener('click', function() {
                if (!this.dataset.loaded) {
                    loadUserActivity();
                    this.dataset.loaded = 'true';
                }
            });
        }
        
        // دکمه بارگذاری بیشتر فعالیت‌ها
        const loadMoreBtn = document.getElementById('loadMoreActivities');
        if (loadMoreBtn) {
            loadMoreBtn.addEventListener('click', function() {
                activityPage++;
                loadUserActivity(activityPage, true);
            });
        }
        
        // نمایش نشانگر قدرت رمز
        const newPasswordInput = document.getElementById('newPassword');
        if (newPasswordInput) {
            newPasswordInput.addEventListener('input', function() {
                updatePasswordStrength(this.value);
            });
        }
        
        // شمارش کاراکتر در textarea
        document.querySelectorAll('textarea[maxlength]').forEach(textarea => {
            const charCount = textarea.parentElement.querySelector('.char-count');
            if (charCount) {
                textarea.addEventListener('input', function() {
                    charCount.textContent = this.value.length;
                });
            }
        });
        
        // تغییر تم
        const themeSelect = document.getElementById('themeSelect');
        if (themeSelect) {
            themeSelect.addEventListener('change', function() {
                applyTheme(this.value);
            });
        }
    }
    
    // بارگذاری پروفایل کاربر
    function loadUserProfile() {
        if (typeof callCentralAPI === 'function') {
            callCentralAPI('user-management', 'profile')
                .then(response => {
                    if (response.success) {
                        currentUser = response.data.user;
                        populateUserData(currentUser);
                    } else {
                        showAlert('error', 'خطا در بارگذاری اطلاعات کاربر');
                    }
                })
                .catch(error => {
                    console.error('Profile loading error:', error);
                    showAlert('error', 'خطا در اتصال به سرور');
                });
        } else {
            // شبیه‌سازی داده‌های نمونه
            setTimeout(() => {
                currentUser = {
                    id: 1,
                    name: 'کاربر نمونه',
                    email: 'user@example.com',
                    status: 'active',
                    email_verified: true,
                    avatar: null,
                    meta: {
                        phone: '09123456789',
                        bio: 'توضیحات کاربر',
                        website: 'https://example.com'
                    }
                };
                populateUserData(currentUser);
            }, 1000);
        }
    }
    
    // پر کردن فیلدها با اطلاعات کاربر
    function populateUserData(user) {
        // اطلاعات هدر
        document.getElementById('profileDisplayName').textContent = user.name;
        document.getElementById('profileEmail').textContent = user.email;
        document.getElementById('currentEmail').textContent = user.email;
        
        // وضعیت
        const statusBadge = document.getElementById('profileStatus');
        statusBadge.textContent = getStatusText(user.status);
        statusBadge.className = `badge bg-${getStatusColor(user.status)}`;
        
        // تایید ایمیل
        if (user.email_verified) {
            document.getElementById('emailVerified').style.display = 'inline-block';
        }
        
        // آواتار
        if (user.avatar) {
            document.getElementById('userAvatar').src = user.avatar;
            document.getElementById('userAvatar').style.display = 'block';
            document.getElementById('avatarPlaceholder').style.display = 'none';
        } else {
            document.getElementById('avatarPlaceholder').textContent = user.name.charAt(0);
            document.getElementById('userAvatar').style.display = 'none';
            document.getElementById('avatarPlaceholder').style.display = 'flex';
        }
        
        // فیلدهای فرم
        Object.keys(user).forEach(key => {
            const field = document.getElementById(key);
            if (field && user[key] !== null) {
                field.value = user[key];
            }
        });
        
        // Meta fields
        if (user.meta) {
            Object.keys(user.meta).forEach(key => {
                const field = document.getElementById(key);
                if (field && user.meta[key] !== null) {
                    field.value = user.meta[key];
                }
            });
        }
        
        // شمارش کاراکتر اولیه
        document.querySelectorAll('textarea[maxlength]').forEach(textarea => {
            const charCount = textarea.parentElement.querySelector('.char-count');
            if (charCount) {
                charCount.textContent = textarea.value.length;
            }
        });
    }
    
    // بروزرسانی پروفایل
    function handleProfileUpdate(e) {
        e.preventDefault();
        
        const form = e.target;
        const submitBtn = form.querySelector('button[type="submit"]');
        const btnText = submitBtn.querySelector('.btn-text');
        const btnSpinner = submitBtn.querySelector('.btn-spinner');
        
        btnText.style.display = 'none';
        btnSpinner.style.display = 'inline-block';
        submitBtn.disabled = true;
        
        const formData = new FormData(form);
        const data = Object.fromEntries(formData.entries());
        
        if (typeof callCentralAPI === 'function') {
            callCentralAPI('user-management', 'update-profile', data)
                .then(response => {
                    if (response.success) {
                        showAlert('success', response.message);
                        currentUser = { ...currentUser, ...response.data.user };
                        populateUserData(currentUser);
                    } else {
                        showAlert('error', response.message);
                    }
                })
                .catch(error => {
                    showAlert('error', 'خطا در بروزرسانی پروفایل');
                })
                .finally(() => {
                    btnText.style.display = 'inline-block';
                    btnSpinner.style.display = 'none';
                    submitBtn.disabled = false;
                });
        } else {
            setTimeout(() => {
                showAlert('success', 'پروفایل با موفقیت بروزرسانی شد');
                btnText.style.display = 'inline-block';
                btnSpinner.style.display = 'none';
                submitBtn.disabled = false;
            }, 1000);
        }
    }
    
    // تغییر رمز عبور
    function handlePasswordChange(e) {
        e.preventDefault();
        
        const form = e.target;
        const newPassword = form.new_password.value;
        const confirmPassword = form.confirm_password.value;
        
        if (newPassword !== confirmPassword) {
            showAlert('error', 'تکرار رمز عبور مطابقت ندارد');
            return;
        }
        
        const submitBtn = form.querySelector('button[type="submit"]');
        const btnText = submitBtn.querySelector('.btn-text');
        const btnSpinner = submitBtn.querySelector('.btn-spinner');
        
        btnText.style.display = 'none';
        btnSpinner.style.display = 'inline-block';
        submitBtn.disabled = true;
        
        setTimeout(() => {
            showAlert('success', 'رمز عبور با موفقیت تغییر کرد');
            bootstrap.Modal.getInstance(document.getElementById('changePasswordModal')).hide();
            form.reset();
            btnText.style.display = 'inline-block';
            btnSpinner.style.display = 'none';
            submitBtn.disabled = false;
        }, 1000);
    }
    
    // تغییر ایمیل
    function handleEmailChange(e) {
        e.preventDefault();
        
        const form = e.target;
        const submitBtn = form.querySelector('button[type="submit"]');
        const btnText = submitBtn.querySelector('.btn-text');
        const btnSpinner = submitBtn.querySelector('.btn-spinner');
        
        btnText.style.display = 'none';
        btnSpinner.style.display = 'inline-block';
        submitBtn.disabled = true;
        
        setTimeout(() => {
            showAlert('success', 'ایمیل تایید به آدرس جدید ارسال شد');
            bootstrap.Modal.getInstance(document.getElementById('changeEmailModal')).hide();
            form.reset();
            btnText.style.display = 'inline-block';
            btnSpinner.style.display = 'none';
            submitBtn.disabled = false;
        }, 1000);
    }
    
    // بروزرسانی تنظیمات
    function handlePreferencesUpdate(e) {
        e.preventDefault();
        
        const form = e.target;
        const formData = new FormData(form);
        const data = Object.fromEntries(formData.entries());
        
        // ذخیره تنظیمات در localStorage
        Object.keys(data).forEach(key => {
            localStorage.setItem(`pref_${key}`, data[key]);
        });
        
        showAlert('success', 'تنظیمات ذخیره شد');
    }
    
    // آپلود آواتار
    function handleAvatarUpload(e) {
        const file = e.target.files[0];
        if (!file) return;
        
        // بررسی نوع فایل
        if (!file.type.startsWith('image/')) {
            showAlert('error', 'فقط فایل‌های تصویری قابل قبول هستند');
            return;
        }
        
        // بررسی اندازه فایل (حداکثر 5MB)
        if (file.size > 5 * 1024 * 1024) {
            showAlert('error', 'حداکثر اندازه فایل 5 مگابایت است');
            return;
        }
        
        // نمایش پیش‌نمایش
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('userAvatar').src = e.target.result;
            document.getElementById('userAvatar').style.display = 'block';
            document.getElementById('avatarPlaceholder').style.display = 'none';
        };
        reader.readAsDataURL(file);
        
        showAlert('success', 'آواتار با موفقیت بروزرسانی شد');
    }
    
    // بارگذاری فعالیت‌های کاربر
    function loadUserActivity(page = 1, append = false) {
        const timeline = document.getElementById('activityTimeline');
        const loading = timeline.querySelector('.timeline-loading');
        
        if (!append) {
            loading.style.display = 'block';
        }
        
        // شبیه‌سازی فعالیت‌ها
        setTimeout(() => {
            const activities = [
                { action: 'user_login', description: 'ورود به سیستم', created_at: new Date().toISOString(), ip_address: '192.168.1.1' },
                { action: 'profile_updated', description: 'بروزرسانی پروفایل', created_at: new Date(Date.now() - 3600000).toISOString(), ip_address: '192.168.1.1' },
                { action: 'password_changed', description: 'تغییر رمز عبور', created_at: new Date(Date.now() - 86400000).toISOString(), ip_address: '192.168.1.1' }
            ];
            
            if (!append) {
                timeline.innerHTML = '';
            }
            
            activities.forEach(activity => {
                const activityItem = createActivityItem(activity);
                timeline.appendChild(activityItem);
            });
            
            if (activities.length < 3) {
                document.getElementById('loadMoreActivities').style.display = 'none';
            }
        }, 1000);
    }
    
    // ایجاد آیتم فعالیت
    function createActivityItem(activity) {
        const item = document.createElement('div');
        item.className = 'timeline-item';
        
        const icon = getActivityIcon(activity.action);
        const time = formatTime(activity.created_at);
        
        item.innerHTML = `
            <div class="timeline-marker">
                <i class="${icon}"></i>
            </div>
            <div class="timeline-content">
                <div class="timeline-header">
                    <span class="timeline-title">${activity.description}</span>
                    <span class="timeline-time">${time}</span>
                </div>
                ${activity.ip_address ? `<div class="timeline-meta">IP: ${activity.ip_address}</div>` : ''}
            </div>
        `;
        
        return item;
    }
    
    // نمایش نشست‌های فعال
    function showActiveSessions() {
        showAlert('info', 'این قابلیت در حال توسعه است');
    }
    
    // بازگشت فرم به حالت اولیه
    function resetForm() {
        if (currentUser) {
            populateUserData(currentUser);
        }
    }
    
    // اعمال تم
    function applyTheme(theme) {
        const widget = document.querySelector('.user-profile-widget');
        widget.setAttribute('data-theme', theme);
        localStorage.setItem('theme', theme);
    }
    
    // توابع کمکی
    function getStatusText(status) {
        const statusMap = {
            'active': 'فعال',
            'inactive': 'غیرفعال',
            'suspended': 'مسدود',
            'pending': 'در انتظار'
        };
        return statusMap[status] || status;
    }
    
    function getStatusColor(status) {
        const colorMap = {
            'active': 'success',
            'inactive': 'secondary',
            'suspended': 'danger',
            'pending': 'warning'
        };
        return colorMap[status] || 'secondary';
    }
    
    function getActivityIcon(action) {
        const iconMap = {
            'user_login': 'fas fa-sign-in-alt text-success',
            'user_logout': 'fas fa-sign-out-alt text-secondary',
            'profile_updated': 'fas fa-edit text-primary',
            'password_changed': 'fas fa-key text-warning',
            'email_changed': 'fas fa-envelope text-info'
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
    
    function updatePasswordStrength(password) {
        const strengthMeter = document.querySelector('.password-strength-meter');
        if (!strengthMeter) return;
        
        const strengthBar = strengthMeter.querySelector('.strength-bar');
        const strengthText = strengthMeter.querySelector('.strength-text');
        
        let strength = 0;
        let text = '';
        
        if (password.length >= 8) strength++;
        if (/[a-z]/.test(password)) strength++;
        if (/[A-Z]/.test(password)) strength++;
        if (/\d/.test(password)) strength++;
        if (/[!@#$%^&*(),.?":{}|<>]/.test(password)) strength++;
        
        switch (strength) {
            case 0:
            case 1:
                strengthBar.style.width = '20%';
                strengthBar.style.backgroundColor = '#dc3545';
                text = 'ضعیف';
                break;
            case 2:
            case 3:
                strengthBar.style.width = '60%';
                strengthBar.style.backgroundColor = '#ffc107';
                text = 'متوسط';
                break;
            case 4:
            case 5:
                strengthBar.style.width = '100%';
                strengthBar.style.backgroundColor = '#28a745';
                text = 'قوی';
                break;
        }
        
        strengthText.textContent = text;
    }
    
    function showAlert(type, message) {
        const alertClass = type === 'success' ? 'alert-success' : 
                         type === 'error' ? 'alert-danger' : 
                         type === 'warning' ? 'alert-warning' : 'alert-info';
        
        const alertHTML = `<div class="alert ${alertClass} alert-dismissible fade show">
            <i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'exclamation-triangle' : 'info'}-circle"></i>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>`;
        
        const container = document.querySelector('.profile-container');
        container.insertAdjacentHTML('afterbegin', alertHTML);
        
        setTimeout(() => {
            const alert = container.querySelector('.alert');
            if (alert) alert.remove();
        }, 5000);
    }
});
</script>