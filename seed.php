<?php

// Prevent the script from running in a web browser
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

// Include the existing database connection
require __DIR__ . '/bootstrap.php';


// 1. CHECK IF THE USERS TABLE IS EMPTY

$sql = "SELECT COUNT(*) FROM users";
$totalUsers = q($sql)->fetchColumn();

if ($totalUsers > 0) {
    exit("Seed requires an empty users table.\n");
}


// 2. CREATE DEMONSTRATION USER ACCOUNTS

$roles = ['admin', 'landlord', 'student'];

foreach ($roles as $role) {

    // Create user details
    $name = ucfirst($role) . ' Demo';
    $email = $role . '@example.test';

    // Generate and hash the password
    $password = bin2hex(random_bytes(8));
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Insert user into the database
    $sql = "INSERT INTO users (name, email, password, role)
            VALUES (?, ?, ?, ?)";

    $values = [$name, $email, $hashedPassword, $role];

    q($sql, $values);

    // Display login details in the terminal
    echo "$email : $password\n";

    // Retrieve the landlord's ID
    if ($role === 'landlord') {
        $ownerID = $db->lastInsertId();
    }
}


// 3. DEFINE DEMONSTRATION PROPERTIES

$properties = [
    ['Campus View Demo', 'Central', 3500, 0.8, 1, 1],
    ['Oakwood Demo', 'Oatlands', 2800, 1.2, 1, 0],
    ['West Hill Demo', 'West Hill', 4200, 0.6, 1, 1],
    ['Sunnyside Demo', 'Sunnyside', 2500, 1.5, 0, 0]
];


// 4. INSERT PROPERTIES INTO THE DATABASE

foreach ($properties as $index => $property) {

    // Property information
    $title = $property[0];
    $area = $property[1];
    $rent = $property[2];
    $distance = $property[3];

    // Available facilities
    $water = $property[4];
    $power = $property[5];
    $wifi = 1;
    $nsfas = 0;

    // Additional property information
    $description = 'Fictional listing for demonstration only. Not available for actual rental.';
    $deposit = $rent;
    $rooms = 3;
    $roomType = 'Private room';

    // Property coordinates
    $latitude = -33.31 + ($index * 0.002);
    $longitude = 26.52 + ($index * 0.002);

    // SQL statement
    $sql = "INSERT INTO properties (
                owner_id,
                title,
                area,
                description,
                rent,
                deposit,
                distance,
                rooms,
                room_type,
                water,
                power,
                wifi,
                nsfas,
                lat,
                lng,
                status
            )
            VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, 
                ?, ?, ?, ?, ?, ?, ?, 'approved'
            )";

    // Values to insert
    $values = [
        $ownerID,
        $title,
        $area,
        $description,
        $rent,
        $deposit,
        $distance,
        $rooms,
        $roomType,
        $water,
        $power,
        $wifi,
        $nsfas,
        $latitude,
        $longitude
    ];

    // Execute the SQL statement
    q($sql, $values);
}