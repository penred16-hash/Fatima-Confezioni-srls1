<?php
require dirname(__DIR__) . '/app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/') === '/enquire') {
    if (!csrf_verify()) {
        http_response_code(400);
        exit('Invalid request.');
    }
    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $subject = trim((string)($_POST['subject'] ?? ''));
    $message = trim((string)($_POST['message'] ?? ''));
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $subject === '' || $message === '' || empty($_POST['privacy'])) {
        http_response_code(422);
        exit('Please complete all required fields.');
    }
    $st = db()->prepare("INSERT INTO contact_enquiries (name,company,email,phone,subject,message,privacy_consent) VALUES (?,?,?,?,?,?,1)");
    $st->execute([$name, trim((string)($_POST['company'] ?? '')), $email, trim((string)($_POST['phone'] ?? '')), $subject, $message]);
    header('Location: /' . ($_SESSION['lang'] ?? 'en') . '/contact?sent=1');
    exit;
}

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = rtrim($path, '/');
$path = $path === '' ? '/' : $path;
$segments = array_values(array_filter(explode('/', $path)));
$lang = $segments[0] === 'it' ? 'it' : ($segments[0] === 'en' ? 'en' : ($_SESSION['lang'] ?? 'en'));
$_SESSION['lang'] = $lang;
$route = count($segments) && in_array($segments[0], ['en', 'it'], true) ? '/' . implode('/', array_slice($segments, 1)) : $path;
$italianRoutes = ['/' => '/', '/chi-siamo' => '/about-us', '/servizi' => '/services', '/startup' => '/startups', '/prodotti' => '/products', '/sostenibilita' => '/sustainability', '/rivista' => '/magazine', '/contatti' => '/contact', '/privacy' => '/privacy', '/cookie-policy' => '/cookie-policy'];
if ($lang === 'it' && isset($italianRoutes[$route])) $route = $italianRoutes[$route];

$settings = db_all("SELECT key, value FROM website_settings");
$setting = [];
foreach ($settings as $row) $setting[$row['key']] = $row['value'];
$setting = array_merge([
    'public_brand' => 'FATIMA CONFEZIONI SRLS',
    'registered_name' => 'FATIMA CONFEZIONI SRLS',
    'email' => 'hello@confifashionservice.com',
    'commercial_phone' => '+39 352 0628677',
    'shipping_phone' => '+39 049 9801868',
    'address' => 'Via 1ª Strada, 4 — 30032 Fiesso d’Artico (VE), Italy',
], $setting);

function page_title(string $title, string $lang, array $setting): string {
    $brand = $setting['public_brand'] ?? 'FATIMA CONFEZIONI SRLS';
    return $title . ' — ' . $brand;
}

function nav_link(string $lang, string $slug, string $label): string {
    $prefix = '/' . $lang;
    $href = $slug === 'home' ? $prefix . '/' : $prefix . '/' . $slug;
    return '<a href="' . e($href) . '">' . e($label) . '</a>';
}

$labels = $lang === 'it'
    ? ['Home','Chi siamo','Servizi','Prodotti','Sostenibilità','Magazine','Contatti','Contattaci']
    : ['Home','About Us','Services','Products','Sustainability','Magazine','Contact','Contact Us'];
$pageTitle = $lang === 'it' ? 'Fabbricazione abbigliamento italiano' : 'Italian Fashion Manufacturing';
$description = $lang === 'it'
    ? 'Artigianalità italiana, esperienza e eccellenza nella produzione di abbigliamento.'
    : 'Italian craftsmanship, experience and excellence in clothing manufacturing.';
?>
<!doctype html>
<html lang="<?= e($lang) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(page_title($pageTitle, $lang, $setting)) ?></title>
  <meta name="description" content="<?= e($description) ?>">
  <link rel="canonical" href="<?= e(($setting['site_url'] ?? '') . $path) ?>">
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <meta property="og:description" content="<?= e($description) ?>">
  <meta property="og:type" content="website">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Inter:wght@400;500;600&family=Italiana&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/site.css">
