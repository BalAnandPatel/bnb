<?php
// genealogy_admin.php

require_once __DIR__ . '/admin_header.php';

// SECURITY: admin-only check (example)
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

// Helper function
function getChildren($conn, $parent_code) {
    return mysqli_query($conn, "
        SELECT * FROM users 
        WHERE sponsor_code = '".mysqli_real_escape_string($conn,$parent_code)."'
        ORDER BY id ASC
    ");
}

// Search
$search = trim($_GET['search'] ?? '');
$where = $search ? "WHERE user_code LIKE '%$search%'" : "";
?>

<div class="container-fluid">

    <div class="row mb-3">
        <div class="col-12 col-md-6">
            <h4>Genealogy Management</h4>
        </div>
        <div class="col-12 col-md-6 text-md-end mt-2 mt-md-0">
            <form class="d-flex" method="get">
                <input type="text" name="search" class="form-control form-control-sm me-2"
                       placeholder="Search user code" value="<?= h($search) ?>">
                <button class="btn btn-primary btn-sm">Search</button>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <table class="table table-sm table-bordered align-middle">
                <thead class="table-light">
                <tr>
                    <th>User Code</th>
                    <th>Sponsor</th>
                    <th>Name</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody>

                <?php
                $res = mysqli_query($conn,"
                    SELECT * FROM users 
                    $where
                    ORDER BY id DESC
                    LIMIT 100
                ");
                while ($u = mysqli_fetch_assoc($res)):
                ?>
                <tr>
                    <td><strong><?= h($u['user_code']) ?></strong></td>
                    <td><?= h($u['sponsor_code']) ?></td>
                    <td><?= h($u['name']) ?></td>
                    <td>
                        <?php if ($u['status'] === 'active'): ?>
                            <span class="badge bg-success">Active</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                    <td>
                        <a href="?view=<?= $u['user_code'] ?>" class="btn btn-info btn-sm">
                            View Tree
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>

                </tbody>
            </table>
        </div>
    </div>

    <?php
    // TREE VIEW
    if (isset($_GET['view'])):
        $root = mysqli_real_escape_string($conn, $_GET['view']);
        $rootUser = mysqli_fetch_assoc(mysqli_query($conn,"
            SELECT * FROM users WHERE user_code='$root'
        "));
        if ($rootUser):
    ?>
    <div class="card mt-4 shadow-sm">
        <div class="card-header">
            <strong>Genealogy Tree: <?= h($rootUser['user_code']) ?></strong>
        </div>
        <div class="card-body">

            <ul class="list-group">
                <li class="list-group-item">
                    <strong><?= h($rootUser['name']) ?></strong>
                    (<?= h($rootUser['user_code']) ?>)

                    <?php
                    $level1 = getChildren($conn, $rootUser['user_code']);
                    if (mysqli_num_rows($level1)):
                    ?>
                    <ul class="list-group mt-2">
                        <?php while ($l1 = mysqli_fetch_assoc($level1)): ?>
                            <li class="list-group-item">
                                <?= h($l1['name']) ?> (<?= h($l1['user_code']) ?>)

                                <?php
                                $level2 = getChildren($conn, $l1['user_code']);
                                if (mysqli_num_rows($level2)):
                                ?>
                                <ul class="list-group mt-2">
                                    <?php while ($l2 = mysqli_fetch_assoc($level2)): ?>
                                        <li class="list-group-item">
                                            <?= h($l2['name']) ?> (<?= h($l2['user_code']) ?>)
                                        </li>
                                    <?php endwhile; ?>
                                </ul>
                                <?php endif; ?>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                    <?php endif; ?>

                </li>
            </ul>

        </div>
    </div>
    <?php endif; endif; ?>

</div>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
