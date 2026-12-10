<?php
/**
 * PropDirect JSON API  (PHP 8+, PDO MySQL)
 * Use: api/index.php?r=<action>
 */
$config = require __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

session_name('pdsid');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_start();

/* ---------- helpers ---------- */
function out($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function fail($msg, $code = 400) { out(['ok' => false, 'error' => $msg], $code); }

function db() {
    static $pdo = null;
    global $config;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $config['db_host'], $config['db_port'], $config['db_name']);
        $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}
function input() {
    static $d = null;
    if ($d === null) {
        $raw = file_get_contents('php://input');
        $d = $raw ? json_decode($raw, true) : [];
        if (!is_array($d)) $d = [];
    }
    return $d;
}
/** Text se tags / < > hata deta hai (stored XSS se bachav). */
function clean($v, $max = 255) {
    $v = trim(strip_tags((string)$v));
    $v = str_replace(['<', '>'], '', $v);
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $v);
    return mb_substr($v, 0, $max);
}
function valid_mobile($m) { return (bool)preg_match('/^[6-9]\d{9}$/', $m); }
function digits($v) { return preg_replace('/\D/', '', (string)$v); }

function current_user() {
    static $cache = false;
    if ($cache !== false) return $cache;
    if (empty($_SESSION['uid'])) return $cache = null;
    $st = db()->prepare('SELECT id,name,email,phone,role FROM users WHERE id=?');
    $st->execute([$_SESSION['uid']]);
    $u = $st->fetch();
    return $cache = ($u ?: null);
}
function require_login() { $u = current_user(); if (!$u) fail('Please log in first.', 401); return $u; }
function require_admin() { $u = require_login(); if ($u['role'] !== 'admin') fail('Admin access required.', 403); return $u; }

function active_subscription($uid) {
    $st = db()->prepare('SELECT s.id, s.plan_id, s.starts_at, s.expires_at, p.name AS plan_name,
                                p.contact_limit, p.visit_limit
                         FROM subscriptions s JOIN plans p ON p.id = s.plan_id
                         WHERE s.user_id = ? AND s.expires_at >= CURDATE()
                         ORDER BY s.expires_at DESC, s.id DESC LIMIT 1');
    $st->execute([$uid]);
    return $st->fetch() ?: null;
}
function usage_counts($uid, $sub) {
    if (!$sub) return ['contactsUsed' => 0, 'visitsUsed' => 0];
    $q = db()->prepare('SELECT COUNT(*) FROM contact_unlocks WHERE user_id=? AND subscription_id=?');
    $q->execute([$uid, $sub['id']]);
    $c = (int)$q->fetchColumn();
    $q = db()->prepare("SELECT COUNT(*) FROM appointments WHERE user_id=? AND status<>'Cancelled' AND created_at>=?");
    $q->execute([$uid, $sub['starts_at']]);
    return ['contactsUsed' => $c, 'visitsUsed' => (int)$q->fetchColumn()];
}
function sub_out($uid) {
    $sub = active_subscription($uid);
    if (!$sub) return null;
    $u = usage_counts($uid, $sub);
    return [
        'planId' => $sub['plan_id'], 'planName' => $sub['plan_name'], 'expiresAt' => $sub['expires_at'],
        'contactLimit' => $sub['contact_limit'] === null ? null : (int)$sub['contact_limit'],
        'visitLimit'   => $sub['visit_limit']   === null ? null : (int)$sub['visit_limit'],
        'contactsUsed' => $u['contactsUsed'], 'visitsUsed' => $u['visitsUsed'],
    ];
}

function user_out($u) {
    return $u ? ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'],
                 'phone' => $u['phone'], 'role' => $u['role']] : null;
}
function prop_out($r, $showContact = false) {
    $o = [
        'id' => (int)$r['id'], 'title' => $r['title'], 'purpose' => $r['purpose'], 'type' => $r['type'],
        'city' => $r['city'], 'locality' => $r['locality'], 'address' => $r['address'],
        'price' => (int)$r['price'], 'pricePerSqFt' => (int)$r['price_per_sqft'],
        'bedrooms' => (int)$r['bedrooms'], 'bathrooms' => (int)$r['bathrooms'], 'area' => (int)$r['area'],
        'hue' => (int)$r['hue'], 'status' => $r['status'],
        'isVerified' => (bool)$r['is_verified'], 'isExclusive' => (bool)$r['is_exclusive'],
        'reraApproved' => (bool)$r['rera_approved'], 'constructionStatus' => $r['construction_status'],
        'amenities' => json_decode($r['amenities'], true) ?: [], 'description' => $r['description'],
        'owner' => ['name' => $r['owner_name']],
        'postedBy' => $r['posted_by'] === null ? null : (int)$r['posted_by'],
    ];
    if (!empty($r['image_url'])) $o['image'] = $r['image_url'];
    if ($showContact) { $o['owner']['phone'] = $r['owner_phone']; $o['owner']['email'] = $r['owner_email']; }
    return $o;
}
function appt_out($r) {
    return ['id' => $r['code'], 'pid' => (int)$r['property_id'], 'date' => $r['visit_date'], 'time' => $r['visit_time'],
            'visitors' => (int)$r['visitors'], 'status' => $r['status'], 'name' => $r['name'], 'mobile' => $r['mobile']];
}
function plan_out($r) {
    return ['id' => $r['id'], 'name' => $r['name'], 'price' => (int)$r['price'], 'days' => (int)$r['days'],
            'featured' => (bool)$r['featured'], 'perks' => json_decode($r['perks'], true) ?: []];
}
function project_out($r) {
    return ['id' => $r['id'], 'name' => $r['name'], 'developer' => $r['developer'], 'city' => $r['city'],
            'locality' => $r['locality'], 'priceFrom' => (int)$r['price_from'], 'config' => $r['config'],
            'status' => $r['status'], 'possession' => $r['possession'], 'hue' => (int)$r['hue'], 'rera' => $r['rera']];
}