</head>
<body>
  <header class="nav-shell">
    <a class="brand" href="/<?= e($lang) ?>/">
      <span class="brand-confi">FATIMA</span>
      <span class="brand-service">CONFEZIONI SRLS</span>
    </a>
    <button class="menu-toggle" aria-expanded="false" aria-controls="main-menu" aria-label="Menu"><span></span><span></span></button>
    <nav id="main-menu" class="main-nav" aria-label="Primary">
      <?= nav_link($lang, 'home', $labels[0]) ?>
      <?= nav_link($lang, 'about-us', $labels[1]) ?>
      <?= nav_link($lang, 'services', $labels[2]) ?>
      <?= nav_link($lang, 'products', $labels[3]) ?>
      <?= nav_link($lang, 'sustainability', $labels[4]) ?>
      <?= nav_link($lang, 'magazine', $labels[5]) ?>
      <div class="mobile-menu-actions">
        <div class="mobile-language">
          <a class="<?= $lang === 'en' ? 'active' : '' ?>" href="/en<?= e(str_replace(['/it/','/en/'], '/', $route === '/' ? '/' : $route)) ?>">EN</a>
          <a class="<?= $lang === 'it' ? 'active' : '' ?>" href="/it<?= e(str_replace(['/it/','/en/'], '/', $route === '/' ? '/' : $route)) ?>">IT</a>
        </div>
        <?= nav_link($lang, 'contact', $labels[7]) ?>
      </div>
    </nav>
    <div class="nav-actions">
      <div class="language">
        <a class="<?= $lang === 'en' ? 'active' : '' ?>" href="/en<?= e(str_replace(['/it/','/en/'], '/', $route === '/' ? '/' : $route)) ?>">EN</a>
        <a class="<?= $lang === 'it' ? 'active' : '' ?>" href="/it<?= e(str_replace(['/it/','/en/'], '/', $route === '/' ? '/' : $route)) ?>">IT</a>
      </div>
      <?= nav_link($lang, 'contact', $labels[7]) ?>
    </div>
  </header>
  <div class="menu-backdrop" aria-hidden="true"></div>

  <main>
