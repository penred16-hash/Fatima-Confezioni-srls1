<?php
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require_admin();

$module = $_GET['module'] ?? 'dashboard';

if (isset($_GET['download_backup'])) {
    require_admin();
    $name = basename((string)$_GET['download_backup']);
    $backupDir = dirname(__DIR__, 2) . '/backups';
    $path = $backupDir . '/' . $name;
    if (!preg_match('/^backup-[0-9]{8}-[0-9]{6}\.sqlite$/', $name) || !is_file($path)) {
        http_response_code(404);
        exit('Backup not found.');
    }
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: /admin/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $flash = 'Invalid security token.';
    } else {
        if ($module === 'backups') {
            $source = dirname(__DIR__, 2) . '/data/app.sqlite';
            $backupDir = dirname(__DIR__, 2) . '/backups';
            if (!is_dir($backupDir)) mkdir($backupDir, 0755, true);
            $name = 'backup-' . date('Ymd-His') . '.sqlite';
            if (isset($_POST['restore']) && isset($_POST['backup_name'])) {
                $restoreName = basename((string)$_POST['backup_name']);
                $restorePath = $backupDir . '/' . $restoreName;
                if (preg_match('/^backup-[0-9]{8}-[0-9]{6}\.sqlite$/', $restoreName) && is_file($restorePath)) {
                    $pdo = db();
                    $pdo->exec('PRAGMA wal_checkpoint(FULL)');
                    if (copy($restorePath, $source)) $flash = 'Database restored successfully.';
                    else $flash = 'Database restore failed.';
                } else {
                    $flash = 'Invalid backup file.';
                }
            } elseif (copy($source, $backupDir . '/' . $name)) {
                $size = filesize($backupDir . '/' . $name);
                db()->prepare("INSERT INTO backups (filename,size) VALUES (?,?)")->execute([$name,$size]);
                $flash = 'Backup created successfully.';
            } else {
                $flash = 'Backup could not be created.';
            }
        } elseif (in_array($module,['settings','homepage'],true)) {
            $st = db()->prepare("INSERT OR REPLACE INTO website_settings (key,value) VALUES (?,?)");
            foreach (['public_brand','registered_name','email','commercial_phone','shipping_phone','address','whatsapp','site_url','hero_heading_en','hero_heading_it','hero_description_en','hero_description_it','hero_image'] as $key) {
                $st->execute([$key, trim((string)($_POST[$key] ?? ''))]);
            }
            $flash = 'Settings saved.';
        } elseif ($module === 'enquiries' && isset($_POST['mark_read'])) {
            db()->prepare("UPDATE contact_enquiries SET is_read=1 WHERE id=?")->execute([(int)$_POST['mark_read']]);
            $flash = 'Enquiry marked as read.';
        } elseif ($module === 'enquiries' && isset($_POST['delete'])) {
            db()->prepare("DELETE FROM contact_enquiries WHERE id=?")->execute([(int)$_POST['delete']]);
            $flash = 'Enquiry deleted.';
        } elseif ($module === 'media' && !empty($_FILES['image']['name'])) {
            $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
            $mime = mime_content_type($_FILES['image']['tmp_name']);
            if (!isset($allowed[$mime]) || $_FILES['image']['size'] > 5*1024*1024) {
                $flash = 'Upload rejected. Use JPG, PNG or WebP under 5 MB.';
            } else {
                $folder = dirname(__DIR__) . '/assets/media';
                if (!is_dir($folder)) mkdir($folder, 0755, true);
                $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
                if (move_uploaded_file($_FILES['image']['tmp_name'], $folder . '/' . $name)) {
                    $st = db()->prepare("INSERT INTO media (folder,filename,original_name,mime_type,alt_text,size) VALUES (?,?,?,?,?,?)");
                    $st->execute([trim((string)($_POST['folder'] ?? 'General')), '/assets/media/'.$name, $_FILES['image']['name'], $mime, trim((string)($_POST['alt_text'] ?? '')), $_FILES['image']['size']]);
                    $flash = 'Image uploaded.';
                }
            }
        } elseif ($module === 'products') {
            if (isset($_POST['delete_product'])) {
                db()->prepare("DELETE FROM products WHERE id=?")->execute([(int)$_POST['delete_product']]);
                db()->prepare("INSERT INTO activity_logs (action,details) VALUES (?,?)")->execute(['product_deleted','Product removed']);
                $flash = 'Product deleted.';
            } else {
            $slug = strtolower(trim((string)($_POST['slug'] ?? '')));
            $slug = preg_replace('/[^a-z0-9-]+/', '-', $slug);
            $published = isset($_POST['published']) ? 1 : 0;
            $st = db()->prepare("INSERT INTO products (slug,published,image) VALUES (?,?,?)");
            $st->execute([$slug,$published,trim((string)($_POST['image'] ?? ''))]);
            $id = (int)db()->lastInsertId();
            $tr = db()->prepare("INSERT INTO product_translations (product_id,language,name,description) VALUES (?,?,?,?)");
            $tr->execute([$id,'en',trim((string)$_POST['name_en']),trim((string)$_POST['description_en'])]);
            $tr->execute([$id,'it',trim((string)$_POST['name_it']),trim((string)$_POST['description_it'])]);
            $flash = 'Product saved.';
            }
        } elseif ($module === 'collections') {
            if (isset($_POST['delete_collection'])) {
                db()->prepare("DELETE FROM collections WHERE id=?")->execute([(int)$_POST['delete_collection']]);
                $flash = 'Collection deleted.';
            } else {
                $slug = preg_replace('/[^a-z0-9-]+/', '-', strtolower(trim((string)$_POST['slug'])));
                $st = db()->prepare("INSERT INTO collections (slug,published,banner) VALUES (?,?,?)");
                $st->execute([$slug,isset($_POST['published'])?1:0,trim((string)$_POST['banner'])]);
                $id=(int)db()->lastInsertId();
                $tr=db()->prepare("INSERT INTO collection_translations (collection_id,language,title,description) VALUES (?,?,?,?)");
                $tr->execute([$id,'en',trim((string)$_POST['title_en']),trim((string)$_POST['description_en'])]);
                $tr->execute([$id,'it',trim((string)$_POST['title_it']),trim((string)$_POST['description_it'])]);
                $flash='Collection saved.';
            }
        } elseif ($module === 'services') {
            if (isset($_POST['delete_service'])) {
                db()->prepare("DELETE FROM services WHERE id=?")->execute([(int)$_POST['delete_service']]);
                $flash='Service deleted.';
            } else {
                $st=db()->prepare("INSERT INTO services (sort_order,published,image) VALUES (?,?,?)");
                $st->execute([(int)($_POST['sort_order']??0),isset($_POST['published'])?1:0,trim((string)$_POST['image'])]);
                $id=(int)db()->lastInsertId();
                $tr=db()->prepare("INSERT INTO service_translations (service_id,language,title,description) VALUES (?,?,?,?)");
                $tr->execute([$id,'en',trim((string)$_POST['title_en']),trim((string)$_POST['description_en'])]);
                $tr->execute([$id,'it',trim((string)$_POST['title_it']),trim((string)$_POST['description_it'])]);
                $flash='Service saved.';
            }
        } elseif ($module === 'magazine') {
            if (isset($_POST['delete_article'])) {
                db()->prepare("DELETE FROM articles WHERE id=?")->execute([(int)$_POST['delete_article']]);
                $flash='Article deleted.';
            } else {
                $slug=preg_replace('/[^a-z0-9-]+/', '-', strtolower(trim((string)$_POST['slug'])));
                $published=isset($_POST['published'])?1:0;
                $st=db()->prepare("INSERT INTO articles (slug,published,featured_image,published_at) VALUES (?,?,?,?)");
                $st->execute([$slug,$published,trim((string)$_POST['image']),$published?date('Y-m-d H:i:s'):null]);
                $id=(int)db()->lastInsertId();
                $tr=db()->prepare("INSERT INTO article_translations (article_id,language,title,excerpt,content,meta_description) VALUES (?,?,?,?,?,?)");
                $tr->execute([$id,'en',trim((string)$_POST['title_en']),trim((string)$_POST['excerpt_en']),trim((string)$_POST['content_en']),trim((string)$_POST['meta_en'])]);
                $tr->execute([$id,'it',trim((string)$_POST['title_it']),trim((string)$_POST['excerpt_it']),trim((string)$_POST['content_it']),trim((string)$_POST['meta_it'])]);
                $flash='Article saved.';
            }
        } elseif ($module === 'navigation') {
            $st=db()->prepare("INSERT INTO navigation_items (destination,sort_order,enabled) VALUES (?,?,1)");
            $st->execute([trim((string)$_POST['destination']),(int)($_POST['sort_order']??0)]);
            $id=(int)db()->lastInsertId();
            $tr=db()->prepare("INSERT INTO navigation_translations (item_id,language,label) VALUES (?,?,?)");
            $tr->execute([$id,'en',trim((string)$_POST['label_en'])]);
            $tr->execute([$id,'it',trim((string)$_POST['label_it'])]);
            $flash='Navigation item saved.';
        } elseif ($module === 'media' && isset($_POST['delete_media'])) {
            $item=db_one("SELECT * FROM media WHERE id=?",[(int)$_POST['delete_media']]);
            if ($item) {
                $path=dirname(__DIR__) . $item['filename'];
                if (is_file($path)) unlink($path);
                db()->prepare("DELETE FROM media WHERE id=?")->execute([(int)$_POST['delete_media']]);
                $flash='Media deleted.';
            }
        } elseif ($module === 'account') {
            $current=(string)($_POST['current_password']??'');
            $new=(string)($_POST['new_password']??'');
            $confirm=(string)($_POST['confirm_password']??'');
            $admin=db_one("SELECT * FROM admins WHERE id=?",[(int)$_SESSION['admin_id']]);
            if (!$admin || !password_verify($current,$admin['password_hash'])) $flash='Current password is incorrect.';
            elseif (strlen($new)<12) $flash='New password must be at least 12 characters.';
            elseif (!hash_equals($new,$confirm)) $flash='Passwords do not match.';
            else {
                db()->prepare("UPDATE admins SET password_hash=? WHERE id=?")->execute([password_hash($new,PASSWORD_DEFAULT),(int)$_SESSION['admin_id']]);
                $flash='Password changed.';
            }
        }
    }
}