/* ---------- actions ---------- */
function a_bootstrap() {
    $pdo = db(); $u = current_user(); $uid = $u ? (int)$u['id'] : 0;
    $isAdmin = $u && $u['role'] === 'admin';

    $unlocked = [];
    $sub = $u ? active_subscription($uid) : null;
    if ($sub) {
        $q = $pdo->prepare('SELECT property_id FROM contact_unlocks WHERE user_id=?');
        $q->execute([$uid]);
        $unlocked = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
    }
    $st = $pdo->prepare("SELECT * FROM properties WHERE status='Active' OR posted_by = ? ORDER BY created_at DESC, id ASC");
    $st->execute([$uid]);
    $props = [];
    foreach ($st->fetchAll() as $r) {
        $show = $isAdmin || ((int)$r['posted_by'] === $uid && $uid > 0) || in_array((int)$r['id'], $unlocked, true);
        $props[] = prop_out($r, $show);
    }
    $plans = array_map('plan_out', $pdo->query('SELECT * FROM plans WHERE is_active=1 ORDER BY price')->fetchAll());
    $projects = array_map('project_out', $pdo->query('SELECT * FROM projects ORDER BY id')->fetchAll());

    $saved = $appts = $pays = [];
    if ($u) {
        $q = $pdo->prepare('SELECT property_id FROM saved_properties WHERE user_id=? ORDER BY created_at');
        $q->execute([$uid]); $saved = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
        $q = $pdo->prepare('SELECT * FROM appointments WHERE user_id=? ORDER BY created_at DESC, id DESC');
        $q->execute([$uid]); $appts = array_map('appt_out', $q->fetchAll());
        $q = $pdo->prepare("SELECT py.txn_id, py.total, py.method, py.created_at, pl.name AS plan_name
                            FROM payments py JOIN plans pl ON pl.id = py.plan_id
                            WHERE py.user_id=? AND py.status='Success' ORDER BY py.id DESC");
        $q->execute([$uid]);
        foreach ($q->fetchAll() as $p) {
            $pays[] = ['txn' => $p['txn_id'], 'plan' => $p['plan_name'], 'amount' => (int)$p['total'],
                       'method' => $p['method'], 'date' => substr($p['created_at'], 0, 10)];
        }
    }
    out(['ok' => true, 'user' => user_out($u), 'subscription' => $u ? sub_out($uid) : null,
         'properties' => $props, 'plans' => $plans, 'projects' => $projects,
         'saved' => $saved, 'appointments' => $appts, 'payments' => $pays]);
}

function a_register() {
    $in = input();
    $name = clean($in['name'] ?? '', 80);
    $email = strtolower(trim((string)($in['email'] ?? '')));
    $pass = (string)($in['password'] ?? '');
    $phone = digits($in['phone'] ?? '');
    if (mb_strlen($name) < 2) fail('Please enter your full name.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) fail('Enter a valid email address.');
    if (strlen($pass) < 6) fail('Password must be at least 6 characters.');
    if ($phone !== '' && !valid_mobile($phone)) fail('Enter a valid 10-digit Indian mobile number.');
    $st = db()->prepare('SELECT id FROM users WHERE email=?'); $st->execute([$email]);
    if ($st->fetch()) fail('This email is already registered. Please log in.', 409);
    $st = db()->prepare('INSERT INTO users (name,email,phone,password_hash,role) VALUES (?,?,?,?,?)');
    $st->execute([$name, $email, $phone ?: null, password_hash($pass, PASSWORD_DEFAULT), 'user']);
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)db()->lastInsertId();
    out(['ok' => true]);
}

function a_login() {
    $in = input();
    $email = strtolower(trim((string)($in['email'] ?? '')));
    $pass = (string)($in['password'] ?? '');
    if (($_SESSION['fail_until'] ?? 0) > time()) fail('Too many attempts. Please try again in a few minutes.', 429);
    $st = db()->prepare('SELECT id,password_hash FROM users WHERE email=?'); $st->execute([$email]);
    $r = $st->fetch();
    if (!$r || !password_verify($pass, $r['password_hash'])) {
        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
        if ($_SESSION['fails'] >= 8) { $_SESSION['fail_until'] = time() + 300; $_SESSION['fails'] = 0; }
        fail('Invalid email or password.', 401);
    }
    $_SESSION['fails'] = 0;
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$r['id'];
    out(['ok' => true]);
}

function a_logout() {
    $_SESSION = [];
    session_destroy();
    out(['ok' => true]);
}

function a_save_toggle() {
    $u = require_login(); $pid = (int)(input()['property_id'] ?? 0);
    $st = db()->prepare('SELECT id FROM properties WHERE id=?'); $st->execute([$pid]);
    if (!$st->fetch()) fail('Property not found.', 404);
    $st = db()->prepare('DELETE FROM saved_properties WHERE user_id=? AND property_id=?');
    $st->execute([$u['id'], $pid]);
    $saved = $st->rowCount() === 0;
    if ($saved) db()->prepare('INSERT INTO saved_properties (user_id,property_id) VALUES (?,?)')->execute([$u['id'], $pid]);
    $q = db()->prepare('SELECT property_id FROM saved_properties WHERE user_id=? ORDER BY created_at');
    $q->execute([$u['id']]);
    out(['ok' => true, 'saved' => array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN)), 'isSaved' => $saved]);
}