<?php
$contactHref = '/' . $lang . '/contact';
if ($route === '/' || $route === ''):
?>
    <section class="hero">
      <img src="<?= e(trim((string)($setting['hero_image'] ?? '')) !== '' ? $setting['hero_image'] : '/assets/images/cad.webp') ?>" alt="<?= e($lang === 'it' ? 'Ufficio cartamodelli nel laboratorio italiano' : 'Pattern office in the Italian workshop') ?>">
      <div class="hero-overlay"></div>
      <div class="hero-content">
        <p class="eyebrow"><?= e($lang === 'it' ? 'Dal 1986 · Fiesso d’Artico, Italia' : 'Since 1986 · Fiesso d’Artico, Italy') ?></p>
        <h1><?= e($lang === 'it' ? (trim((string)($setting['hero_heading_it'] ?? '')) !== '' ? $setting['hero_heading_it'] : 'Artigianalità, esperienza ed eccellenza italiana.') : (trim((string)($setting['hero_heading_en'] ?? '')) !== '' ? $setting['hero_heading_en'] : 'Craftsmanship, experience and Italian excellence.')) ?></h1>
        <p><?= e($lang === 'it' ? (trim((string)($setting['hero_description_it'] ?? '')) !== '' ? $setting['hero_description_it'] : 'Diamo forma alle idee con cura, precisione e una visione sartoriale.') : (trim((string)($setting['hero_description_en'] ?? '')) !== '' ? $setting['hero_description_en'] : 'We turn ideas into refined garments through care, precision and sartorial vision.')) ?></p>
        <div class="hero-actions">
          <a class="button button-light" href="/<?= e($lang) ?>/services"><?= e($lang === 'it' ? 'Scopri i servizi' : 'Discover our services') ?></a>
          <a class="button button-outline" href="/<?= e($lang) ?>/products"><?= e($lang === 'it' ? 'Esplora i prodotti' : 'Explore our products') ?></a>
        </div>
      </div>
    </section>

    <section class="intro split-section">
      <div>
        <p class="eyebrow"><?= e($lang === 'it' ? 'Chi siamo' : 'The company') ?></p>
        <h2><?= e($lang === 'it' ? 'Una lunga tradizione di cura, passaggio dopo passaggio.' : 'A heritage of care, from the first sketch to the finished garment.') ?></h2>
      </div>
      <div class="intro-copy">
        <p><?= e($lang === 'it' ? 'FATIMA CONFEZIONI SRLS è una realtà artigiana di famiglia nel cuore del Veneto, dove competenza tecnica e attenzione ai dettagli guidano lo sviluppo e la produzione dell’abbigliamento.' : 'FATIMA CONFEZIONI SRLS is a family-led Italian atelier in Veneto, where technical expertise and meticulous attention to detail guide garment development and production.') ?></p>
        <a class="text-link" href="/<?= e($lang) ?>/about-us"><?= e($lang === 'it' ? 'La nostra storia' : 'Discover our story') ?> <span>→</span></a>
      </div>
    </section>

    <section class="section dark-section">
      <div class="section-heading">
        <p class="eyebrow"><?= e($lang === 'it' ? 'Competenze' : 'Expertise') ?></p>
        <h2><?= e($lang === 'it' ? 'Dal cartamodello al capo finito.' : 'From pattern to finished garment.') ?></h2>
      </div>
      <div class="service-grid">
        <article><span>01</span><h3><?= e($lang === 'it' ? 'Modellistica & CAD' : 'Pattern Making & CAD') ?></h3><p><?= e($lang === 'it' ? 'Sviluppo dal bozzetto, cartamodelli e sviluppo taglie.' : 'Product development from sketches, pattern creation and size grading.') ?></p></article>
        <article><span>02</span><h3><?= e($lang === 'it' ? 'Prototipi & campionatura' : 'Sampling & Prototyping') ?></h3><p><?= e($lang === 'it' ? 'Prototipi, prove di vestibilità e campioni showroom.' : 'Prototypes, fittings and showroom samples.') ?></p></article>
        <article><span>03</span><h3><?= e($lang === 'it' ? 'Prodotto & produzione' : 'Product & Production') ?></h3><p><?= e($lang === 'it' ? 'Ricerca materiali, coordinamento e gestione dell’ordine.' : 'Material sourcing, coordination and order follow-up.') ?></p></article>
        <article><span>04</span><h3><?= e($lang === 'it' ? 'Lavorazioni esterne' : 'Outside Processing') ?></h3><p><?= e($lang === 'it' ? 'Lavanderia, ricami e partner produttivi italiani.' : 'Washing, embroidery and coordination of Italian production partners.') ?></p></article>
      </div>
    </section>

    <section class="section">
      <div class="section-heading inline-heading">
        <div><p class="eyebrow"><?= e($lang === 'it' ? 'Le collezioni' : 'Our collections') ?></p><h2><?= e($lang === 'it' ? 'Collezioni contemporanee.' : 'Contemporary collections.') ?></h2></div>
        <a class="text-link" href="/<?= e($lang) ?>/products"><?= e($lang === 'it' ? 'Vedi tutto' : 'View collection') ?> <span>→</span></a>
      </div>
      <div class="collection-feature">
        <img src="/assets/images/collection.jpg" alt="<?= e($lang === 'it' ? 'Collezione FATIMA' : 'FATIMA collection') ?>">
        <div class="collection-caption"><span>25 / 26</span><h3><?= e($lang === 'it' ? 'La collezione' : 'The collection') ?></h3></div>
      </div>
    </section>

    <section class="editorial-strip">
      <div class="editorial-image"><img src="/assets/images/product-office.webp" alt="<?= e($lang === 'it' ? 'Ufficio prodotto' : 'Product office') ?>"></div>
      <div class="editorial-copy">
        <p class="eyebrow"><?= e($lang === 'it' ? 'Il processo' : 'The process') ?></p>
        <h2><?= e($lang === 'it' ? 'Precisione in ogni fase.' : 'Precision in every step.') ?></h2>
        <p><?= e($lang === 'it' ? 'Ogni capo segue un percorso controllato: sviluppo, campionatura, coordinamento delle lavorazioni, controllo finale e spedizione.' : 'Every garment follows a controlled process: development, sampling, coordination, final inspection and shipping.') ?></p>
        <a class="text-link" href="/<?= e($lang) ?>/services"><?= e($lang === 'it' ? 'Scopri il processo' : 'Explore the process') ?> <span>→</span></a>
      </div>
    </section>

    <section class="cta-section">
      <p class="eyebrow"><?= e($lang === 'it' ? 'Iniziamo' : 'Start a project') ?></p>
      <h2><?= e($lang === 'it' ? 'Hai un’idea da sviluppare?' : 'Have an idea you would like to develop?') ?></h2>
      <a class="button button-dark" href="<?= e($contactHref) ?>"><?= e($labels[7]) ?></a>
    </section>
