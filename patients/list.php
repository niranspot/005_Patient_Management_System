<?php
require_once '../config/db.php';
require_once '../includes/header.php';

// ── Filters ───────────────────────────────────
$search  = isset($_GET['search'])  ? trim($_GET['search'])  : '';
$sort    = isset($_GET['sort'])    ? $_GET['sort']           : 'name_asc';
$page    = isset($_GET['page'])    ? (int)$_GET['page']      : 1;
$perPage = 5;
$offset  = ($page - 1) * $perPage;

// ── Sort Logic ────────────────────────────────
$orderBy = match($sort) {
    'name_asc'  => 'patient_name  ASC',
    'name_desc' => 'patient_name  DESC',
    'age_asc'   => 'age ASC',
    'age_desc'  => 'age DESC',
    default     => 'patient_name ASC'
};

// ── Search + Count ────────────────────────────
$searchParam = "%$search%";

$countStmt = $pdo->prepare("
    SELECT COUNT(*) FROM patients
    WHERE patient_name LIKE ? OR diagnosis LIKE ?
");
$countStmt->execute([$searchParam, $searchParam]);
$totalRecords = $countStmt->fetchColumn();
$totalPages   = ceil($totalRecords / $perPage);

// ── Fetch Patients ────────────────────────────
$stmt = $pdo->prepare("
    SELECT * FROM patients
    WHERE patient_name LIKE ? OR diagnosis LIKE ?
    ORDER BY $orderBy
    LIMIT $perPage OFFSET $offset
");
$stmt->execute([$searchParam, $searchParam]);
$patients = $stmt->fetchAll();

// ── Success / Error Message ───────────────────
$message = $_GET['msg'] ?? '';
?>

<!-- ── Page Header ───────────────────────────── -->
 <div class="page-header-custom d-flex flex-wrap justify-content-between align-items-center">
        <h4><i class="bi bi-people-fill me-2" style="color: #2C7DA0;"></i> Patient Management</h4>
        <button class="btn-add-patient" data-bs-toggle="modal" data-bs-target="#addPatientModal">
            <i class="bi bi-plus-lg me-1"></i> Add Patient
        </button>
    </div>


<!-- ── Alert Messages ────────────────────────── -->
<?php if ($message === 'created'): ?>
     <div class="alert alert-success alert-dismissible fade show alert-custom mb-4" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> Patient added successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            
<?php elseif ($message === 'updated'): ?>
    <div class="alert alert-success alert-dismissible fade show alert-custom mb-4" role="alert">
                <i class="bi bi-pencil-square me-2"></i> Patient updated successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            
<?php elseif ($message === 'deleted'): ?>
    <div class="alert alert-danger alert-dismissible fade show alert-custom mb-4" role="alert">
                <i class="bi bi-trash3-fill me-2"></i> Patient deleted successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            
<?php elseif ($message === 'email_exists'): ?>
    <div class="alert alert-warning alert-dismissible fade show alert-custom mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> Email already exists!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            
<?php endif; ?>

<!-- ── Card ──────────────────────────────────── -->
<div class="card border-0 shadow-sm" style="border-radius: 20px; overflow: hidden;">

    <!-- Filter Bar -->
 <div class="filter-card">
            <form method="GET" class="filter-input-group">
                <input type="text" name="search" placeholder="Search by name or diagnosis..." value="<?= htmlspecialchars($search ?? '') ?>" style="flex: 1; min-width: 200px;">
                <select name="sort">
                    <option value="name_asc" <?= (isset($sort) && $sort === 'name_asc') ? 'selected' : '' ?>>Name A → Z</option>
                    <option value="name_desc" <?= (isset($sort) && $sort === 'name_desc') ? 'selected' : '' ?>>Name Z → A</option>
                    <option value="age_asc" <?= (isset($sort) && $sort === 'age_asc') ? 'selected' : '' ?>>Age Low → High</option>
                    <option value="age_desc" <?= (isset($sort) && $sort === 'age_desc') ? 'selected' : '' ?>>Age High → Low</option>
                </select>
                <button type="submit" class="btn-filter text-white"><i class="bi bi-search me-1"></i> Filter</button>
                <?php if (!empty($search) || (isset($sort) && $sort !== 'name_asc')): ?>
                    <a href="list.php" class="btn-clear"><i class="bi bi-x-lg me-1"></i> Clear</a>
                <?php endif; ?>
            </form>
        </div>

    <!-- Table -->
     <!-- Table -->
        <div class="table-responsive">
            <table class="table custom-table mb-0">
                <thead>
                    <tr>
                        <th>s.no</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Age</th>
                        <th>Gender</th>
                        <th>Diagnosis</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (isset($patients) && count($patients) > 0): ?>
                        <?php foreach ($patients as $i => $p): ?>
                            <tr>
                                <td><?= ($offset ?? 0) + $i + 1 ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($p['patient_name'] ?? '') ?></td>
                                <td><?= htmlspecialchars($p['email'] ?? '') ?></td>
                                <td><?= htmlspecialchars($p['phone'] ?? '') ?></td>
                                <td><?= $p['age'] ?? '' ?></td>
                                <td>
                                    <?php 
                                        $gender = $p['gender'] ?? '';
                                        $genderClass = '';
                                        if (strtolower($gender) === 'male') $genderClass = 'badge-male';
                                        elseif (strtolower($gender) === 'female') $genderClass = 'badge-female';
                                        else $genderClass = 'badge-other';
                                    ?>
                                    <span class="badge-gender <?= $genderClass ?>"><?= htmlspecialchars($gender) ?></span>
                                </td>
                                <td><?= htmlspecialchars($p['diagnosis'] ?? '') ?></td>
                                <td class="text-center">
                                    <button class="btn-action-icon btn-edit-icon" title="Edit" onclick="openEditModal(
                                        <?= $p['id'] ?? 0 ?>,
                                        '<?= addslashes($p['patient_name'] ?? $p['name'] ?? '') ?>',
                                        '<?= addslashes($p['email'] ?? '') ?>',
                                        '<?= addslashes($p['phone'] ?? '') ?>',
                                        <?= $p['age'] ?? 0 ?>,
                                        '<?= addslashes($p['gender'] ?? '') ?>',
                                        '<?= addslashes($p['diagnosis'] ?? '') ?>'
                                    )">
                                        <i class="bi bi-pencil-fill"></i>
                                    </button>
                                    <button class="btn-action-icon btn-delete-icon" title="Delete" onclick="openDeleteModal(<?= $p['id'] ?? 0 ?>, '<?= addslashes($p['patient_name'] ?? $p['name'] ?? '') ?>')">
                                        <i class="bi bi-trash-fill"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1"></i>
                                <p class="mt-2 mb-0">No patients found.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if (isset($totalPages) && $totalPages > 1): ?>
            <div class="px-3 py-3 border-top">
                <nav>
                    <ul class="pagination justify-content-end mb-0 flex-wrap">
                        <li class="page-item <?= ($page ?? 1) <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= ($page ?? 1) - 1 ?>&search=<?= urlencode($search ?? '') ?>&sort=<?= urlencode($sort ?? 'name_asc') ?>">Prev</a>
                        </li>
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <li class="page-item <?= ($page ?? 1) == $p ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $p ?>&search=<?= urlencode($search ?? '') ?>&sort=<?= urlencode($sort ?? 'name_asc') ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= ($page ?? 1) >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= ($page ?? 1) + 1 ?>&search=<?= urlencode($search ?? '') ?>&sort=<?= urlencode($sort ?? 'name_asc') ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    </div>
</div>
</div>

<!-- ══════════════════════════════════════════ -->
<!--  ADD PATIENT MODAL                         -->
<!-- ══════════════════════════════════════════ -->
<div class="modal fade" id="addPatientModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Add Patient</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="create.php" method="POST">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Patient Name *</label>
                            <input type="text" name="name" class="form-control" required placeholder="Full name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" class="form-control" required placeholder="email@example.com">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone *</label>
                            <input type="text" name="phone" class="form-control" required placeholder="10-digit number" pattern="[0-9]{10}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Age *</label>
                            <input type="number" name="age" class="form-control" required min="1" max="120">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Gender *</label>
                            <select name="gender" class="form-select" required>
                                <option value="">Select</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Diagnosis *</label>
                            <input type="text" name="diagnosis" class="form-control" required placeholder="e.g. Diabetes, Hypertension">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Save Patient</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════ -->
<!--  EDIT PATIENT MODAL                        -->
<!-- ══════════════════════════════════════════ -->
<div class="modal fade" id="editPatientModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Patient</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="edit.php" method="POST">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Patient Name *</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" id="edit_email" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone *</label>
                            <input type="text" name="phone" id="edit_phone" class="form-control" required pattern="[0-9]{10}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Age *</label>
                            <input type="number" name="age" id="edit_age" class="form-control" required min="1" max="120">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Gender *</label>
                            <select name="gender" id="edit_gender" class="form-select" required>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Diagnosis *</label>
                            <input type="text" name="diagnosis" id="edit_diagnosis" class="form-control" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Update Patient</button>
                </div>
            </form>
        </div>
    </div>
</div>


<!--  DELETE CONFIRM MODAL                      -->

<div class="modal fade" id="deletePatientModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header" style="background:#ef4444;">
                <h5 class="modal-title"><i class="bi bi-trash me-2"></i>Delete Patient</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <p class="mb-1">Are you sure you want to delete</p>
                <strong id="delete_name"></strong>?
            </div>
            <form action="delete.php" method="POST">
                <input type="hidden" name="id" id="delete_id">
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i> Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>



<?php require_once '../includes/footer.php'; ?>