$counts = [
    'pages' => (int)db_one("SELECT COUNT(*) n FROM pages")['n'],
    'published_pages' => (int)db_one("SELECT COUNT(*) n FROM pages WHERE published=1")['n'],
    'draft_pages' => (int)db_one("SELECT COUNT(*) n FROM pages WHERE published=0")['n'],
    'products' => (int)db_one("SELECT COUNT(*) n FROM products")['n'],
    'collections' => (int)db_one("SELECT COUNT(*) n FROM collections")['n'],
    'articles' => (int)db_one("SELECT COUNT(*) n FROM articles")['n'],
    'enquiries' => (int)db_one("SELECT COUNT(*) n FROM contact_enquiries")['n'],
    'new_enquiries' => (int)db_one("SELECT COUNT(*) n FROM contact_enquiries WHERE is_read=0")['n'],
];
$settings = [];
foreach (db_all("SELECT key,value FROM website_settings") as $row) $settings[$row['key']] = $row['value'];
$media = db_all("SELECT * FROM media ORDER BY id DESC");
$enquiries = db_all("SELECT * FROM contact_enquiries ORDER BY created_at DESC");
$products = db_all("SELECT p.*, pt.name FROM products p LEFT JOIN product_translations pt ON pt.product_id=p.id AND pt.language='en' ORDER BY p.sort_order,p.id");
$collections=db_all("SELECT c.*,ct.title FROM collections c LEFT JOIN collection_translations ct ON ct.collection_id=c.id AND ct.language='en' ORDER BY c.sort_order,c.id");
$services=db_all("SELECT s.*,st.title FROM services s LEFT JOIN service_translations st ON st.service_id=s.id AND st.language='en' ORDER BY s.sort_order,s.id");
$articles=db_all("SELECT a.*,at.title FROM articles a LEFT JOIN article_translations at ON at.article_id=a.id AND at.language='en' ORDER BY a.id DESC");
$navItems=db_all("SELECT n.*,nt.label FROM navigation_items n LEFT JOIN navigation_translations nt ON nt.item_id=n.id AND nt.language='en' ORDER BY n.sort_order,n.id");
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>FATIMA CONFEZIONI SRLS Admin</title><link rel="stylesheet" href="/assets/css/admin.css"></head>
<body><div class="admin-shell">
<button class="admin-mobile-toggle" type="button" aria-label="Toggle menu" aria-expanded="false"><span></span><span></span></button>
<aside class="admin-sidebar">
  <div class="admin-brand"><span>FATIMA</span><small>CONFEZIONI SRLS</small></div>
  <nav class="admin-nav" aria-label="Admin navigation">
    <?php
    $nav = [
      'dashboard'=>['Dashboard','grid'],
      'pages'=>['Pages','file'],
      'homepage'=>['Homepage','layout'],
      'services'=>['Services','layers'],
      'products'=>['Products','package'],
      'collections'=>['Collections','grid'],
      'media'=>['Media Library','image'],
      'magazine'=>['Magazine','book'],
      'navigation'=>['Navigation','link'],
      'enquiries'=>['Contact Enquiries','mail'],
      'preview'=>['Live Preview','eye'],
      'backups'=>['Backup & Restore','archive'],
      'settings'=>['General Settings','settings'],
      'account'=>['Admin Account','user'],
    ];
    foreach ($nav as $key=>$item):
    ?>
    <a class="<?= $module === $key ? 'active' : '' ?>" href="/admin/?module=<?= e($key) ?>">
      <span class="nav-icon" data-icon="<?= e($item[1]) ?>"></span><span><?= e($item[0]) ?></span>
    </a>
    <?php endforeach; ?>
  </nav>
  <a class="admin-logout" href="/admin/?logout=1"><span class="nav-icon" data-icon="logout"></span><span>Log out</span></a>