<?php
elseif ($route === '/about-us'):
?>
    <section class="page-hero"><p class="eyebrow"><?= e($lang === 'it' ? 'La nostra azienda' : 'Our company') ?></p><h1><?= e($lang === 'it' ? 'Una famiglia, una filosofia.' : 'One family, one philosophy.') ?></h1></section>
    <section class="editorial-strip"><div class="editorial-image"><img src="/assets/images/craft.webp" alt="Italian textile craft"></div><div class="editorial-copy"><p class="eyebrow">1986</p><h2><?= e($lang === 'it' ? 'Crescita radicata nell’esperienza.' : 'Growth rooted in experience.') ?></h2><p><?= e($lang === 'it' ? 'Dal 1986 FATIMA CONFEZIONI SRLS affianca i propri clienti dal primo sviluppo fino alla consegna, mantenendo cura artigiana e responsabilità per ogni fase.' : 'Since 1986, FATIMA CONFEZIONI SRLS has supported clients from initial development through delivery, preserving artisanal care and responsibility for every stage.') ?></p></div></section>
<?php
elseif ($route === '/services'):
?>
    <section class="page-hero"><p class="eyebrow"><?= e($lang === 'it' ? 'Le competenze' : 'Our expertise') ?></p><h1><?= e($lang === 'it' ? 'Servizi su misura.' : 'Services tailored to your project.') ?></h1></section>
    <section class="section services-page"><div class="service-image-grid">
      <article><img src="/assets/images/cad.webp" alt="<?= e($lang === 'it' ? 'Reparto cartamodelli CAD' : 'Pattern making and CAD department') ?>"><div><span>01</span><h3><?= e($lang === 'it' ? 'Modelleria & reparto CAD' : 'Pattern Making & CAD') ?></h3><p><?= e($lang === 'it' ? 'Sviluppo prodotto dal bozzetto, cartamodelli e sviluppo taglie.' : 'Product development from sketches, pattern creation and size grading.') ?></p></div></article>
      <article><img src="/assets/images/craft.webp" alt="<?= e($lang === 'it' ? 'Campionatura artigianale' : 'Artisan sampling') ?>"><div><span>02</span><h3><?= e($lang === 'it' ? 'Prototipia & campionatura' : 'Sampling & Prototyping') ?></h3><p><?= e($lang === 'it' ? 'Prototipi, prove di vestibilità e campionari per showroom.' : 'Prototypes, fittings and showroom samples.') ?></p></div></article>
      <article><img src="/assets/images/product-office.webp" alt="<?= e($lang === 'it' ? 'Ufficio prodotto e produzione' : 'Product and production office') ?>"><div><span>03</span><h3><?= e($lang === 'it' ? 'Ufficio prodotto & produzione' : 'Product & Production') ?></h3><p><?= e($lang === 'it' ? 'Ricerca tessuti e materiali, coordinamento e follow-up dell’ordine.' : 'Fabric and material sourcing, product coordination and order follow-up.') ?></p></div></article>
      <article><img src="/assets/images/materials.webp" alt="<?= e($lang === 'it' ? 'Coordinamento delle lavorazioni esterne' : 'Outside processing coordination') ?>"><div><span>04</span><h3><?= e($lang === 'it' ? 'Lavorazioni esterne' : 'Outside Processing') ?></h3><p><?= e($lang === 'it' ? 'Coordinamento di lavanderia, ricami e partner italiani.' : 'Coordination of washing, embroidery and Italian production partners.') ?></p></div></article>
      <article class="wide-service"><img src="/assets/images/editorial.jpg" alt="<?= e($lang === 'it' ? 'Controllo qualità e spedizioni' : 'Quality control and shipping') ?>"><div><span>05</span><h3><?= e($lang === 'it' ? 'Stireria & controllo qualità' : 'Pressing & Quality Control') ?></h3><p><?= e($lang === 'it' ? 'Stiro interno, ispezione capo, imballo e coordinamento spedizioni.' : 'In-house pressing, garment inspection, packaging and shipping coordination.') ?></p></div></article>
    </div></section>
