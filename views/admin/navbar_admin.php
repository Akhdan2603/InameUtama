<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="index.php?page=dashboard">Admin Panel</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="index.php?page=dashboard">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="index.php?page=admin_projects">Project</a></li>
                <li class="nav-item"><a class="nav-link" href="index.php?page=admin_clients">Client</a></li>
                <li class="nav-item"><a class="nav-link" href="index.php?page=admin_categories">Kategori</a></li>
                <?php if(isSuperAdmin()): ?>
                    <li class="nav-item"><a class="nav-link" href="index.php?page=admin_users">User Admin</a></li>
                <?php endif; ?>
            </ul>
            <div class="d-flex text-white align-items-center">
                <span class="me-3">Halo, <?= $_SESSION['username'] ?></span>
                <a href="index.php?page=logout" class="btn btn-outline-danger btn-sm">Logout</a>
            </div>
        </div>
    </div>
</nav>
