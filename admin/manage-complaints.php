<?php

include "../config/session.php";
include "../config/database.php";

if($_SESSION['role']!="Admin"){
    header("Location:../auth/login.php");
    exit();
}

$complaints = $db->complaints;

$search = "";

$filter = [];

if(isset($_GET['search']) && trim($_GET['search']) != ""){

    $search = trim($_GET['search']);

    $filter['complaint_id'] = [
        '$regex' => $search,
        '$options' => 'i'
    ];

}

$cursor = $complaints->find(
    $filter,
    [
        "sort"=>[
            "created_at"=>-1
        ]
    ]
);

// Convert cursor to array to allow reuse in both map markers and table rows
$data = iterator_to_array($cursor);

// Prepare location data for the satellite map
$mapLocations = [];
foreach($data as $row){
    $lat = $row['latitude'] ?? $row['lat'] ?? null;
    $lng = $row['longitude'] ?? $row['lng'] ?? null;
    
    if($lat && $lng){
        $mapLocations[] = [
            'id' => (string)($row['complaint_id'] ?? $row['_id']),
            'lat' => floatval($lat),
            'lng' => floatval($lng),
            'problem' => $row['problem'] ?? 'Fault Report',
            'status' => $row['status'] ?? 'Pending',
            'location' => $row['address'] ?? $row['location'] ?? 'Location N/A'
        ];
    }
}
?>

<!DOCTYPE html>

<html>

<head>

<title>Manage Complaints</title>

<link rel="stylesheet" href="../css/style.css">

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">

<!-- Leaflet CSS for Satellite Map -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<style>
#satelliteMap {
    width: 100%;
    height: 400px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
    z-index: 1;
}
</style>

</head>

<body>

<div class="dashboard">

<div class="topbar">

<h2>

<i class="fa-solid fa-lightbulb"></i>

Streetlight Fault Reporting System

</h2>

<div>

Welcome

<b><?php echo $_SESSION['name']; ?></b>

|

<a href="dashboard.php">Dashboard</a>

|

<a href="../auth/logout.php">

Logout

</a>

</div>

</div>

<h2>

<i class="fa-solid fa-list-check"></i>

Manage Complaints
<div class="search-box">

<form method="GET">

<input

type="text"

name="search"

placeholder="Search by Complaint ID..."

value="<?php echo htmlspecialchars($search); ?>">

<button type="submit">

<i class="fa-solid fa-search"></i>

Search

</button>

</form>

</div>
</h2>

<!-- Satellite Map Container -->
<div id="satelliteMap"></div>

<div class="complaint-table">

<table>

<tr>

<th>Image</th>

<th>Citizen</th>

<th>Complaint ID</th>

<th>Problem</th>

<th>Location</th>

<th>Status</th>

<th>Date</th>

<th>Action</th>

</tr>

<?php

foreach($data as $row){

?>

<tr>

<td>

<img

src="../uploads/complaint-images/<?php echo $row['image'];?>"

width="90"

height="70"

style="object-fit:cover;border-radius:8px;">

</td>

<td>

<?php echo $row['user_name']; ?>

</td>

<!-- Complaint ID -->

<td>

<?php

echo isset($row['complaint_id'])

? $row['complaint_id']

: "N/A";

?>

</td>

<!-- Problem -->

<td>

<?php echo $row['problem']; ?>

</td>

<!-- Location -->

<td>

<?php

if(isset($row['address'])){

echo $row['address'];

}
elseif(isset($row['location'])){

echo $row['location'];

}
else{

echo "Location Not Available";

}

?>

</td>

<!-- Status -->

<td>

<?php

$status = $row['status'];

if($status=="Pending"){

echo "<span class='pending'>Pending</span>";

}

elseif($status=="In Progress"){

echo "<span class='progress'>In Progress</span>";

}

else{

echo "<span class='resolved'>Resolved</span>";

}

?>

</td>

<!-- Date -->

<td>

<?php echo $row['created_at']; ?>

</td>

<!-- Action -->

<td>

<a

class="view-btn"

href="complaint-details.php?id=<?php echo $row['_id']; ?>">

View

</a>

<br><br>

<a

class="view-btn"

style="background:#16a34a;"

href="update-status.php?id=<?php echo $row['_id']; ?>">

Update

</a>

</td>

</tr>

<?php

}

?>

</table>

</div>

</div>

<!-- Leaflet JS for Satellite Map -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    const complaintPoints = <?php echo json_encode($mapLocations); ?>;

    // Default center fallback (India)
    let defaultLat = 20.5937;
    let defaultLng = 78.9629;
    let zoomLevel = 5;

    if (complaintPoints.length > 0) {
        defaultLat = complaintPoints[0].lat;
        defaultLng = complaintPoints[0].lng;
        zoomLevel = 13;
    }

    // Initialize Map
    const map = L.map('satelliteMap').setView([defaultLat, defaultLng], zoomLevel);

    // Add Esri Satellite Layer
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19,
        attribution: 'Tiles &copy; Esri &mdash; Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community'
    }).addTo(map);

    // Plot Markers
    const bounds = [];
    complaintPoints.forEach(point => {
        const marker = L.marker([point.lat, point.lng]).addTo(map);
        marker.bindPopup(`
            <div style="font-size:13px;line-height:1.4;">
                <strong>ID:</strong> ${point.id}<br>
                <strong>Problem:</strong> ${point.problem}<br>
                <strong>Status:</strong> ${point.status}<br>
                <strong>Location:</strong> ${point.location}
            </div>
        `);
        bounds.push([point.lat, point.lng]);
    });

    // Auto-fit bounds if multiple points exist
    if (bounds.length > 1) {
        map.fitBounds(bounds, { padding: [30, 30] });
    }
</script>

<script src="../js/script.js"></script>

</body>

</html>