<?php
elseif ($route === '/startups'):
?>
    <section class="page-hero"><p class="eyebrow"><?= e($lang === 'it' ? 'Emerging brands' : 'Emerging brands') ?></p><h1><?= e($lang === 'it' ? 'Dalla visione al primo campionario.' : 'From vision to first collection.') ?></h1></section>
    <section class="editorial-strip"><div class="editorial-image"><img src="/assets/images/product-office.webp" alt="<?= e($lang === 'it' ? 'Coordinamento prodotto' : 'Product coordination') ?>"></div><div class="editorial-copy"><p class="eyebrow"><?= e($lang === 'it' ? 'Supporto sartoriale' : 'Atelier support') ?></p><h2><?= e($lang === 'it' ? 'Sviluppo con metodo.' : 'Development with method.') ?></h2><p><?= e($lang === 'it' ? 'Affianchiamo i brand emergenti nello sviluppo del prodotto, dalla modellistica alla campionatura e al coordinamento delle lavorazioni.' : 'We support emerging fashion brands through product development, pattern making, sampling and production coordination.') ?></p><a class="text-link" href="<?= e($contactHref) ?>"><?= e($labels[7]) ?> <span>→</span></a></div></section>
<?php
elseif ($route === '/products'):
?>
    <section class="page-hero"><p class="eyebrow"><?= e($lang === 'it' ? 'Prodotti e collezioni' : 'Products and collections') ?></p><h1><?= e($lang === 'it' ? 'La collezione.' : 'The collection.') ?></h1></section>
    <section class="product-grid">
      <?php
      $cmsProducts=db_all("SELECT p.*,pt.name,pt.description FROM products p JOIN product_translations pt ON pt.product_id=p.id AND pt.language=? WHERE p.published=1 ORDER BY p.sort_order,p.id",[$lang]);
      if (!$cmsProducts):
        for ($i=1;$i<=8;$i++):
      ?>
        <article><img src="/assets/images/product-<?= str_pad((string)$i,2,'0',STR_PAD_LEFT) ?>.jpg" alt="<?= e($lang === 'it' ? 'Fotografia della collezione FATIMA' : 'FATIMA collection photograph') ?> <?= $i ?>"><div><span>FATIMA</span><h3><?= e($lang === 'it' ? 'Collezione' : 'Collection') ?> <?= str_pad((string)$i,2,'0',STR_PAD_LEFT) ?></h3></div></article>
      <?php
        endfor;
      else:
        foreach($cmsProducts as $product):
      ?>
        <article><img src="<?= e($product['image'] ?: '/assets/images/product-01.jpg') ?>" alt="<?= e($product['name']) ?>"><div><span>FATIMA</span><h3><?= e($product['name']) ?></h3><?php if($product['description']): ?><p><?= e($product['description']) ?></p><?php endif; ?></div></article>
      <?php endforeach; endif; ?>
    </section>