</aside>
<div class="admin-backdrop"></div>
<main class="admin-main">
<header class="admin-top">
  <div><small>FATIMA CONFEZIONI SRLS</small><h1><?= $module === 'dashboard' ? 'Dashboard' : e(ucwords(str_replace('-',' ', $module))) ?></h1></div>
  <div class="admin-top-actions"><a class="view-site" href="/" target="_blank">View website <span>↗</span></a><div class="admin-avatar" title="<?= e($_SESSION['admin_name'] ?? 'Admin') ?>">A</div></div>
</header>
<?php if (!empty($flash)): ?><p class="alert"><?= e($flash) ?></p><?php endif; ?>
<?php if ($module === 'dashboard'): ?>
<div class="admin-grid">
  <div class="stat">Published pages<strong><?= $counts['published_pages'] ?></strong></div>
  <div class="stat">Draft pages<strong><?= $counts['draft_pages'] ?></strong></div>
  <div class="stat">Published products<strong><?= $counts['products'] ?></strong></div>
  <div class="stat">New enquiries<strong><?= $counts['new_enquiries'] ?></strong></div>
</div>
<section class="panel quick-actions"><h2>Quick actions</h2><div><a href="/admin/?module=homepage">Edit homepage</a><a href="/admin/?module=products">Add product</a><a href="/admin/?module=media">Upload image</a><a href="/admin/?module=magazine">Write article</a></div></section>
<section class="panel"><h2>Recent enquiries</h2><table class="admin-table"><thead><tr><th>Name</th><th>Email</th><th>Subject</th><th>Status</th></tr></thead><tbody><?php if (!$enquiries): ?><tr><td colspan="4" class="empty-table">No enquiries yet. New website enquiries will appear here.</td></tr><?php else: ?><?php foreach(array_slice($enquiries,0,6) as $q): ?><tr><td><?= e($q['name']) ?></td><td><?= e($q['email']) ?></td><td><?= e($q['subject']) ?></td><td><?= $q['is_read']?'Read':'Unread' ?></td></tr><?php endforeach; ?><?php endif; ?></tbody></table></section>
<?php elseif ($module === 'pages'): ?>
<section class="panel"><table class="admin-table"><thead><tr><th>Page</th><th>Slug</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach(db_all("SELECT * FROM pages ORDER BY id") as $p): ?><tr><td><?= e(ucwords(str_replace('-',' ', $p['slug']))) ?></td><td><?= e($p['slug']) ?></td><td><?= $p['published']?'Published':'Draft' ?></td><td><a href="/<?= e($p['slug']==='home'?'en':('en/'.$p['slug'])) ?>" target="_blank">Preview</a></td></tr><?php endforeach; ?></tbody></table></section>
<?php elseif ($module === 'homepage'): ?>
<section class="panel"><form class="admin-form" method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>Hero heading (English)<input name="hero_heading_en" value="<?= e($settings['hero_heading_en'] ?? 'Craftsmanship, experience and Italian excellence.') ?>"></label><label>Hero heading (Italian)<input name="hero_heading_it" value="<?= e($settings['hero_heading_it'] ?? 'Artigianalità, esperienza ed eccellenza italiana.') ?>"></label><label class="full">Hero description (English)<textarea name="hero_description_en" rows="3"><?= e($settings['hero_description_en'] ?? 'We turn ideas into refined garments through care, precision and sartorial vision.') ?></textarea></label><label class="full">Hero description (Italian)<textarea name="hero_description_it" rows="3"><?= e($settings['hero_description_it'] ?? 'Diamo forma alle idee con cura, precisione e una visione sartoriale.') ?></textarea></label><label class="full">Hero image<input name="hero_image" value="<?= e($settings['hero_image'] ?? '/assets/images/cad.webp') ?>"></label><button type="submit">Save homepage</button></form></section>
<?php elseif ($module === 'settings'): ?>
<section class="panel"><form class="admin-form" method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>Public brand<input name="public_brand" value="<?= e($settings['public_brand'] ?? '') ?>"></label><label>Registered business name<input name="registered_name" value="<?= e($settings['registered_name'] ?? '') ?>"></label><label>Email<input type="email" name="email" value="<?= e($settings['email'] ?? '') ?>"></label><label>Commercial phone<input name="commercial_phone" value="<?= e($settings['commercial_phone'] ?? '') ?>"></label><label>Shipping phone<input name="shipping_phone" value="<?= e($settings['shipping_phone'] ?? '') ?>"></label><label>WhatsApp<input name="whatsapp" value="<?= e($settings['whatsapp'] ?? '') ?>"></label><label class="full">Address<textarea name="address" rows="3"><?= e($settings['address'] ?? '') ?></textarea></label><label class="full">Website URL<input name="site_url" value="<?= e($settings['site_url'] ?? '') ?>"></label><button type="submit">Save settings</button></form></section>
<?php elseif ($module === 'media'): ?>
<section class="panel"><form class="admin-form" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>Folder<select name="folder"><option>Homepage</option><option>About Us</option><option>Services</option><option>Products</option><option>Collections</option><option>Magazine</option><option>General Assets</option></select></label><label>Alt text<input name="alt_text"></label><label class="full">Image<input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" required></label><button type="submit">Upload image</button></form></section>
<section class="panel"><table class="admin-table"><thead><tr><th>Preview</th><th>Filename</th><th>Folder</th><th>Alt text</th><th>Action</th></tr></thead><tbody><?php foreach($media as $item): ?><tr><td><img src="<?= e($item['filename']) ?>" width="70" height="70" style="object-fit:cover"></td><td><?= e($item['original_name']) ?></td><td><?= e($item['folder']) ?></td><td><?= e($item['alt_text']) ?></td><td><form method="post" onsubmit="return confirm('Delete this image?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button name="delete_media" value="<?= (int)$item['id'] ?>">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></section>
<?php elseif ($module === 'enquiries'): ?>
<section class="panel"><table class="admin-table"><thead><tr><th>Name</th><th>Company</th><th>Email</th><th>Subject</th><th>Date</th><th>Actions</th></tr></thead><tbody><?php foreach($enquiries as $q): ?><tr><td><?= e($q['name']) ?></td><td><?= e($q['company']) ?></td><td><?= e($q['email']) ?></td><td><?= e($q['subject']) ?></td><td><?= e($q['created_at']) ?></td><td><div class="admin-actions"><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button name="mark_read" value="<?= (int)$q['id'] ?>">Read</button></form><form method="post" onsubmit="return confirm('Delete this enquiry?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button name="delete" value="<?= (int)$q['id'] ?>">Delete</button></form></div></td></tr><?php endforeach; ?></tbody></table></section>
<?php elseif ($module === 'products'): ?>
<section class="panel"><h2>Add product</h2><form class="admin-form" method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>Slug<input name="slug" required placeholder="collection-item"></label><label>Image path<input name="image" placeholder="/assets/images/product-01.jpg"></label><label>Name (English)<input name="name_en" required></label><label>Name (Italian)<input name="name_it"></label><label class="full">Description (English)<textarea name="description_en" rows="3"></textarea></label><label class="full">Description (Italian)<textarea name="description_it" rows="3"></textarea></label><label class="full"><input type="checkbox" name="published" checked> Published</label><button type="submit">Save product</button></form></section>
<section class="panel"><table class="admin-table"><thead><tr><th>Product</th><th>Slug</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($products as $p): ?><tr><td><?= e($p['name']) ?></td><td><?= e($p['slug']) ?></td><td><?= $p['published']?'Published':'Draft' ?></td><td><form method="post" onsubmit="return confirm('Delete this product?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button name="delete_product" value="<?= (int)$p['id'] ?>">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></section>
<?php elseif ($module === 'collections'): ?>
<section class="panel"><h2>Add collection</h2><form class="admin-form" method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>Slug<input name="slug" required></label><label>Banner<input name="banner" placeholder="/assets/images/collection.jpg"></label><label>Title (English)<input name="title_en" required></label><label>Title (Italian)<input name="title_it"></label><label class="full">Description (English)<textarea name="description_en" rows="3"></textarea></label><label class="full">Description (Italian)<textarea name="description_it" rows="3"></textarea></label><label class="full"><input type="checkbox" name="published" checked> Published</label><button type="submit">Save collection</button></form></section>
<section class="panel"><table class="admin-table"><thead><tr><th>Collection</th><th>Slug</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($collections as $c): ?><tr><td><?= e($c['title']) ?></td><td><?= e($c['slug']) ?></td><td><?= $c['published']?'Published':'Draft' ?></td><td><form method="post" onsubmit="return confirm('Delete this collection?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button name="delete_collection" value="<?= (int)$c['id'] ?>">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></section>
<?php elseif ($module === 'services'): ?>
<section class="panel"><h2>Add service</h2><form class="admin-form" method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>Display order<input type="number" name="sort_order" value="0"></label><label>Image<input name="image"></label><label>Title (English)<input name="title_en" required></label><label>Title (Italian)<input name="title_it"></label><label class="full">Description (English)<textarea name="description_en" rows="3"></textarea></label><label class="full">Description (Italian)<textarea name="description_it" rows="3"></textarea></label><label class="full"><input type="checkbox" name="published" checked> Published</label><button type="submit">Save service</button></form></section>
<section class="panel"><table class="admin-table"><thead><tr><th>Service</th><th>Order</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($services as $s): ?><tr><td><?= e($s['title']) ?></td><td><?= (int)$s['sort_order'] ?></td><td><?= $s['published']?'Published':'Draft' ?></td><td><form method="post" onsubmit="return confirm('Delete this service?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button name="delete_service" value="<?= (int)$s['id'] ?>">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></section>
<?php elseif ($module === 'magazine'): ?>
<section class="panel"><h2>Create article</h2><form class="admin-form" method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>Slug<input name="slug" required></label><label>Featured image<input name="image"></label><label>Title (English)<input name="title_en" required></label><label>Title (Italian)<input name="title_it"></label><label>Excerpt (English)<textarea name="excerpt_en" rows="2"></textarea></label><label>Excerpt (Italian)<textarea name="excerpt_it" rows="2"></textarea></label><label class="full">Content (English)<textarea name="content_en" rows="5"></textarea></label><label class="full">Content (Italian)<textarea name="content_it" rows="5"></textarea></label><label class="full">English meta description<input name="meta_en"></label><label class="full">Italian meta description<input name="meta_it"></label><label class="full"><input type="checkbox" name="published"> Published</label><button type="submit">Save article</button></form></section>
<section class="panel"><table class="admin-table"><thead><tr><th>Article</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($articles as $a): ?><tr><td><?= e($a['title']) ?></td><td><?= $a['published']?'Published':'Draft' ?></td><td><form method="post" onsubmit="return confirm('Delete this article?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button name="delete_article" value="<?= (int)$a['id'] ?>">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></section>
<?php elseif ($module === 'navigation'): ?>
<section class="panel"><form class="admin-form" method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>Destination<input name="destination" required placeholder="/en/products"></label><label>Display order<input type="number" name="sort_order" value="0"></label><label>Label (English)<input name="label_en" required></label><label>Label (Italian)<input name="label_it"></label><button type="submit">Add navigation item</button></form></section>
<section class="panel"><table class="admin-table"><thead><tr><th>Label</th><th>Destination</th><th>Order</th></tr></thead><tbody><?php foreach($navItems as $n): ?><tr><td><?= e($n['label']) ?></td><td><?= e($n['destination']) ?></td><td><?= (int)$n['sort_order'] ?></td></tr><?php endforeach; ?></tbody></table></section>
<?php elseif ($module === 'account'): ?>
<section class="panel"><form class="admin-form" method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label class="full">Current password<input type="password" name="current_password" required></label><label>New password<input type="password" name="new_password" minlength="12" required></label><label>Confirm password<input type="password" name="confirm_password" minlength="12" required></label><button type="submit">Change password</button></form></section>
<?php elseif ($module === 'backups'): ?>
<section class="panel"><p>Create a database backup stored outside the public web directory.</p><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button type="submit">Create backup</button></form></section>
<section class="panel"><table class="admin-table"><thead><tr><th>Backup</th><th>Size</th><th>Created</th><th>Actions</th></tr></thead><tbody><?php foreach(db_all("SELECT * FROM backups ORDER BY id DESC") as $b): ?><tr><td><?= e($b['filename']) ?></td><td><?= round($b['size']/1024,1) ?> KB</td><td><?= e($b['created_at']) ?></td><td><div class="admin-actions"><a href="/admin/?download_backup=<?= urlencode($b['filename']) ?>">Download</a><form method="post" onsubmit="return confirm('Restore this database? This replaces current data.')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="backup_name" value="<?= e($b['filename']) ?>"><button name="restore" value="1">Restore</button></form></div></td></tr><?php endforeach; ?></tbody></table></section>
<?php elseif ($module === 'preview'): ?>
<section class="panel"><div class="admin-actions"><a href="/" target="_blank">Open desktop preview</a><a href="/it/" target="_blank">Open Italian preview</a></div><iframe class="preview-frame" src="/" title="Live website preview"></iframe></section>
<?php else: ?>
<section class="panel"><p>This section is ready for structured CMS management. Core routing, translations and settings are active; use the Products and Media modules for published content.</p></section>
<?php endif; ?>
</main></div>
<script>
const adminToggle=document.querySelector('.admin-mobile-toggle');
const adminSidebar=document.querySelector('.admin-sidebar');
const adminBackdrop=document.querySelector('.admin-backdrop');
const closeAdminMenu=()=>{adminSidebar?.classList.remove('open');adminBackdrop?.classList.remove('open');adminToggle?.setAttribute('aria-expanded','false');};
adminToggle?.addEventListener('click',()=>{const open=!adminSidebar.classList.contains('open');adminSidebar.classList.toggle('open',open);adminBackdrop.classList.toggle('open',open);adminToggle.setAttribute('aria-expanded',String(open));});
adminBackdrop?.addEventListener('click',closeAdminMenu);
adminSidebar?.querySelectorAll('a').forEach(link=>link.addEventListener('click',closeAdminMenu));
</script>
</body></html>
