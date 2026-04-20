<?php
require_once 'db.php';
startSecureSession();

$db = getDB();

$stmt = $db->query("SELECT * FROM battery_storage");
$batteries = $stmt->fetchAll();
?>

<h2>Battery Storage</h2>

<?php foreach ($batteries as $b): ?>
    <div>
        <h3><?php echo $b['location']; ?></h3>
        <p>Capacity: <?php echo $b['capacity_kwh']; ?> kWh</p>
        <p>Level: <?php echo $b['current_level']; ?>%</p>
        <p>Status: <?php echo $b['status']; ?></p>
    </div>
<?php endforeach; ?>