<?php
elseif ($route === '/sustainability'):
?>
    <section class="page-hero"><p class="eyebrow"><?= e($lang === 'it' ? 'Responsabilità' : 'Responsibility') ?></p><h1><?= e($lang === 'it' ? 'Cura responsabile.' : 'Responsible care.') ?></h1></section>
    <section class="editorial-strip"><div class="editorial-image"><img src="/assets/images/product-office.webp" alt="Italian workshop"></div><div class="editorial-copy"><h2><?= e($lang === 'it' ? 'Responsabilità nel processo.' : 'Responsibility throughout the process.') ?></h2><p><?= e($lang === 'it' ? 'La sostenibilità nasce da processi attenti: organizzazione dell’ordine, controllo dei materiali, selezione dei partner e cura dei dettagli di produzione.' : 'Responsible production begins with careful organization: order management, material control, partner coordination and attention to production details.') ?></p></div></section>
<?php
elseif ($route === '/magazine'):
?>
    <section class="page-hero"><p class="eyebrow"><?= e($lang === 'it' ? 'Storie & prospettive' : 'Stories & Perspectives') ?></p><h1>Magazine</h1></section>
    <section class="magazine-grid">
      <?php foreach ([['cad.webp','Le fasi dello sviluppo'],['product-office.webp','Il coordinamento del prodotto'],['editorial.jpg','Tradizione e contemporaneità']] as $article): ?>
      <article><img src="/assets/images/<?= e($article[0]) ?>" alt=""><div><span>Journal</span><h3><?= e($lang === 'it' ? $article[1] : str_replace(['Le fasi dello sviluppo','Il coordinamento del prodotto','Tradizione e contemporaneità'],['The development process','Product coordination','Tradition and modernity'],$article[1])) ?></h3></div></article>
      <?php endforeach; ?>
    </section>
<?php
elseif ($route === '/privacy'):
?>
    <section class="page-hero"><p class="eyebrow"><?= e($lang === 'it' ? 'Informazioni legali' : 'Legal information') ?></p><h1><?= e($lang === 'it' ? 'Privacy policy.' : 'Privacy Policy.') ?></h1></section>
    <section class="section"><div class="legal-copy"><p><?= e($lang === 'it' ? 'FATIMA CONFEZIONI SRLS tratta i dati inviati tramite il modulo contatti esclusivamente per rispondere alle richieste ricevute e gestire i rapporti commerciali.' : 'FATIMA CONFEZIONI SRLS processes information submitted through the contact form solely to respond to enquiries and manage business relationships.') ?></p><p><?= e($lang === 'it' ? 'I dati non vengono venduti o utilizzati per finalità non dichiarate. I diritti relativi alla tutela dei dati possono essere richiesti contattando l’azienda.' : 'Personal data is not sold or used for undisclosed purposes. Data protection requests may be submitted by contacting the company.') ?></p><p><strong><?= e($lang === 'it' ? 'Contatti' : 'Contact') ?>:</strong> <a href="mailto:<?= e($setting['email']) ?>"><?= e($setting['email']) ?></a></p></div></section>
<?php
elseif ($route === '/cookie-policy'):
?>
    <section class="page-hero"><p class="eyebrow"><?= e($lang === 'it' ? 'Informazioni legali' : 'Legal information') ?></p><h1><?= e($lang === 'it' ? 'Cookie policy.' : 'Cookie Policy.') ?></h1></section>
    <section class="section"><div class="legal-copy"><p><?= e($lang === 'it' ? 'Questo sito utilizza cookie tecnici necessari per garantire il funzionamento delle sessioni e delle preferenze di lingua.' : 'This website uses essential technical cookies required for sessions and language preferences.') ?></p><p><?= e($lang === 'it' ? 'Eventuali strumenti analitici o marketing devono essere aggiunti e dichiarati prima dell’attivazione.' : 'Any analytics or marketing tools must be disclosed and enabled only after appropriate consent controls are implemented.') ?></p></div></section>
