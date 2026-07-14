<?php
require_once 'includes/header.php';
require_once 'config/database.php';

$report_type = $_GET['type'] ?? 'inventory';

// Get inventory report
$inventory_report = $conn->query("
    SELECT 
        i.item_code,
        i.item_name,
        c.category_name,
        s.supplier_name,
        i.quantity,
        i.minimum_stock,
        i.unit,
        i.location,
        i.expiry_date
    FROM items i
    LEFT JOIN categories c ON i.category_id = c.id
    LEFT JOIN suppliers s ON i.supplier_id = s.id
    ORDER BY i.item_code
");

// Get low stock report
$low_stock_report = $conn->query("
    SELECT 
        i.item_code,
        i.item_name,
        i.quantity,
        i.minimum_stock,
        (i.minimum_stock - i.quantity) as deficit
    FROM items i
    WHERE i.quantity <= i.minimum_stock
    ORDER BY i.quantity ASC
");

// Get expiry report
$expiry_report = $conn->query("
    SELECT 
        i.item_code,
        i.item_name,
        i.quantity,
        i.expiry_date,
        DATEDIFF(i.expiry_date, CURDATE()) as days_until_expiry
    FROM items i
    WHERE i.expiry_date IS NOT NULL
    ORDER BY i.expiry_date ASC
");

// Get stock movement report
$movement_report = $conn->query("
    SELECT 
        'IN' as type,
        si.received_date as date,
        i.item_code,
        i.item_name,
        si.quantity,
        u.name as person
    FROM stock_in si
    JOIN items i ON si.item_id = i.id
    JOIN users u ON si.received_by = u.id
    UNION ALL
    SELECT 
        'OUT' as type,
        so.issued_date as date,
        i.item_code,
        i.item_name,
        so.quantity,
        so.issued_to as person
    FROM stock_out so
    JOIN items i ON so.item_id = i.id
    ORDER BY date DESC
    LIMIT 50
");
?>

<h2>Reports</h2>

<div style="margin-bottom: 30px;">
    <a href="reports.php?type=inventory" class="btn <?php echo $report_type === 'inventory' ? 'active' : 'btn-secondary'; ?>">Inventory Report</a>
    <a href="reports.php?type=low_stock" class="btn <?php echo $report_type === 'low_stock' ? 'active' : 'btn-secondary'; ?>">Low Stock Report</a>
    <a href="reports.php?type=expiry" class="btn <?php echo $report_type === 'expiry' ? 'active' : 'btn-secondary'; ?>">Expiry Report</a>
    <a href="reports.php?type=movement" class="btn <?php echo $report_type === 'movement' ? 'active' : 'btn-secondary'; ?>">Stock Movement</a>
</div>

<?php if ($report_type === 'inventory'): ?>
    <h3>Complete Inventory Report</h3>
    <table>
        <thead>
            <tr>
                <th>Item Code</th>
                <th>Item Name</th>
                <th>Category</th>
                <th>Supplier</th>
                <th>Quantity</th>
                <th>Min Stock</th>
                <th>Unit</th>
                <th>Location</th>
                <th>Expiry Date</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if ($inventory_report && $inventory_report->num_rows > 0) {
                while ($row = $inventory_report->fetch_assoc()) {
                    $status = $row['quantity'] <= $row['minimum_stock'] ? 'style="background-color: #fff3cd;"' : '';
                    echo "<tr $status>";
                    echo "<td>" . htmlspecialchars($row['item_code']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['item_name']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['category_name'] ?? '-') . "</td>";
                    echo "<td>" . htmlspecialchars($row['supplier_name'] ?? '-') . "</td>";
                    echo "<td>" . $row['quantity'] . "</td>";
                    echo "<td>" . $row['minimum_stock'] . "</td>";
                    echo "<td>" . htmlspecialchars($row['unit'] ?? '-') . "</td>";
                    echo "<td>" . htmlspecialchars($row['location'] ?? '-') . "</td>";
                    echo "<td>" . htmlspecialchars($row['expiry_date'] ?? '-') . "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='9'>No items found</td></tr>";
            }
            ?>
        </tbody>
    </table>

<?php elseif ($report_type === 'low_stock'): ?>
    <h3>Low Stock Alert Report</h3>
    <table>
        <thead>
            <tr>
                <th>Item Code</th>
                <th>Item Name</th>
                <th>Current Quantity</th>
                <th>Minimum Stock</th>
                <th>Deficit</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if ($low_stock_report && $low_stock_report->num_rows > 0) {
                while ($row = $low_stock_report->fetch_assoc()) {
                    echo "<tr style='background-color: #fff3cd;'>";
                    echo "<td>" . htmlspecialchars($row['item_code']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['item_name']) . "</td>";
                    echo "<td>" . $row['quantity'] . "</td>";
                    echo "<td>" . $row['minimum_stock'] . "</td>";
                    echo "<td>" . $row['deficit'] . "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='5'>All items are above minimum stock level</td></tr>";
            }
            ?>
        </tbody>
    </table>

<?php elseif ($report_type === 'expiry'): ?>
    <h3>Expiry Report</h3>
    <table>
        <thead>
            <tr>
                <th>Item Code</th>
                <th>Item Name</th>
                <th>Quantity</th>
                <th>Expiry Date</th>
                <th>Days Until Expiry</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if ($expiry_report && $expiry_report->num_rows > 0) {
                while ($row = $expiry_report->fetch_assoc()) {
                    $status = $row['days_until_expiry'] <= 30 ? 'style="background-color: #f8d7da;"' : 'style="background-color: #d4edda;"';
                    echo "<tr $status>";
                    echo "<td>" . htmlspecialchars($row['item_code']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['item_name']) . "</td>";
                    echo "<td>" . $row['quantity'] . "</td>";
                    echo "<td>" . htmlspecialchars($row['expiry_date']) . "</td>";
                    echo "<td>" . $row['days_until_expiry'] . "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='5'>No items with expiry dates</td></tr>";
            }
            ?>
        </tbody>
    </table>

<?php elseif ($report_type === 'movement'): ?>
    <h3>Stock Movement Report</h3>
    <table>
        <thead>
            <tr>
                <th>Type</th>
                <th>Date</th>
                <th>Item Code</th>
                <th>Item Name</th>
                <th>Quantity</th>
                <th>Person</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if ($movement_report && $movement_report->num_rows > 0) {
                while ($row = $movement_report->fetch_assoc()) {
                    $status = $row['type'] === 'IN' ? 'style="background-color: #d4edda;"' : 'style="background-color: #cfe2ff;"';
                    echo "<tr $status>";
                    echo "<td><strong>" . htmlspecialchars($row['type']) . "</strong></td>";
                    echo "<td>" . htmlspecialchars($row['date']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['item_code']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['item_name']) . "</td>";
                    echo "<td>" . $row['quantity'] . "</td>";
                    echo "<td>" . htmlspecialchars($row['person']) . "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='6'>No stock movements recorded</td></tr>";
            }
            ?>
        </tbody>
    </table>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