function a_property_create() {
    $u = require_login(); $in = input();
    $title = clean($in['title'] ?? '', 160);
    $purpose = $in['purpose'] ?? '';
    $type = clean($in['type'] ?? '', 40);
    $city = clean($in['city'] ?? '', 60);
    $locality = clean($in['locality'] ?? '', 100);
    $price = (int)($in['price'] ?? 0);
    $area = (int)($in['area'] ?? 0);
    $bhk = max(0, min(20, (int)($in['bedrooms'] ?? 0)));
    $bath = max(0, min(20, (int)($in['bathrooms'] ?? 0)));
    $phone = digits($in['phone'] ?? '');
    $email = strtolower(trim((string)($in['email'] ?? '')));
    $desc = clean($in['description'] ?? '', 2000);
    if (mb_strlen($title) < 5) fail('Title must be at least 5 characters.');
    if (!in_array($purpose, ['Buy', 'Rent', 'Commercial'], true)) fail('Invalid listing purpose.');
    if ($type === '' || $city === '' || $locality === '') fail('Type, city and locality are required.');
    if ($price <= 0 || $area <= 0) fail('Enter a valid property price and area.');
    if (!valid_mobile($phone)) fail('Enter a valid 10-digit Indian mobile number.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Enter a valid contact email.');
    $st = db()->prepare("INSERT INTO properties
        (title,purpose,type,city,locality,address,price,price_per_sqft,bedrooms,bathrooms,area,hue,status,
         is_verified,is_exclusive,rera_approved,construction_status,amenities,description,
         owner_name,owner_phone,owner_email,posted_by)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,205,'Active',0,0,0,'Ready to Move',?,?,?,?,?,?)");
    $st->execute([$title, $purpose, $type, $city, $locality, "$locality, $city", $price, (int)round($price / $area),
        $bhk, $bath, $area, json_encode(['Security', 'Power Backup']), $desc,
        $u['name'], '+91 ' . $phone, $email, $u['id']]);
    $id = (int)db()->lastInsertId();
    $q = db()->prepare('SELECT * FROM properties WHERE id=?'); $q->execute([$id]);
    out(['ok' => true, 'property' => prop_out($q->fetch(), true)]);
}