<?php
elseif ($route === '/contact'):
?>
    <section class="contact-page">
      <div><p class="eyebrow"><?= e($lang === 'it' ? 'Contatti' : 'Contact') ?></p><h1><?= e($lang === 'it' ? 'Parliamone.' : 'Let’s talk.') ?></h1></div>
      <div class="contact-layout">
        <form class="contact-form" method="post" action="/enquire">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <label><?= e($lang === 'it' ? 'Nome' : 'Name') ?><input name="name" required></label>
          <label><?= e($lang === 'it' ? 'Azienda' : 'Company') ?><input name="company"></label>
          <label>Email<input type="email" name="email" required></label>
          <label><?= e($lang === 'it' ? 'Telefono' : 'Phone') ?><input name="phone"></label>
          <label><?= e($lang === 'it' ? 'Oggetto' : 'Subject') ?><input name="subject" required></label>
          <label>Message<textarea name="message" rows="5" required></textarea></label>
          <label class="consent"><input type="checkbox" name="privacy" value="1" required> <?= e($lang === 'it' ? 'Acconsento al trattamento dei dati per rispondere alla mia richiesta.' : 'I consent to the processing of my data to respond to this enquiry.') ?></label>
          <button class="button button-dark" type="submit"><?= e($lang === 'it' ? 'Invia richiesta' : 'Send enquiry') ?></button>
        </form>
        <aside class="contact-details">
          <p><span><?= e($lang === 'it' ? 'Email' : 'Email') ?></span><a href="mailto:<?= e($setting['email']) ?>"><?= e($setting['email']) ?></a></p>
          <p><span><?= e($lang === 'it' ? 'Commerciale' : 'Commercial') ?></span><a href="tel:<?= e(str_replace(' ','',$setting['commercial_phone'])) ?>"><?= e($setting['commercial_phone']) ?></a></p>
          <p><span><?= e($lang === 'it' ? 'Spedizioni' : 'Shipping') ?></span><a href="tel:<?= e(str_replace(' ','',$setting['shipping_phone'])) ?>"><?= e($setting['shipping_phone']) ?></a></p>
          <p><span><?= e($lang === 'it' ? 'Indirizzo' : 'Address') ?></span><?= e($setting['address']) ?></p>
        </aside>
      </div>
    </section>
<?php elseif ($route === '/enquire'): ?>
<?php
else:
?>
<?php http_response_code(404); ?>
    <section class="page-hero"><p class="eyebrow">404</p><h1><?= e($lang === 'it' ? 'Pagina non trovata.' : 'Page not found.') ?></h1><a class="text-link" href="/<?= e($lang) ?>/">← <?= e($lang === 'it' ? 'Torna alla home' : 'Back to home') ?></a></section>
<?php endif; ?>
  </main>
  <footer>
    <div class="footer-brand"><span>FATIMA</span><p>CONFEZIONI SRLS</p></div>
    <div class="footer-contact"><p><?= e($setting['address']) ?></p><a href="mailto:<?= e($setting['email']) ?>"><?= e($setting['email']) ?></a><a href="tel:+393520628677">Commerciale: +39 352 0628677</a><a href="tel:+390499801868">Spedizioni: +39 049 9801868</a></div>
    <div><p><?= e($setting['registered_name']) ?></p><p>© <?= date('Y') ?> <?= e($setting['public_brand']) ?></p><div class="footer-links"><a href="/<?= e($lang) ?>/privacy"><?= e($lang === 'it' ? 'Privacy policy' : 'Privacy Policy') ?></a><a href="/<?= e($lang) ?>/cookie-policy"><?= e($lang === 'it' ? 'Cookie policy' : 'Cookie Policy') ?></a><a href="<?= e($contactHref) ?>"><?= e($labels[6]) ?></a></div></div>
  </footer>
  <script src="/assets/js/site.js"></script>
</body>
</html>
