<?php
require __DIR__ . '/bootstrap.php';
$sql = file_get_contents(__DIR__ . '/schema.sql');
foreach (preg_split('/;\s*(?:\r?\n|$)/', $sql) as $statement) {
    $statement = trim($statement);
    if ($statement !== '') db()->exec($statement);
}

$existing = db_one("SELECT id FROM admins LIMIT 1");
if (!$existing) {
    $password = getenv('ADMIN_PASSWORD');
    if ($password === false || $password === '') {
        throw new RuntimeException('Set ADMIN_PASSWORD before creating the initial admin account.');
    }
    $email = getenv('ADMIN_EMAIL') ?: 'admin@confifashionservice.com';
    $st = db()->prepare("INSERT INTO admins (email,password_hash,name) VALUES (?,?,?)");
    $st->execute([$email, password_hash($password, PASSWORD_DEFAULT), 'Website Owner']);
}

$defaults = [
    'public_brand' => 'FATIMA CONFEZIONI SRLS',
    'registered_name' => 'FATIMA CONFEZIONI SRLS',
    'email' => 'hello@confifashionservice.com',
    'commercial_phone' => '+39 352 0628677',
    'shipping_phone' => '+39 049 9801868',
    'address' => 'Via 1ª Strada, 4 — 30032 Fiesso d’Artico (VE), Italy',
];
$st = db()->prepare("INSERT OR REPLACE INTO website_settings (key,value) VALUES (?,?)");
foreach ($defaults as $key => $value) $st->execute([$key,$value]);

$pages = ['home','about-us','services','products','sustainability','magazine','contact'];
foreach ($pages as $slug) {
    db()->exec("INSERT OR IGNORE INTO pages (slug) VALUES (" . db()->quote($slug) . ")");
}
$folders = ['Homepage','About Us','Services','Products','Collections','Sustainability','Magazine','General Assets'];
$folder = db()->prepare("INSERT OR IGNORE INTO media_folders (name) VALUES (?)");
foreach ($folders as $name) $folder->execute([$name]);
echo "Installation complete.\n";