function a_unlock_contact() {
    $u = require_login(); $pid = (int)(input()['property_id'] ?? 0);
    $q = db()->prepare('SELECT * FROM properties WHERE id=?'); $q->execute([$pid]);
    $p = $q->fetch();
    if (!$p) fail('Property not found.', 404);
    if ($u['role'] === 'admin' || (int)$p['posted_by'] === (int)$u['id']) {
        out(['ok' => true, 'owner' => ['name' => $p['owner_name'], 'phone' => $p['owner_phone'], 'email' => $p['owner_email']]]);
    }
    $sub = active_subscription((int)$u['id']);
    if (!$sub) fail('Activate a membership pass to unlock owner contacts.', 402);
    $q = db()->prepare('SELECT 1 FROM contact_unlocks WHERE user_id=? AND property_id=?');
    $q->execute([$u['id'], $pid]);
    if (!$q->fetch()) {
        $use = usage_counts((int)$u['id'], $sub);
        if ($sub['contact_limit'] !== null && $use['contactsUsed'] >= (int)$sub['contact_limit'])
            fail('Your pass has reached its owner-contact limit. Upgrade your pass to unlock more.', 402);
        db()->prepare('INSERT INTO contact_unlocks (user_id,property_id,subscription_id) VALUES (?,?,?)')
            ->execute([$u['id'], $pid, $sub['id']]);
    }
    out(['ok' => true, 'owner' => ['name' => $p['owner_name'], 'phone' => $p['owner_phone'], 'email' => $p['owner_email']],
         'subscription' => sub_out((int)$u['id'])]);
}

function a_appointment_create() {
    $u = require_login(); $in = input();
    $pid = (int)($in['property_id'] ?? 0);
    $date = (string)($in['date'] ?? ''); $time = clean($in['time'] ?? '', 20);
    $name = clean($in['name'] ?? '', 80); $mobile = digits($in['mobile'] ?? '');
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) fail('Select a valid visit date.');
    if ($date < date('Y-m-d')) fail('Select a future visit date.');
    if (!in_array($time, ['10:00 AM', '12:00 PM', '03:00 PM', '05:00 PM'], true)) fail('Select a time slot.');
    if (mb_strlen($name) < 2) fail('Enter your name.');
    if (!valid_mobile($mobile)) fail('Enter a valid 10-digit mobile number.');
    $q = db()->prepare("SELECT id FROM properties WHERE id=? AND status='Active'"); $q->execute([$pid]);
    if (!$q->fetch()) fail('Property not available.', 404);

    $sub = active_subscription((int)$u['id']);
    if (!$sub) fail('Site visit booking unlocks after you buy a membership plan.', 402);
    if ($sub['visit_limit'] !== null) {
        $use = usage_counts((int)$u['id'], $sub);
        if ($use['visitsUsed'] >= (int)$sub['visit_limit'])
            fail('Your pass has reached its site-visit limit. Upgrade your pass to book more visits.', 402);
    }
    for ($i = 0; $i < 5; $i++) {
        $code = 'PD-' . random_int(10000000, 99999999);
        try {
            db()->prepare('INSERT INTO appointments (code,property_id,user_id,name,mobile,visit_date,visit_time,visitors,status)
                           VALUES (?,?,?,?,?,?,?,1,\'Pending\')')
                ->execute([$code, $pid, $u['id'], $name, $mobile, $date, $time]);
            break;
        } catch (PDOException $e) { if ($i === 4) throw $e; }
    }
    $q = db()->prepare('SELECT * FROM appointments WHERE code=?'); $q->execute([$code]);
    out(['ok' => true, 'appointment' => appt_out($q->fetch())]);
}

