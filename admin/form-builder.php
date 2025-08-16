<?php
/**
 * صفحه فرم ساز - پنل ادمین
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../core/functions.php';

$auth = new Auth();
$auth->requireAdminLogin();

$pageTitle = 'فرم ساز';

// پردازش درخواست‌ها
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'save_field':
                handleSaveField();
                break;
            case 'delete_field':
                handleDeleteField();
                break;
            case 'update_order':
                handleUpdateOrder();
                break;
        }
    }
}

// دریافت فیلدهای فرم
$formType = $_GET['form'] ?? 'register';
try {
    global $db;
    $stmt = $db->prepare("
        SELECT * FROM um_form_fields 
        WHERE form_type = ? 
        ORDER BY field_order ASC, id ASC
    ");
    $stmt->execute([$formType]);
    $formFields = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $formFields = [];
    $error = 'خطا در دریافت فیلدها: ' . $e->getMessage();
}

function handleSaveField() {
    global $db;
    
    try {
        $data = [
            'form_type' => $_POST['form_type'],
            'field_name' => $_POST['field_name'],
            'field_type' => $_POST['field_type'],
            'field_label' => $_POST['field_label'],
            'field_placeholder' => $_POST['field_placeholder'] ?? '',
            'field_description' => $_POST['field_description'] ?? '',
            'field_options' => $_POST['field_options'] ?? '',
            'default_value' => $_POST['default_value'] ?? '',
            'is_required' => isset($_POST['is_required']) ? 1 : 0,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'field_order' => intval($_POST['field_order']),
            'css_class' => $_POST['css_class'] ?? '',
            'validation_rules' => $_POST['validation_rules'] ?? '{}'
        ];
        
        if (!empty($_POST['field_id'])) {
            // بروزرسانی
            $stmt = $db->prepare("
                UPDATE um_form_fields SET
                field_name = ?, field_type = ?, field_label = ?, 
                field_placeholder = ?, field_description = ?, field_options = ?,
                default_value = ?, is_required = ?, is_active = ?, 
                field_order = ?, css_class = ?, validation_rules = ?
                WHERE id = ?
            ");
            $result = $stmt->execute([
                $data['field_name'], $data['field_type'], $data['field_label'],
                $data['field_placeholder'], $data['field_description'], $data['field_options'],
                $data['default_value'], $data['is_required'], $data['is_active'],
                $data['field_order'], $data['css_class'], $data['validation_rules'],
                $_POST['field_id']
            ]);
            $message = 'فیلد با موفقیت بروزرسانی شد';
        } else {
            // ایجاد جدید
            $stmt = $db->prepare("
                INSERT INTO um_form_fields 
                (form_type, field_name, field_type, field_label, field_placeholder, 
                 field_description, field_options, default_value, is_required, is_active, 
                 field_order, css_class, validation_rules)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $result = $stmt->execute([
                $data['form_type'], $data['field_name'], $data['field_type'],
                $data['field_label'], $data['field_placeholder'], $data['field_description'],
                $data['field_options'], $data['default_value'], $data['is_required'],
                $data['is_active'], $data['field_order'], $data['css_class'],
                $data['validation_rules']
            ]);
            $message = 'فیلد جدید با موفقیت اضافه شد';
        }
        
        if ($result) {
            $_SESSION['success_message'] = $message;
        } else {
            $_SESSION['error_message'] = 'خطا در ذخیره فیلد';
        }
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = 'خطا: ' . $e->getMessage();
    }
    
    header('Location: ?form=' . $data['form_type']);
    exit;
}

function handleDeleteField() {
    global $db;
    
    try {
        $fieldId = intval($_POST['field_id']);
        
        $stmt = $db->prepare("SELECT is_system FROM um_form_fields WHERE id = ?");
        $stmt->execute([$fieldId]);
        $isSystem = $stmt->fetchColumn();
        
        if ($isSystem) {
            $_SESSION['error_message'] = 'فیلدهای سیستمی قابل حذف نیستند';
        } else {
            $stmt = $db->prepare("DELETE FROM um_form_fields WHERE id = ?");
            $result = $stmt->execute([$fieldId]);
            
            if ($result) {
                $_SESSION['success_message'] = 'فیلد با موفقیت حذف شد';
            } else {
                $_SESSION['error_message'] = 'خطا در حذف فیلد';
            }
        }
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = 'خطا: ' . $e->getMessage();
    }
    
    header('Location: ?form=' . $_POST['form_type']);
    exit;
}

function handleUpdateOrder() {
    global $db;
    
    try {
        $orders = json_decode($_POST['field_orders'], true);
        
        $db->beginTransaction();
        
        foreach ($orders as $fieldId => $order) {
            $stmt = $db->prepare("UPDATE um_form_fields SET field_order = ? WHERE id = ?");
            $stmt->execute([$order, $fieldId]);
        }
        
        $db->commit();
        $_SESSION['success_message'] = 'ترتیب فیلدها بروزرسانی شد';
        
    } catch (Exception $e) {
        $db->rollback();
        $_SESSION['error_message'] = 'خطا در بروزرسانی ترتیب: ' . $e->getMessage();
    }
    
    header('Location: ?form=' . $_POST['form_type']);
    exit;
}

function getFieldTypeLabel($type) {
    $labels = [
        'text' => 'متن',
        'email' => 'ایمیل', 
        'password' => 'رمز',
        'tel' => 'تلفن',
        'url' => 'آدرس وب',
        'date' => 'تاریخ',
        'number' => 'عدد',
        'textarea' => 'متن چندخطی',
        'select' => 'لیست',
        'radio' => 'رادیویی',
        'checkbox' => 'چک‌باکس',
        'file' => 'فایل'
    ];
    
    return $labels[$type] ?? $type;
}

ob_start();
?>

<div class="form-builder-page">
    
    <!-- هدر صفحه -->
    <div class="page-header">
        <div class="row align-items-center mb-4">
            <div class="col-md-6">
                <h1 class="page-title">
                    <i class="fas fa-wpforms text-primary"></i>
                    فرم ساز
                </h1>
                <p class="page-description">مدیریت فیلدهای فرم‌های ثبت‌نام، ورود و پروفایل</p>
            </div>
            <div class="col-md-6 text-end">
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#fieldModal">
                    <i class="fas fa-plus"></i>
                    افزودن فیلد جدید
                </button>
            </div>
        </div>

        <!-- نمایش پیام‌ها -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($_SESSION['success_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo htmlspecialchars($_SESSION['error_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
    </div>

    <!-- انتخاب نوع فرم -->
    <div class="form-selector">
        <div class="card">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h5 class="mb-0">انتخاب فرم برای ویرایش:</h5>
                    </div>
                    <div class="col-md-6">
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="formType" id="register" value="register" <?php echo $formType === 'register' ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-primary" for="register">
                                <i class="fas fa-user-plus"></i>
                                ثبت‌نام
                            </label>
                            
                            <input type="radio" class="btn-check" name="formType" id="login" value="login" <?php echo $formType === 'login' ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-primary" for="login">
                                <i class="fas fa-sign-in-alt"></i>
                                ورود
                            </label>
                            
                            <input type="radio" class="btn-check" name="formType" id="profile" value="profile" <?php echo $formType === 'profile' ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-primary" for="profile">
                                <i class="fas fa-user-edit"></i>
                                پروفایل
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- فیلدهای فرم -->
    <div class="row">
        <!-- لیست فیلدها -->
        <div class="col-lg-8">
            <div class="fields-list-card">
                <div class="card-header">
                    <h5>
                        <i class="fas fa-list"></i>
                        فیلدهای فرم <?php echo $formType === 'register' ? 'ثبت‌نام' : ($formType === 'login' ? 'ورود' : 'پروفایل'); ?>
                    </h5>
                    <div class="header-actions">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="previewForm()">
                            <i class="fas fa-eye"></i>
                            پیش‌نمایش
                        </button>
                        <button type="button" class="btn btn-sm btn-success" onclick="saveFieldOrder()">
                            <i class="fas fa-save"></i>
                            ذخیره ترتیب
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (empty($formFields)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">
                                <i class="fas fa-wpforms"></i>
                            </div>
                            <h5>هیچ فیلدی وجود ندارد</h5>
                            <p class="text-muted">برای شروع، فیلد جدیدی اضافه کنید</p>
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#fieldModal">
                                <i class="fas fa-plus"></i>
                                افزودن اولین فیلد
                            </button>
                        </div>
                    <?php else: ?>
                        <div id="fieldsList" class="fields-container">
                            <?php foreach ($formFields as $field): ?>
                                <div class="field-item" data-field-id="<?php echo $field['id']; ?>">
                                    <div class="field-handle">
                                        <i class="fas fa-grip-vertical"></i>
                                    </div>
                                    
                                    <div class="field-info">
                                        <div class="field-header">
                                            <div class="field-name">
                                                <span class="field-label"><?php echo htmlspecialchars($field['field_label']); ?></span>
                                                <span class="field-type-badge"><?php echo getFieldTypeLabel($field['field_type']); ?></span>
                                                <?php if ($field['is_required']): ?>
                                                    <span class="badge bg-danger">الزامی</span>
                                                <?php endif; ?>
                                                <?php if (!$field['is_active']): ?>
                                                    <span class="badge bg-secondary">غیرفعال</span>
                                                <?php endif; ?>
                                                <?php if ($field['is_system']): ?>
                                                    <span class="badge bg-info">سیستمی</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="field-actions">
                                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="editField(<?php echo $field['id']; ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-success" onclick="toggleField(<?php echo $field['id']; ?>, <?php echo $field['is_active'] ? 'false' : 'true'; ?>)">
                                                    <i class="fas fa-<?php echo $field['is_active'] ? 'eye-slash' : 'eye'; ?>"></i>
                                                </button>
                                                <?php if (!$field['is_system']): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteField(<?php echo $field['id']; ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <div class="field-details">
                                            <div class="detail-item">
                                                <strong>نام فیلد:</strong> <?php echo htmlspecialchars($field['field_name']); ?>
                                            </div>
                                            <?php if ($field['field_placeholder']): ?>
                                                <div class="detail-item">
                                                    <strong>Placeholder:</strong> <?php echo htmlspecialchars($field['field_placeholder']); ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($field['field_description']): ?>
                                                <div class="detail-item">
                                                    <strong>توضیحات:</strong> <?php echo htmlspecialchars($field['field_description']); ?>
                                                </div>
                                            <?php endif; ?>
                                            <div class="detail-item">
                                                <strong>ترتیب:</strong> <?php echo $field['field_order']; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- پیش‌نمایش فرم -->
        <div class="col-lg-4">
            <div class="preview-card">
                <div class="card-header">
                    <h5>
                        <i class="fas fa-eye"></i>
                        پیش‌نمایش فرم
                    </h5>
                </div>
                <div class="card-body">
                    <div id="formPreview" class="form-preview">
                        <!-- پیش‌نمایش فرم -->
                    </div>
                </div>
                <div class="card-footer">
                    <small class="text-muted">
                        <i class="fas fa-info-circle"></i>
                        این پیش‌نمایش نحوه نمایش فرم در اپ‌های کلاینت را نشان می‌دهد
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- مودال افزودن/ویرایش فیلد -->
<div class="modal fade" id="fieldModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="fieldModalTitle">افزودن فیلد جدید</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="fieldForm" method="POST">
                <input type="hidden" name="action" value="save_field">
                <input type="hidden" name="field_id" id="fieldId">
                <input type="hidden" name="form_type" id="fieldFormType" value="<?php echo $formType; ?>">
                
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="fieldName" class="form-label">نام فیلد <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="fieldName" name="field_name" required>
                                <small class="form-text text-muted">نام یکتا برای فیلد (فقط حروف انگلیسی و underscore)</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="fieldType" class="form-label">نوع فیلد <span class="text-danger">*</span></label>
                                <select class="form-select" id="fieldType" name="field_type" required>
                                    <option value="">انتخاب کنید...</option>
                                    <option value="text">متن</option>
                                    <option value="email">ایمیل</option>
                                    <option value="password">رمز عبور</option>
                                    <option value="tel">شماره تلفن</option>
                                    <option value="url">آدرس وب</option>
                                    <option value="date">تاریخ</option>
                                    <option value="number">عدد</option>
                                    <option value="textarea">متن چندخطی</option>
                                    <option value="select">لیست کشویی</option>
                                    <option value="radio">دکمه رادیویی</option>
                                    <option value="checkbox">چک‌باکس</option>
                                    <option value="file">فایل</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="fieldLabel" class="form-label">برچسب فیلد <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="fieldLabel" name="field_label" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="fieldPlaceholder" class="form-label">Placeholder</label>
                                <input type="text" class="form-control" id="fieldPlaceholder" name="field_placeholder">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="fieldDescription" class="form-label">توضیحات</label>
                        <textarea class="form-control" id="fieldDescription" name="field_description" rows="2"></textarea>
                    </div>
                    
                    <div id="fieldOptionsContainer" class="form-group" style="display: none;">
                        <label for="fieldOptions" class="form-label">گزینه‌ها</label>
                        <textarea class="form-control" id="fieldOptions" name="field_options" rows="3" placeholder='{"value1": "برچسب 1", "value2": "برچسب 2"}'></textarea>
                        <small class="form-text text-muted">گزینه‌ها را به فرمت JSON وارد کنید</small>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="defaultValue" class="form-label">مقدار پیش‌فرض</label>
                                <input type="text" class="form-control" id="defaultValue" name="default_value">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="fieldOrder" class="form-label">ترتیب</label>
                                <input type="number" class="form-control" id="fieldOrder" name="field_order" min="0">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="cssClass" class="form-label">کلاس CSS</label>
                        <input type="text" class="form-control" id="cssClass" name="css_class" placeholder="custom-class another-class">
                    </div>
                    
                    <div class="form-group">
                        <label for="validationRules" class="form-label">قوانین اعتبارسنجی</label>
                        <textarea class="form-control" id="validationRules" name="validation_rules" rows="3" placeholder='{"min_length": 2, "max_length": 100}'></textarea>
                        <small class="form-text text-muted">قوانین را به فرمت JSON وارد کنید</small>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="isRequired" name="is_required">
                                <label class="form-check-label" for="isRequired">
                                    فیلد الزامی
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="isActive" name="is_active" checked>
                                <label class="form-check-label" for="isActive">
                                    فعال
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">انصراف</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        ذخیره فیلد
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.0/Sortable.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    initializeSortable();
    updateFormPreview();
    setupEventListeners();
    
    function initializeSortable() {
        const fieldsList = document.getElementById('fieldsList');
        if (fieldsList) {
            new Sortable(fieldsList, {
                handle: '.field-handle',
                animation: 150,
                ghostClass: 'sortable-ghost',
                chosenClass: 'sortable-chosen',
                dragClass: 'sortable-drag',
                onEnd: function(evt) {
                    updateFieldOrder();
                }
            });
        }
    }
    
    function setupEventListeners() {
        // تغییر نوع فرم
        document.querySelectorAll('input[name="formType"]').forEach(radio => {
            radio.addEventListener('change', function() {
                if (this.checked) {
                    window.location.href = '?form=' + this.value;
                }
            });
        });
        
        // تغییر نوع فیلد
        document.getElementById('fieldType').addEventListener('change', function() {
            toggleFieldOptions(this.value);
        });
        
        // اعتبارسنجی نام فیلد
        document.getElementById('fieldName').addEventListener('input', function() {
            this.value = this.value.toLowerCase().replace(/[^a-z0-9_]/g, '');
        });
    }
    
    function toggleFieldOptions(fieldType) {
        const optionsContainer = document.getElementById('fieldOptionsContainer');
        const showOptions = ['select', 'radio', 'checkbox'].includes(fieldType);
        optionsContainer.style.display = showOptions ? 'block' : 'none';
    }
    
    function updateFieldOrder() {
        const fieldItems = document.querySelectorAll('.field-item');
        const orders = {};
        
        fieldItems.forEach((item, index) => {
            const fieldId = item.dataset.fieldId;
            orders[fieldId] = index + 1;
        });
    }
    
    function updateFormPreview() {
        const formType = '<?php echo $formType; ?>';
        const fields = <?php echo json_encode($formFields); ?>;
        
        let html = '<form class="preview-form">';
        
        fields.forEach(field => {
            if (!field.is_active) return;
            
            html += '<div class="mb-3">';
            
            if (field.field_type !== 'checkbox') {
                html += `<label class="form-label">${field.field_label}`;
                if (field.is_required) {
                    html += ' <span class="text-danger">*</span>';
                }
                html += '</label>';
            }
            
            switch (field.field_type) {
                case 'text':
                case 'email':
                case 'tel':
                case 'url':
                case 'date':
                case 'number':
                    html += `<input type="${field.field_type}" class="form-control" placeholder="${field.field_placeholder || ''}" ${field.is_required ? 'required' : ''}>`;
                    break;
                    
                case 'password':
                    html += `<input type="password" class="form-control" placeholder="${field.field_placeholder || ''}" ${field.is_required ? 'required' : ''}>`;
                    break;
                    
                case 'textarea':
                    html += `<textarea class="form-control" rows="3" placeholder="${field.field_placeholder || ''}" ${field.is_required ? 'required' : ''}></textarea>`;
                    break;
                    
                case 'select':
                    html += '<select class="form-select">';
                    html += '<option value="">انتخاب کنید...</option>';
                    if (field.field_options) {
                        try {
                            const options = JSON.parse(field.field_options);
                            Object.entries(options).forEach(([value, label]) => {
                                html += `<option value="${value}">${label}</option>`;
                            });
                        } catch (e) {}
                    }
                    html += '</select>';
                    break;
                    
                case 'checkbox':
                    html += '<div class="form-check">';
                    html += `<input type="checkbox" class="form-check-input" ${field.is_required ? 'required' : ''}>`;
                    html += `<label class="form-check-label">${field.field_label}`;
                    if (field.is_required) {
                        html += ' <span class="text-danger">*</span>';
                    }
                    html += '</label></div>';
                    break;
                    
                case 'radio':
                    if (field.field_options) {
                        try {
                            const options = JSON.parse(field.field_options);
                            Object.entries(options).forEach(([value, label]) => {
                                html += '<div class="form-check">';
                                html += `<input type="radio" class="form-check-input" name="${field.field_name}" value="${value}" ${field.is_required ? 'required' : ''}>`;
                                html += `<label class="form-check-label">${label}</label>`;
                                html += '</div>';
                            });
                        } catch (e) {}
                    }
                    break;
                    
                case 'file':
                    html += `<input type="file" class="form-control" ${field.is_required ? 'required' : ''}>`;
                    break;
            }
            
            if (field.field_description) {
                html += `<small class="form-text text-muted">${field.field_description}</small>`;
            }
            
            html += '</div>';
        });
        
        html += '<button type="button" class="btn btn-primary">ارسال</button>';
        html += '</form>';
        
        document.getElementById('formPreview').innerHTML = html;
    }
    
    window.editField = function(fieldId) {
        const field = <?php echo json_encode($formFields); ?>.find(f => f.id == fieldId);
        if (!field) return;
        
        document.getElementById('fieldId').value = field.id;
        document.getElementById('fieldName').value = field.field_name;
        document.getElementById('fieldType').value = field.field_type;
        document.getElementById('fieldLabel').value = field.field_label;
        document.getElementById('fieldPlaceholder').value = field.field_placeholder || '';
        document.getElementById('fieldDescription').value = field.field_description || '';
        document.getElementById('fieldOptions').value = field.field_options || '';
        document.getElementById('defaultValue').value = field.default_value || '';
        document.getElementById('fieldOrder').value = field.field_order;
        document.getElementById('cssClass').value = field.css_class || '';
        document.getElementById('validationRules').value = field.validation_rules || '{}';
        document.getElementById('isRequired').checked = field.is_required == 1;
        document.getElementById('isActive').checked = field.is_active == 1;
        
        document.getElementById('fieldModalTitle').textContent = 'ویرایش فیلد';
        
        toggleFieldOptions(field.field_type);
        
        const modal = new bootstrap.Modal(document.getElementById('fieldModal'));
        modal.show();
    };
    
    window.deleteField = function(fieldId) {
        if (confirm('آیا مطمئن هستید که می‌خواهید این فیلد را حذف کنید؟')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="delete_field">
                <input type="hidden" name="field_id" value="${fieldId}">
                <input type="hidden" name="form_type" value="<?php echo $formType; ?>">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    };
    
    window.toggleField = function(fieldId, isActive) {
        console.log('Toggle field', fieldId, 'to', isActive);
    };
    
    window.saveFieldOrder = function() {
        const fieldItems = document.querySelectorAll('.field-item');
        const orders = {};
        
        fieldItems.forEach((item, index) => {
            const fieldId = item.dataset.fieldId;
            orders[fieldId] = index + 1;
        });
        
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="update_order">
            <input type="hidden" name="field_orders" value='${JSON.stringify(orders)}'>
            <input type="hidden" name="form_type" value="<?php echo $formType; ?>">
        `;
        document.body.appendChild(form);
        form.submit();
    };
    
    window.previewForm = function() {
        document.getElementById('fullFormPreview').innerHTML = document.getElementById('formPreview').innerHTML;
        const modal = new bootstrap.Modal(document.getElementById('previewModal'));
        modal.show();
    };
    
    document.getElementById('fieldModal').addEventListener('hidden.bs.modal', function() {
        document.getElementById('fieldForm').reset();
        document.getElementById('fieldId').value = '';
        document.getElementById('fieldModalTitle').textContent = 'افزودن فیلد جدید';
        document.getElementById('fieldOptionsContainer').style.display = 'none';
    });
});
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../admin/layout.php';
?>