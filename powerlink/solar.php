<?php
require_once 'db.php';
startSecureSession();

$db = getDB();

// Fetch data
$stmt = $db->query("SELECT * FROM solar_microgrids");
$grids = $stmt->fetchAll();
?>

<h2>Solar Micro-Grids</h2>

<?php foreach ($grids as $grid): ?>
    <div>
        <h3><?php echo $grid['village_name']; ?></h3>
        <p>Capacity: <?php echo $grid['capacity_kw']; ?> kW</p>
        <p>Status: <?php echo $grid['status']; ?></p>
    </div>
<?php endforeach; ?>