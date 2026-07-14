<?php
require_once 'includes/header.php';
require_once 'config/database.php';

// Check permission - only admin
if ($user_role !== 'admin') {
    header("Location: index.php");
    exit();
}

// Get audit logs
$result = $conn->query("
    SELECT al.id, al.action, al.action_time, u.name FROM audit_logs al 
    LEFT JOIN users u ON al.user_id = u.id 
    ORDER BY al.action_time DESC 
    LIMIT 100
");
?>

<h2>Audit Log</h2>

<p style="margin-bottom: 20px; color: #666;">System activity log showing all user actions and changes.</p>

<table>
    <thead>
        <tr>
            <th>User</th>
            <th>Action</th>
            <th>Date/Time</th>
        </tr>
    </thead>
    <tbody>
        <?php
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['name'] ?? 'System') . "</td>";
                echo "<td>" . htmlspecialchars($row['action']) . "</td>";
                echo "<td>" . htmlspecialchars($row['action_time']) . "</td>";
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='3'>No audit logs found</td></tr>";
        }
        ?>
    </tbody>
</table>

<?php require_once 'includes/footer.php'; ?>