function a_appointment_update() {
    $u = require_login(); $in = input();
    $code = (string)($in['code'] ?? ''); $act = (string)($in['action'] ?? '');
    $q = db()->prepare('SELECT * FROM appointments WHERE code=? AND user_id=?'); $q->execute([$code, $u['id']]);
    $a = $q->fetch();
    if (!$a) fail('Appointment not found.', 404);
    if ($act === 'cancel') {
        db()->prepare("UPDATE appointments SET status='Cancelled' WHERE id=?")->execute([$a['id']]);
    } elseif ($act === 'reschedule') {
        db()->prepare("UPDATE appointments SET visit_date=DATE_ADD(visit_date, INTERVAL 7 DAY), status='Pending' WHERE id=?")->execute([$a['id']]);
    } else fail('Invalid action.');
    $q = db()->prepare('SELECT * FROM appointments WHERE id=?'); $q->execute([$a['id']]);
    out(['ok' => true, 'appointment' => appt_out($q->fetch())]);
}

function a_checkout() {
    $u = require_login(); $in = input(); global $config;
    $planId = (string)($in['plan_id'] ?? ''); $method = (string)($in['method'] ?? '');
    if (!in_array($method, ['card', 'upi', 'netbanking'], true)) fail('Invalid payment method.');
    $ref = clean($in['ref'] ?? '', 80);
    $q = db()->prepare('SELECT * FROM plans WHERE id=? AND is_active=1'); $q->execute([$planId]);
    $plan = $q->fetch();
    if (!$plan) fail('Plan not found.', 404);
    $base = (int)$plan['price']; $gst = (int)round($base * $config['gst_rate']); $total = $base + $gst;
    $txn = 'PAY-' . strtoupper(bin2hex(random_bytes(5)));
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Demo gateway: payment hamesha success maana jata hai. Real gateway (Razorpay etc.) yahin verify karein.
        $pdo->prepare("INSERT INTO payments (txn_id,user_id,plan_id,base_amount,gst_amount,total,method,reference,status)
                       VALUES (?,?,?,?,?,?,?,?,'Success')")
            ->execute([$txn, $u['id'], $planId, $base, $gst, $total, $method, $ref ?: null]);
        $payId = (int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO subscriptions (user_id,plan_id,payment_id,starts_at,expires_at)
                       VALUES (?,?,?,NOW(),DATE_ADD(CURDATE(), INTERVAL ? DAY))')
            ->execute([$u['id'], $planId, $payId, (int)$plan['days']]);
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
    $sub = sub_out((int)$u['id']);
    out(['ok' => true, 'txn' => $txn, 'plan' => $plan['name'], 'base' => $base, 'gst' => $gst, 'total' => $total,
         'method' => $method, 'validUntil' => $sub['expiresAt'], 'subscription' => $sub]);
}

function a_project_enquiry() {
    $u = current_user(); $in = input();
    $pid = (string)($in['project_id'] ?? ''); $name = clean($in['name'] ?? '', 80); $phone = digits($in['phone'] ?? '');
    if (mb_strlen($name) < 2) fail('Enter your name.');
    if (!valid_mobile($phone)) fail('Enter a valid 10-digit mobile number.');
    $q = db()->prepare('SELECT id FROM projects WHERE id=?'); $q->execute([$pid]);
    if (!$q->fetch()) fail('Project not found.', 404);
    db()->prepare('INSERT INTO project_enquiries (project_id,user_id,name,phone) VALUES (?,?,?,?)')
        ->execute([$pid, $u ? $u['id'] : null, $name, $phone]);
    out(['ok' => true]);
}

function a_subscribe() {
    $email = strtolower(trim((string)(input()['email'] ?? '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) fail('Enter a valid email address.');
    db()->prepare('INSERT IGNORE INTO subscribers (email) VALUES (?)')->execute([$email]);
    out(['ok' => true]);
}

/* ----- admin ----- */
function a_admin_data() {
    require_admin(); $pdo = db();
    $props = array_map(function ($r) { return prop_out($r, true); },
        $pdo->query('SELECT * FROM properties ORDER BY id DESC')->fetchAll());
    $appts = array_map('appt_out', $pdo->query('SELECT * FROM appointments ORDER BY created_at DESC, id DESC')->fetchAll());
    $rev = (int)$pdo->query("SELECT COALESCE(SUM(total),0) FROM payments WHERE status='Success'")->fetchColumn();
    $users = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    out(['ok' => true, 'properties' => $props, 'appointments' => $appts, 'revenue' => $rev, 'users' => $users]);
}
function a_property_status() {
    require_admin(); $in = input();
    $s = (string)($in['status'] ?? '');
    if (!in_array($s, ['Active', 'Inactive'], true)) fail('Invalid status.');
    db()->prepare('UPDATE properties SET status=? WHERE id=?')->execute([$s, (int)($in['id'] ?? 0)]);
    out(['ok' => true]);
}
function a_property_update() {
    require_admin(); $in = input(); $id = (int)($in['id'] ?? 0);
    $title = clean($in['title'] ?? '', 160); $loc = clean($in['locality'] ?? '', 100);
    $desc = clean($in['description'] ?? '', 2000); $price = (int)($in['price'] ?? 0);
    if (mb_strlen($title) < 5 || $loc === '' || $price <= 0) fail('Title, locality and a valid price are required.');
    $q = db()->prepare('SELECT city,area FROM properties WHERE id=?'); $q->execute([$id]);
    $p = $q->fetch();
    if (!$p) fail('Property not found.', 404);
    db()->prepare('UPDATE properties SET title=?, locality=?, address=?, description=?, price=?, price_per_sqft=? WHERE id=?')
        ->execute([$title, $loc, "$loc, " . $p['city'], $desc, $price, (int)round($price / max(1, (int)$p['area'])), $id]);
    out(['ok' => true]);
}
function a_property_delete() {
    require_admin();
    db()->prepare('DELETE FROM properties WHERE id=?')->execute([(int)(input()['id'] ?? 0)]);
    out(['ok' => true]);
}
function a_appointment_status() {
    require_admin(); $in = input();
    $s = (string)($in['status'] ?? '');
    if (!in_array($s, ['Pending', 'Confirmed', 'Completed', 'Cancelled'], true)) fail('Invalid status.');
    db()->prepare('UPDATE appointments SET status=? WHERE code=?')->execute([$s, (string)($in['code'] ?? '')]);
    out(['ok' => true]);
}
function a_plan_update() {
    require_admin(); $in = input();
    $price = $in['price'] ?? null;
    if (!is_numeric($price) || $price < 0 || $price > 10000000) fail('Invalid plan price.');
    db()->prepare('UPDATE plans SET price=? WHERE id=?')->execute([(int)$price, (string)($in['id'] ?? '')]);
    out(['ok' => true]);
}

/* ---------- router ---------- */
$action = $_GET['r'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'PropDirect') fail('Invalid request.', 403);

$routes = [
    'bootstrap' => 'a_bootstrap', 'register' => 'a_register', 'login' => 'a_login', 'logout' => 'a_logout',
    'save_toggle' => 'a_save_toggle', 'property_create' => 'a_property_create', 'unlock_contact' => 'a_unlock_contact',
    'appointment_create' => 'a_appointment_create', 'appointment_update' => 'a_appointment_update',
    'checkout' => 'a_checkout', 'project_enquiry' => 'a_project_enquiry', 'subscribe' => 'a_subscribe',
    'admin_data' => 'a_admin_data', 'property_status' => 'a_property_status', 'property_update' => 'a_property_update',
    'property_delete' => 'a_property_delete', 'appointment_status' => 'a_appointment_status', 'plan_update' => 'a_plan_update',
];
if (!isset($routes[$action])) fail('Unknown action.', 404);
if ($action !== 'bootstrap' && $method === 'GET' && $action !== 'admin_data') fail('Use POST.', 405);

try {
    $routes[$action]();
} catch (PDOException $e) {
    error_log('PropDirect DB error: ' . $e->getMessage());
    fail('Database error. MySQL chal raha hai? database import hua? api/config.php check karein.', 500);
} catch (Throwable $e) {
    error_log('PropDirect error: ' . $e->getMessage());
    fail('Server error.', 500);
}
