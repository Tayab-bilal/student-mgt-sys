<?php

session_start();

require_once './config.php';
require_once './includes/layout.php';

require_admin();

$notice = '';


if (isset($_POST['delete_parent'])) {

    $id = (int) $_POST['id'];
    $children = (int) scalar($conn, "SELECT COUNT(*) FROM students WHERE parent_id=$id");
    if ($children > 0) {
        $notice = '<div class="alert alert-danger">Reassign this parent’s students before deleting the parent.</div>';
    } else {
        mysqli_begin_transaction($conn);
        $ok = mysqli_query($conn, "DELETE FROM parents_admins WHERE parent_id=$id")
            && mysqli_query($conn, "DELETE FROM parents WHERE id=$id");
        if ($ok) {
            mysqli_commit($conn);
            $notice = '<div class="alert alert-success">Parent and portal access deleted.</div>';
        } else {
            mysqli_rollback($conn);
            $notice = '<div class="alert alert-danger">Could not delete parent. Check for remaining linked records.</div>';
        }
    }
}


$parents = mysqli_query(
    $conn,
    'SELECT p.*, COUNT(s.id) AS child_count
     FROM parents p
     LEFT JOIN students s ON s.parent_id=p.id
     GROUP BY p.id
     ORDER BY p.id DESC'
);


app_header('Parents', 'parents');

?>


<div class="page-intro">

    <div>

        <h2>
            Parents & guardians
        </h2>

        <p>
            Maintain family contacts and student relationships.
        </p>

    </div>


    <a
        class="btn btn-primary"
        href="add-parents.php"
    >

        <i class="bi bi-person-plus me-1"></i>

        Add parent

    </a>

</div>


<?= $notice ?>


<div class="card">

    <div class="card-body p-4">

        <div class="table-responsive">

            <table class="table align-middle">

                <thead>

                    <tr>

                        <th>
                            Parent / Guardian
                        </th>

                        <th>
                            Contact
                        </th>

                        <th>
                            Children
                        </th>

                        <th>
                            Address
                        </th>

                        <th class="text-end">
                            Action
                        </th>

                    </tr>

                </thead>


                <tbody>

                    <?php if (mysqli_num_rows($parents)): ?>

                        <?php while ($p = mysqli_fetch_assoc($parents)): ?>

                            <tr>

                                <td class="fw-semibold">

                                    <?= e($p['name']) ?>

                                </td>


                                <td>

                                    <?= e($p['email']) ?>

                                    <div class="small text-muted">

                                        <?= e($p['phone']) ?>

                                    </div>

                                </td>


                                <td>

                                    <span class="badge badge-soft-success">

                                        <?= $p['child_count'] ?> students

                                    </span>

                                </td>


                                <td>

                                    <?= e($p['address'] ?? '—') ?>

                                </td>


                                <td class="text-end">

                                    <a
                                        class="btn btn-sm btn-outline-primary"
                                        href="edit-parents.php?id=<?= $p['id'] ?>"
                                    >

                                        <i class="bi bi-pencil"></i>

                                    </a>


                                    <form
                                        method="post"
                                        class="d-inline"
                                        onsubmit="return confirm('Delete this parent?')"
                                    >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= $p['id'] ?>"
                                        >


                                        <button
                                            class="btn btn-sm btn-outline-danger"
                                            name="delete_parent"
                                        >

                                            <i class="bi bi-trash"></i>

                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td
                                colspan="5"
                                class="text-center py-5 text-muted"
                            >

                                No parent records found.

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<?php

app_footer();

?>
