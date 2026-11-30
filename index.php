<?php

require __DIR__.'/bootstrap.php';
$page = $_GET['p'] ?? 'home';
$currentUser = user();
$error = '';
// 1. Process submitted forms and enforce CSRF protection.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(token(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Invalid request token');
    }
    $actionName = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    try {
        switch ($actionName) {

            // Register a new student or landlord
            case 'register':
                $name = trim($_POST['name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $password = $_POST['password'] ?? '';
                $registrationRole = $_POST['role'] ?? '';
                if (!$name || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10 || strlen($password) > 72 || !in_array($registrationRole, ['student', 'landlord'], true))throw new RuntimeException('Enter valid details and a password of 10–72 bytes.');
                $sql = 'INSERT INTO users(name,email,password,role) VALUES(?,?,?,?)';
                $parameters = [$name, $email, password_hash($password, PASSWORD_DEFAULT), $registrationRole];
                q($sql, $parameters);
                flash('Account created. Please sign in.');
                go('login');

            // Authenticate a user
            case 'login':
                $row = q('SELECT * FROM users WHERE email=?', [$_POST['email'] ?? ''])->fetch();
                if (!$row || !password_verify($_POST['password'] ?? '', $row['password']))throw new RuntimeException('Invalid email or password.');
                session_regenerate_id(true);
                unset($row['password']);
                $_SESSION['user'] = $row;
                go('dashboard');

            // End the session
            case 'logout':
                $_SESSION = [];
                session_destroy();
                go();

            // Toggle a saved property
            case 'save':
                role('student');
                $property = prop($id);
                if (!$property || $property['status'] !== 'approved')throw new RuntimeException('Listing unavailable.');
                if (q('SELECT 1 FROM favourites WHERE user_id=? AND property_id=?', [$currentUser['id'], $id])->fetch())q('DELETE FROM favourites WHERE user_id=? AND property_id=?', [$currentUser['id'], $id]);
                else q('INSERT INTO favourites VALUES(?,?)', [$currentUser['id'], $id]);
                go('detail&id='.$id);

            // Submit an accommodation application
            case 'apply':
                role('student');
                $property = prop($id);
                if (!$property || $property['status'] !== 'approved' || $property['rooms'] < 1)throw new RuntimeException('Listing unavailable.');
                $sql = 'INSERT INTO applications(user_id,property_id,message) VALUES(?,?,?)';
                $parameters = [$currentUser['id'], $id, substr(trim($_POST['message'] ?? ''), 0, 2000)];
                q($sql, $parameters);
                flash('Application submitted.');
                go('dashboard');

            // Create or update a landlord listing
            case 'property':
                role('landlord');
                $property = $id ?  prop($id) : null;
                if ($id && (!$property || $property['owner_id'] !=  $currentUser['id']))throw new RuntimeException('Access denied.');
                $values = [];
                foreach (['title', 'area', 'description', 'room_type'] as $field) {
                    $value = trim($_POST[$field] ?? '');
                    if (!$value)throw new RuntimeException('Complete all listing fields.');
                    $values[] = $value;
                }
                foreach (['rent', 'deposit', 'distance', 'rooms'] as $field) {
                    $value = $_POST[$field] ?? '';
                    if (!is_numeric($value) || $value < 0 || ($field === 'rooms' && filter_var($value, FILTER_VALIDATE_INT) ===  false))throw new RuntimeException('Enter valid non-negative numbers.');
                    $values[] = $value;
                }
                foreach (['water', 'power', 'wifi', 'nsfas'] as $field)$values[] =  isset($_POST[$field]) ?  1:
                0;
                foreach (['lat', 'lng'] as $field) {
                    $value = $_POST[$field] ?? '';
                    if ($value !== '' && (!is_numeric($value) || abs((float)$value) > ($field === 'lat' ?  90: 180)))throw new RuntimeException('Invalid coordinates.');
                    $values[] = $value === '' ?  null : $value;
                }
                if ($id)q("UPDATE properties SET title=?,area=?,description=?,room_type=?,rent=?,deposit=?,distance=?,rooms=?,water=?,power=?,wifi=?,nsfas=?,lat=?,lng=?,status='pending' WHERE id=?", [...$values, $id]);
                else q('INSERT INTO properties(title,area,description,room_type,rent,deposit,distance,rooms,water,power,wifi,nsfas,lat,lng,owner_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [...$values, $currentUser['id']]);
                flash('Listing submitted for approval.');
                go('dashboard');

            // Moderate a property listing
            case 'verify':
                role('admin');
                $status = $_POST['status'] ?? '';
                if (!in_array($status, ['approved', 'rejected'], true))throw new RuntimeException('Invalid status.');
                $sql = 'UPDATE properties SET status=? WHERE id=?';
                $parameters = [$status, $id];
                q($sql, $parameters);
                go('dashboard');

            // Process an application decision
            case 'decision':
                role('landlord');
                $status = $_POST['status'] ?? '';
                if (!in_array($status, ['accepted', 'rejected'], true))throw new RuntimeException('Invalid status.');
                $db->beginTransaction();
                $application = q('SELECT a.*,p.rooms,p.status AS listing_status FROM applications a JOIN properties p ON p.id=a.property_id WHERE a.id=? AND p.owner_id=? FOR UPDATE', [$id, $currentUser['id']])->fetch();
                if (!$application || $application['status'] !== 'pending' || ($status === 'accepted' && ($application['rooms'] < 1 || $application['listing_status'] !== 'approved')))throw new RuntimeException('Application cannot be updated.');
                $sql = 'UPDATE applications SET status=? WHERE id=?';
                $parameters = [$status, $id];
                q($sql, $parameters);
                if ($status === 'accepted')q('UPDATE properties SET rooms=rooms-1 WHERE id=?', [$application['property_id']]);
                $db->commit();
                go('dashboard');

            default:
                throw new RuntimeException('Unknown action.');
        }
    }
    catch (PDOException $e) {
        if ($db->inTransaction())$db->rollBack();
        $error = 'Unable to save. The record may already exist or a field may be too long.';
    }
    catch (RuntimeException $e) {
        if ($db->inTransaction())$db->rollBack();
        $error = $e->getMessage();
    }
}

// 2. Reusable form and listing rendering functions.
function action($actionName, $id =  0) {
    echo csrf().'<input type="hidden" name="action" value="'.h($actionName).'"><input type="hidden" name="id" value="'.$id.'">';
}
function features($record) {
    foreach (['water' => 'Backup water', 'power' => 'Backup power', 'wifi' => 'Wi-Fi', 'nsfas' => 'NSFAS accepted (self-reported)'] as $field => $value)if ($record[$field])echo '<span class="tag">'.h($value).'</span>';
}
function listing($record) {
     ?>
<article class="listing">
<div class="cover"><span>RESFINDER / MAKHANDA</span><strong>⌂</strong>
</div>
<div class="body"><small><?= h($record['area']) ?> · <?= h($record['distance']) ?> km from campus</small>
<h3><?= h($record['title']) ?>
</h3><b><?= money($record['rent']) ?> / month</b><p><?= h($record['room_type']) ?> · <?= h($record['rooms']) ?> available</p><?php features($record);
     ?><p><a class="button" href="?p=detail&id=<?= $record['id'] ?>">View property</a></p><label><input type="checkbox" name="ids[]" value="<?= $record['id'] ?>" form="compare"> Compare</label>
</div>
</article><?php
}
 ?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ResFinder Makhanda</title><link rel="stylesheet" href="assets/style.css"><link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
</head>
<body>
<header><a class="brand" href="?">ResFinder<span> Makhanda</span></a>
<nav><a href="?p=home">Explore</a><a href="?p=calculator">Budget</a><?php if ($currentUser):
 ?><a href="?p=dashboard">Dashboard</a>
<form method="post"><?php action('logout');
 ?><button class="plain">Sign out</button>
</form><?php else:
 ?><a href="?p=login">Sign in</a><a class="button" href="?p=register">Join</a><?php endif;
 ?>
</nav>
</header>
<main><?php if ($error):
 ?><p class="notice error"><?= h($error) ?></p><?php endif;
if (isset($_SESSION['flash'])) {
    echo '<p class="notice">'.h($_SESSION['flash']).'</p>';
    unset($_SESSION['flash']);
}
// 3. Explore page: search, filters and map.
if ($page === 'home'):
$where = ["status='approved'", 'rooms>0'];
$parameters = [];
if (!empty($_GET['search'])) {
    $where[] = '(title LIKE ? OR area LIKE ?)';
    $parameters[] = '%'.$_GET['search'].'%';
    $parameters[] = '%'.$_GET['search'].'%';
}
if (isset($_GET['max']) && is_numeric($_GET['max'])) {
    $where[] = 'rent<=?';
    $parameters[] = $_GET['max'];
}
foreach (['water', 'power', 'wifi', 'nsfas'] as $field)if (isset($_GET[$field]))$where[] = "$field=1";
$listings = q('SELECT * FROM properties WHERE '.implode(' AND ', $where).' ORDER BY rent', $parameters)->fetchAll();
 ?>
<section class="hero"><small>STUDENT LIVING · MAKHANDA</small>
<h1>Find your home<br>away from home.</h1><p>Compare rent, amenities and distance from campus.</p>
<form class="search" method="get"><input name="search" placeholder="Property or neighbourhood" value="<?= h($_GET['search'] ?? '') ?>"><input type="number" min="0" name="max" placeholder="Maximum rent (R)" value="<?= h($_GET['max'] ?? '') ?>"><button>Find accommodation</button>
<div class="filters"><?php foreach (['water' => 'Backup water', 'power' => 'Backup power', 'wifi' => 'Wi-Fi', 'nsfas' => 'NSFAS'] as $field => $value):
 ?><label><input type="checkbox" name="<?= $field ?>" <?= isset($_GET[$field]) ? 'checked': '' ?>><?= h($value) ?></label><?php endforeach;
 ?>
</div>
</form>
</section>
<div class="sectionhead">
<h2><?= count($listings) ?> available listings</h2>
<form id="compare" method="get"><input type="hidden" name="p" value="compare"><button>Compare selected</button>
</form>
</div>
<div class="grid"><?php foreach ($listings as $record)listing($record);
 ?>
</div><?php if (!$listings)echo '<p>No matching accommodation.</p>';
 ?>
<h2>Explore the map</h2>
<div id="map" data-points="<?= h(json_encode(array_map(fn($record) => array_intersect_key($record, array_flip(['id', 'title', 'lat', 'lng'])), $listings))) ?>">
</div><small>Demo coordinates are illustrative. Map requires internet access.</small>
<?php elseif (in_array($page, ['login', 'register'])):
 ?>
<section class="panel narrow">
<h1><?= $page === 'login' ? 'Welcome back': 'Create your account' ?>
</h1>
<form method="post"><?php action($page);
if ($page === 'register'):
 ?><label>Name<input name="name" required maxlength="100"></label><label>Account type<select name="role"><option value="student">Student</option><option value="landlord">Landlord</option></select></label><?php endif;
 ?><label>Email<input type="email" name="email" required></label><label>Password<input type="password" name="password" required <?= $page === 'register' ? 'minlength="10" maxlength="72"': '' ?>></label><button><?= $page === 'login' ? 'Sign in': 'Register' ?></button>
</form>
</section>
<?php elseif ($page === 'detail'):
$record = prop((int)($_GET['id'] ?? 0));
if (!$record || $record['status'] !== 'approved') {
    echo '<p>Listing unavailable.</p>';
}
else {
     ?>
<section class="panel"><small><?= h($record['area']) ?></small>
<h1><?= h($record['title']) ?>
</h1>
<h2><?= money($record['rent']) ?> / month</h2><p><?= nl2br(h($record['description'])) ?></p><p>Deposit: <?= money($record['deposit']) ?> · <?= h($record['distance']) ?> km · <?= h($record['rooms']) ?> rooms available · <?= h($record['room_type']) ?></p><?php features($record);
     ?><p>Platform approval is not university accreditation. Confirm details before paying.</p><?php if (($currentUser['role'] ?? '') === 'student'):
     ?>
<form method="post"><?php action('save', $record['id']);
     ?><button>Toggle favourite</button>
</form><?php if ($record['rooms'] > 0):
     ?>
<form method="post"><?php action('apply', $record['id']);
     ?><label>Application message<textarea name="message" maxlength="2000"></textarea></label><button>Apply for accommodation</button>
</form><?php endif;
    else:
     ?><a href="?p=login">Sign in as a student to apply</a><?php endif;
     ?>
</section><?php
}
elseif ($page === 'compare'):
$ids = array_slice(array_unique(array_map('intval', (array)($_GET['ids'] ?? []))), 0, 3);
$comparisonProperties = [];
foreach ($ids as $id) {
    $record = prop($id);
    if ($record && $record['status'] === 'approved')$comparisonProperties[] =  $record;
}
 ?>
<h1>Compare accommodation</h1><?php if (!$comparisonProperties)echo '<p>Select up to three listings on the Explore page.</p>';
 ?>
<div class="scroll">
<table>
<tr><th>Feature</th><?php foreach ($comparisonProperties as $record)echo '<th>'.h($record['title']).'</th>';
 ?>
</tr><?php foreach (['rent' => 'Monthly rent', 'deposit' => 'Deposit', 'distance' => 'Distance (km)', 'room_type' => 'Room type', 'rooms' => 'Available rooms', 'water' => 'Backup water', 'power' => 'Backup power', 'wifi' => 'Wi-Fi', 'nsfas' => 'NSFAS (self-reported)'] as $field => $value):
 ?>
<tr><th><?= h($value) ?></th><?php foreach ($comparisonProperties as $record):
 ?><td><?= h(in_array($field, ['water', 'power', 'wifi', 'nsfas']) ? ($record[$field] ? 'Yes': 'No'): (in_array($field, ['rent', 'deposit']) ?  money($record[$field]): $record[$field])) ?></td><?php endforeach;
 ?>
</tr><?php endforeach;
 ?>
</table>
</div>
<?php elseif ($page === 'calculator'):
 ?>
<section class="panel narrow">
<h1>Can I afford it?</h1>
<div id="budget"><?php foreach (['income' => 'Monthly allowance', 'rent' => 'Rent', 'food' => 'Food', 'transport' => 'Transport', 'other' => 'Other expenses'] as $field => $value):
 ?><label><?= h($value) ?> (R)<input type="number" min="0" id="<?= $field ?>" value="<?= $field === 'income' ?  6000: ($field === 'rent' ?  3500: 0) ?>"></label><?php endforeach;
 ?>
<h2 id="balance">
</h2><p>Estimate only. Remember deposits and emergency savings.</p>
</div>
</section>
<?php elseif ($page === 'dashboard' && $currentUser):
 ?>
<h1>Hello, <?= h($currentUser['name']) ?>
</h1><p><?= h(ucfirst($currentUser['role'])) ?> dashboard</p><?php if ($currentUser['role'] === 'student'):
 ?>
<h2>Your applications</h2><?php foreach (q('SELECT a.*,p.title FROM applications a JOIN properties p ON p.id=a.property_id WHERE a.user_id=? ORDER BY a.id DESC', [$currentUser['id']])->fetchAll() as $record):
 ?>
<div class="panel"><?= h($record['title']) ?> · <b><?= h($record['status']) ?></b>
</div><?php endforeach;
 ?>
<h2>Saved accommodation</h2>
<div class="grid"><?php foreach (q("SELECT p.* FROM properties p JOIN favourites f ON f.property_id=p.id WHERE f.user_id=? AND p.status='approved'", [$currentUser['id']])->fetchAll() as $record)listing($record);
 ?>
</div><?php elseif ($currentUser['role'] === 'landlord'):
 ?><a class="button" href="?p=edit">Add property</a>
<h2>Your listings</h2><?php foreach (q('SELECT * FROM properties WHERE owner_id=?', [$currentUser['id']])->fetchAll() as $record):
 ?>
<div class="panel"><?= h($record['title']) ?> · <?= h($record['status']) ?> · <?= h($record['rooms']) ?> rooms <a href="?p=edit&id=<?= $record['id'] ?>">Edit</a>
</div><?php endforeach;
 ?>
<h2>Applications</h2><?php foreach (q('SELECT a.*,p.title,u.name,u.email FROM applications a JOIN properties p ON p.id=a.property_id JOIN users u ON u.id=a.user_id WHERE p.owner_id=?', [$currentUser['id']])->fetchAll() as $record):
 ?>
<div class="panel"><b><?= h($record['title']) ?> — <?= h($record['name']) ?></b><p><?= h($record['email']) ?> · <?= h($record['status']) ?></p><p><?= h($record['message']) ?></p><?php if ($record['status'] === 'pending'):
 ?>
<form method="post"><?php action('decision', $record['id']);
 ?><button name="status" value="accepted">Accept</button> <button name="status" value="rejected">Reject</button>
</form><?php endif;
 ?>
</div><?php endforeach;
else:
 ?>
<h2>Listing moderation</h2><?php foreach (q('SELECT p.*,u.name FROM properties p JOIN users u ON u.id=p.owner_id ORDER BY p.id DESC')->fetchAll() as $record):
 ?>
<div class="panel"><b><?= h($record['title']) ?> · <?= h($record['status']) ?></b><p><?= h($record['name']) ?> · <?= h($record['area']) ?> · <?= money($record['rent']) ?></p><p><?= h($record['description']) ?></p>
<form method="post"><?php action('verify', $record['id']);
 ?><button name="status" value="approved">Approve</button> <button name="status" value="rejected">Reject</button>
</form>
</div><?php endforeach;
 ?>
<h2>Registered users</h2><?php foreach (q('SELECT name,email,role FROM users')->fetchAll() as $record)echo '<p>'.h($record['name'].' · '.$record['email'].' · '.$record['role']).'</p>';
endif;
elseif ($page === 'edit' && ($currentUser['role'] ?? '') === 'landlord'):
$id = (int)($_GET['id'] ?? 0);
$record = $id ?  prop($id):
[];
if ($id && (!$record || $record['owner_id'] !=  $currentUser['id'])) {
    echo '<p>Access denied.</p>';
}
else {
     ?>
<section class="panel narrow">
<h1><?= $id ? 'Edit': 'Add' ?> property</h1>
<form method="post"><?php action('property', $id);
    foreach (['title' => 'Property name', 'area' => 'Neighbourhood', 'description' => 'Description', 'room_type' => 'Room type', 'rent' => 'Monthly rent (R)', 'deposit' => 'Deposit (R)', 'distance' => 'Distance from campus (km)', 'rooms' => 'Available rooms', 'lat' => 'Latitude (optional)', 'lng' => 'Longitude (optional)'] as $field => $value):
     ?><label><?= h($value) ?><input name="<?= $field ?>" value="<?= h($record[$field] ?? '') ?>" <?= in_array($field, ['lat', 'lng']) ? '': 'required' ?>></label><?php endforeach;
    foreach (['water' => 'Backup water', 'power' => 'Backup power', 'wifi' => 'Wi-Fi', 'nsfas' => 'Accepts NSFAS-funded students'] as $field => $value):
     ?><label><input type="checkbox" name="<?= $field ?>" <?= !empty($record[$field]) ? 'checked': '' ?>><?= h($value) ?></label><?php endforeach;
     ?><button>Submit for review</button>
</form>
</section><?php
}
else:
echo '<p>Page unavailable. <a href="?p=login">Sign in</a>.</p>';
endif;
 ?>
</main>
<footer>ResFinder Makhanda · Independent portfolio demonstration · Not affiliated with Rhodes University</footer>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js">
</script>
<script src="assets/app.js">
</script>
</body>
</html>
