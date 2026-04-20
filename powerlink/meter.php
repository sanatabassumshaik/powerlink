<?php
require_once 'db.php';
startSecureSession();

$user = getCurrentUser();
$db = getDB();

$stmt = $db->prepare("SELECT * FROM smart_meters WHERE user_id = ?");
$stmt->execute([$user['user_id']]);

$meters = $stmt->fetchAll();
?>

<h2>Smart Meter Data</h2>

<?php foreach ($meters as $meter): ?>
    <div>
        <p>Meter: <?php echo $meter['meter_number']; ?></p>
        <p>Usage: <?php echo $meter['current_reading']; ?> units</p>
    </div>
<?php endforeach; ?>