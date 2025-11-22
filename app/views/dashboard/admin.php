// FILE: /app/views/dashboard/admin.php
<div class="dashboard">
    <h1>Platform Admin Dashboard</h1>

    <div class="dashboard-stats">
        <div class="stat-card">
            <h3><?php echo $totalTenants; ?></h3>
            <p>Total Schools</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $totalUsers; ?></h3>
            <p>Total Users</p>
        </div>
    </div>

    <section class="dashboard-section">
        <h2>All Tenants</h2>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>School Name</th>
                        <th>Code</th>
                        <th>Contact</th>
                        <th>Status</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tenants as $tenant): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($tenant['name']); ?></td>
                            <td><?php echo htmlspecialchars($tenant['code']); ?></td>
                            <td><?php echo htmlspecialchars($tenant['primary_contact_email']); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $tenant['status']; ?>">
                                    <?php echo ucfirst($tenant['status']); ?>
                                </span>
                            </td>
                            <td><?php
                                require_once __DIR__ . '/../../helpers/DateTimeHelper.php';
                                echo DateTimeHelper::format($tenant['created_at']);
                            ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
