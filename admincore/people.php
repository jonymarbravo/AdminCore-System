<!--people.php-->

<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$message = '';
$error = '';

// Handle Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM people WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $id, $_SESSION['user_id']);
    if ($stmt->execute()) {
        $message = 'Person deleted successfully!';
    } else {
        $error = 'Error deleting person.';
    }
    $stmt->close();
}

// Handle Add/Edit Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname']);
    $gender = $_POST['gender'];
    $age = intval($_POST['age']);
    $role = trim($_POST['role']);
    $contact = trim($_POST['contact']);
    $person_id = isset($_POST['person_id']) ? intval($_POST['person_id']) : 0;

    if (empty($fullname) || empty($gender) || empty($role) || empty($contact)) {
        $error = 'All fields are required.';
    } elseif ($age < 1 || $age > 150) {
        $error = 'Please enter a valid age.';
    } else {
        if ($person_id > 0) {
            // Update
            $stmt = $conn->prepare("UPDATE people SET fullname=?, gender=?, age=?, role=?, contact=? WHERE id=? AND user_id=?");
            $stmt->bind_param("ssissii", $fullname, $gender, $age, $role, $contact, $person_id, $_SESSION['user_id']);
            $success_msg = 'Person updated successfully!';
        } else {
            // Insert
            $stmt = $conn->prepare("INSERT INTO people (user_id, fullname, gender, age, role, contact) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ississ", $_SESSION['user_id'], $fullname, $gender, $age, $role, $contact);
            $success_msg = 'Person added successfully!';
        }

        if ($stmt->execute()) {
            $message = $success_msg;
        } else {
            $error = 'Error saving person.';
        }
        $stmt->close();
    }
}

// Get person data for editing
$edit_person = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM people WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $id, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_person = $result->fetch_assoc();
    $stmt->close();
}

// Get all people for this user
$stmt = $conn->prepare("SELECT * FROM people WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$people = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>People Management - AdminCore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #2563eb;
            --secondary-color: #1e40af;
        }

        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .navbar {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .navbar-brand {
            font-size: 1.5rem;
            font-weight: bold;
        }

        .content-wrapper {
            padding: 2rem 0;
        }

        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .table-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
        }

        .btn-primary {
            background: var(--primary-color);
            border: none;
        }

        .btn-primary:hover {
            background: var(--secondary-color);
        }

        .action-btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }

        @media screen and (max-width: 767px) {
            .table tbody .btn {
                margin-bottom: 0.5rem;
            }

            .container {
                padding-left: 1rem;
                padding-right: 1rem;
            }
        }
    </style>
</head>

<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-shield-check"></i> AdminCore
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="people.php">
                            <i class="bi bi-people"></i> People Management
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="settings.php">
                            <i class="bi bi-gear"></i> Settings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container content-wrapper">
        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Add/Edit Form -->
        <?php if (isset($_GET['action']) && $_GET['action'] === 'add' || $edit_person): ?>
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-person-plus"></i> <?php echo $edit_person ? 'Edit Person' : 'Add New Person'; ?>
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="people.php">
                        <?php if ($edit_person): ?>
                            <input type="hidden" name="person_id" value="<?php echo $edit_person['id']; ?>">
                        <?php endif; ?>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Full Name *</label>
                                <input type="name" class="form-control" name="fullname" required value="<?php echo $edit_person ? htmlspecialchars($edit_person['fullname']) : ''; ?>">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Gender *</label>
                                <select class="form-select" name="gender" required>
                                    <option value="">Select</option>
                                    <option value="Male" <?php echo ($edit_person && $edit_person['gender'] === 'Male') ? 'selected' : ''; ?>>Male</option>
                                    <option value="Female" <?php echo ($edit_person && $edit_person['gender'] === 'Female') ? 'selected' : ''; ?>>Female</option>
                                    <option value="Other" <?php echo ($edit_person && $edit_person['gender'] === 'Other') ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Age *</label>
                                <input type="number" class="form-control" name="age" required min="1" max="150" value="<?php echo $edit_person ? $edit_person['age'] : ''; ?>">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Role/Position *</label>
                                <input type="text" class="form-control" name="role" required value="<?php echo $edit_person ? htmlspecialchars($edit_person['role']) : ''; ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Contact Info *</label>
                                <input type="text" class="form-control" name="contact" required value="<?php echo $edit_person ? htmlspecialchars($edit_person['contact']) : ''; ?>">
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save"></i> <?php echo $edit_person ? 'Update' : 'Add'; ?> Person
                            </button>
                            <a href="people.php" class="btn btn-secondary">
                                <i class="bi bi-x-circle"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- People List -->
        <div class="table-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="mb-0"><i class="bi bi-people"></i> People List</h4>
                <?php if (!isset($_GET['action'])): ?>
                    <a href="people.php?action=add" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Add New
                    </a>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <input type="text" id="searchInput" class="form-control" placeholder="Search by name, role, or contact...">
            </div>

            <div class="table-responsive">
                <table class="table table-hover" id="peopleTable">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Gender</th>
                            <th>Age</th>
                            <th>Role</th>
                            <th>Contact</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($people->num_rows > 0): ?>
                            <?php while ($person = $people->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $person['id']; ?></td>
                                    <td><?php echo htmlspecialchars($person['fullname']); ?></td>
                                    <td><?php echo htmlspecialchars($person['gender']); ?></td>
                                    <td><?php echo $person['age']; ?></td>
                                    <td><?php echo htmlspecialchars($person['role']); ?></td>
                                    <td><?php echo htmlspecialchars($person['contact']); ?></td>
                                    <td>
                                        <a href="people.php?edit=<?php echo $person['id']; ?>" class="btn btn-sm btn-warning action-btn">
                                            <i class="bi bi-pencil"></i> Edit
                                        </a>
                                        <button onclick="confirmDelete(<?php echo $person['id']; ?>, '<?php echo htmlspecialchars($person['fullname']); ?>')" class="btn btn-sm btn-danger action-btn">
                                            <i class="bi bi-trash"></i> Delete
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4">
                                    <i class="bi bi-inbox fs-1 text-muted"></i>
                                    <p class="text-muted mb-0">No people found. Click "Add New" to get started!</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('keyup', function() {
            const searchValue = this.value.toLowerCase();
            const rows = document.querySelectorAll('#peopleTable tbody tr');

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchValue) ? '' : 'none';
            });
        });

        // Confirm delete
        function confirmDelete(id, name) {
            if (confirm(`Are you sure you want to delete "${name}"? This action cannot be undone.`)) {
                window.location.href = `people.php?delete=${id}`;
            }
        }
    </script>
</body>

</html>