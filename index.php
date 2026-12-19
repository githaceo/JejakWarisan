
<?php
require __DIR__.'/config.php';

$db_error=null;
try {
    setup_database();
} catch(Throwable $ex) {
    $db_error=$ex->getMessage();
}

if(empty($_SESSION['csrf'])) {
    $_SESSION['csrf']=bin2hex(random_bytes(32));
}

$categories=[
    'cerita_rakyat'=>'Cerita Rakyat',
    'tradisi'=>'Tradisi & Upacara',
    'permainan'=>'Permainan Tradisional',
    'kesenian'=>'Kesenian',
    'kuliner'=>'Kuliner',
    'kerajinan'=>'Kerajinan',
    'pengetahuan_lokal'=>'Pengetahuan Lokal'
];

$districts=[
    'Gerokgak','Seririt','Busungbiu','Banjar',
    'Sukasada','Buleleng','Sawan',
    'Kubutambahan','Tejakula'
];

$page=$_GET['page']??'home';

if(!$db_error) {
    verify_csrf();

    if($_SERVER['REQUEST_METHOD']==='POST') {
        try {
            $action=$_POST['action']??'';

            if($action==='login') {
                $q=db()->prepare(
                    "SELECT * FROM pengguna
                     WHERE username=? AND peran='admin'
                     LIMIT 1"
                );

                $q->execute([trim($_POST['username']??'')]);
                $u=$q->fetch();

                if(
                    !$u ||
                    !password_matches_legacy(
                        $_POST['password']??'',
                        $u['password']
                    )
                ) {
                    throw new RuntimeException(
                        'Username atau password admin salah.'
                    );
                }

                if(!password_verify($_POST['password'],$u['password'])) {
                    $up=db()->prepare(
                        'UPDATE pengguna SET password=? WHERE id=?'
                    );

                    $up->execute([
                        make_password($_POST['password']),
                        $u['id']
                    ]);
                }

                session_regenerate_id(true);

                $_SESSION['user']=[
                    'id'=>$u['id'],
                    'nama'=>$u['nama'],
                    'username'=>$u['username'],
                    'peran'=>'admin'
                ];

                flash('success','Selamat datang, '.$u['nama'].'!');
                redirect('?page=manage');
            }

            if($action==='logout') {
                $_SESSION=[];
                session_destroy();
                session_start();

                flash('success','Kamu telah keluar.');
                redirect('?page=home');
            }

            if(in_array($action,['save_story','delete_story'],true)) {
                require_admin();

                if($action==='delete_story') {
                    story_repository()->delete((int)$_POST['id']);
                    flash('success','Cerita berhasil dihapus.');
                } else {
                    $d=[];

                    foreach([
                        'judul','isi','kategori','daerah',
                        'alamat','foto','sumber'
                    ] as $k) {
                        $d[$k]=trim($_POST[$k]??'');
                    }

                    $d['latitude']=($_POST['latitude']??'')!==''
                        ?(float)$_POST['latitude']:null;

                    $d['longitude']=($_POST['longitude']??'')!==''
                        ?(float)$_POST['longitude']:null;

                    if(
                        strlen($d['judul'])<3 ||
                        $d['isi']==='' ||
                        !isset($categories[$d['kategori']]) ||
                        !in_array($d['daerah'],$districts,true)
                    ) {
                        throw new RuntimeException(
                            'Lengkapi judul, isi, kategori, dan kecamatan.'
                        );
                    }

                    story_repository()->save(
                        $d,
                        !empty($_POST['id'])
                            ?(int)$_POST['id']:null
                    );

                    flash('success','Cerita berhasil disimpan.');
                }

                redirect('?page=manage');
            }

        } catch(Throwable $ex) {
            flash('error',$ex->getMessage());
            redirect($_SERVER['HTTP_REFERER']??'?page=home');
        }
    }
}

$flash=$_SESSION['flash']??null;
unset($_SESSION['flash']);

$stories=[];

if(!$db_error) {
    $stories=story_repository()->allApproved();
}

$activeCat=$_GET['kategori']??'';
if(!isset($categories[$activeCat])) $activeCat='';
$homeStories=$activeCat===''
    ? $stories
    : array_values(array_filter($stories,fn($x)=>$x['kategori']===$activeCat));

$selected=null;

if(!$db_error && $page==='detail') {
    $selected=story_repository()->findApproved(
        (int)($_GET['id']??0)
    );
}

$mapStories=array_values(array_filter(
    $stories,
    fn($s)=>$s['latitude']!==null &&
            $s['longitude']!==null
));
?>

<!doctype html>
<html lang="id">

<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#102c25">

<title>JejakWarisan — Temukan Buleleng</title>

<link rel="preconnect" href="https://fonts.googleapis.com">

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Cormorant+Garamond:wght@500;600;700&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<link rel="stylesheet" href="assets/style.css">
<style>
.category-card.is-active{outline:3px solid #b08a3e;outline-offset:3px}
.filter-bar{display:flex;align-items:center;flex-wrap:wrap;gap:10px;margin:0 0 24px}
.filter-label{font-size:.9rem;color:#6b5d4a}
.filter-chip{background:#b08a3e;color:#fff;padding:7px 16px;border-radius:999px;font-weight:600;font-size:.9rem}
.filter-reset{padding:7px 16px;border-radius:999px;border:1px solid #b08a3e;color:#8a6a26;font-size:.9rem;text-decoration:none;transition:.2s}
.filter-reset:hover{background:#b08a3e;color:#fff}
</style>
</head>

<body>

<header class="topbar">

<a class="brand" href="?page=home">
    <img class="brand-symbol"
         src="assets/images/Balinese%20Temple%20Gateway%20Emblem.png"
         alt="JejakWarisan Balinese Heriatge">

    <span>
        Jejak<span class="gold">Warisan</span>
        <small>EXPLORE BULELENG</small>
    </span>
</a>

<button class="nav-toggle" id="navToggle" aria-label="Buka menu">
    ☰
</button>

<nav id="mainNav">

    <a href="?page=home#jelajah">Jelajahi</a>
    <a href="?page=map">Living Map</a>
    <a href="#ai-recommend" class="nav-cta" data-open-ai>
        ✦ Rekomendasi AI
    </a>

    <?php if(is_admin()): ?>

        <a href="?page=manage">Kelola Arsip</a>

        <form method="post" class="inline">
            <?=csrf_field()?>
            <input type="hidden" name="action" value="logout">
            <button class="nav-text">Keluar</button>
        </form>

<?php endif; ?>

</nav>
</header>

<main>

<?php if($db_error): ?>
<div class="notice">
    Database belum dapat diakses:
    <?=e($db_error)?>.
    Periksa konfigurasi Laragon dan database
    `jejak_warisan_php`.
</div>
<?php endif; ?>

<?php if($flash): ?>
<div class="flash <?=e($flash['type'])?>">
    <?=e($flash['message'])?>
</div>
<?php endif; ?>


<?php if($page==='login'): ?>

<section class="auth-shell">
<div class="auth-card">

    <p class="eyebrow">AREA TERBATAS</p>
    <h1>Login <em>Admin.</em></h1>
    <p>Masuk untuk mengelola arsip budaya JejakWarisan.</p>

    <form method="post" class="editor">
        <?=csrf_field()?>
        <input type="hidden" name="action" value="login">

        <label>
            Username
            <input name="username" required autocomplete="username">
        </label>

        <label>
            Password
            <input type="password" name="password"
                   required autocomplete="current-password">
        </label>

        <button class="btn btn-gold">
            Masuk ke dashboard →
        </button>
    </form>

    <a class="back-home" href="?page=home">
        ← Kembali ke website
    </a>

</div>
</section>


<?php elseif($page==='map'): ?>

<section class="page-head">
    <p class="eyebrow">JELAJAHI SECARA VISUAL</p>
    <h1>Living Map <em>Buleleng.</em></h1>
    <p>Pilih penanda untuk langsung melihat cerita, lokasi, dan informasi budaya.</p>
</section>

<section class="map-layout wrap">

    <div id="map" aria-label="Peta interaktif Buleleng"></div>

    <aside class="map-aside">
        <span class="eyebrow">ARSIP TERPETAKAN</span>
        <strong><?=count($mapStories)?></strong>
        <p>cerita memiliki titik koordinat</p>

        <div class="map-help">
            Klik pin pada peta untuk membuka ringkasan.
            Cerita tanpa koordinat tetap dapat dibaca melalui Jelajahi.
        </div>

        <a class="btn btn-outline" href="?page=home#jelajah">
            Lihat semua cerita
        </a>
    </aside>

</section>


<?php elseif($page==='detail'): ?>

<section class="wrap detail-wrap">

<?php if(!$selected): ?>

    <div class="empty">
        <h2>Cerita tidak ditemukan</h2>
        <a href="?page=home">Kembali ke beranda</a>
    </div>

<?php else: ?>

    <a class="back-home" href="?page=home#jelajah">
        ← Kembali menjelajah
    </a>

    <article class="detail-card">

        <?php if($selected['foto']): ?>
            <img class="detail-image"
                 src="<?=e($selected['foto'])?>"
                 alt="<?=e($selected['judul'])?>">
        <?php endif; ?>

        <div class="detail-content">

            <p class="eyebrow">
                <?=e($categories[$selected['kategori']]??'Budaya')?>
                · <?=e($selected['daerah']??'Buleleng')?>
            </p>

            <h1><?=e($selected['judul'])?></h1>

            <p class="location-line">
                ⌖ <?=e($selected['alamat']?:$selected['daerah'])?>
            </p>

            <div class="story-text">
                <?=nl2br(e($selected['isi']))?>
            </div>

            <?php if($selected['sumber']): ?>
                <p class="source-line">
                    Sumber: <?=e($selected['sumber'])?>
                </p>
            <?php endif; ?>

            <?php if($selected['latitude']&&$selected['longitude']): ?>
                <a class="btn btn-outline"
                   target="_blank"
                   rel="noopener"
                   href="https://www.google.com/maps?q=<?=e((string)$selected['latitude'])?>,<?=e((string)$selected['longitude'])?>">
                    Buka petunjuk lokasi ↗
                </a>
            <?php endif; ?>

        </div>
    </article>

<?php endif; ?>

</section>


<?php elseif($page==='manage'): ?>

<?php require_admin(); ?>

<section class="page-head admin-head">
    <p class="eyebrow">DASHBOARD ADMIN</p>
    <h1>Kelola <em>Arsip Budaya.</em></h1>
    <p>Tambah, perbarui, dan kelola informasi destinasi serta cerita Buleleng.</p>
</section>

<section class="wrap admin-wrap">

<details class="editor-card" open>

    <summary>＋ Tambah cerita baru</summary>

    <form method="post" class="editor">

        <?=csrf_field()?>
        <input type="hidden" name="action" value="save_story">

        <!-- 1. JUDUL -->

        <label>
            Judul cerita
            <input name="judul" required>
        </label>


        <!-- 2. KECAMATAN: TEPAT DI BAWAH JUDUL -->

        <label>
            Kecamatan

            <select name="daerah" required>
                <option value="">Pilih kecamatan</option>

                <?php foreach($districts as $district): ?>
                    <option value="<?=e($district)?>">
                        <?=e($district)?>
                    </option>
                <?php endforeach; ?>

            </select>
        </label>


        <!-- 3. ALAMAT -->

        <label>
            Alamat lengkap
            <input name="alamat">
        </label>


        <!-- 4. FOTO DAN SUMBER -->

        <label>
            URL foto (opsional)
            <input name="foto">
        </label>

        <label>
            Sumber informasi
            <input name="sumber">
        </label>


        <!-- 5. KATEGORI -->

        <label>
            Kategori

            <select name="kategori" required>
                <?php foreach($categories as $k=>$v): ?>
                    <option value="<?=e($k)?>">
                        <?=e($v)?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>


        <!-- 6. KOORDINAT -->

        <div class="two">

            <label>
                Latitude
                <input name="latitude"
                       type="number"
                       step="any"
                       placeholder="-8.xxxxxx">
            </label>

            <label>
                Longitude
                <input name="longitude"
                       type="number"
                       step="any"
                       placeholder="114.xxxxxx">
            </label>

        </div>


        <!-- 7. ISI CERITA -->

        <label>
            Isi cerita
            <textarea name="isi" required></textarea>
        </label>

        <button class="btn btn-gold">
            Simpan cerita →
        </button>

    </form>

</details>


<h2>
    Arsip yang sudah diterbitkan
    <span class="count-pill"><?=count($stories)?></span>
</h2>


<?php foreach($stories as $s): ?>

<article class="manage-card">

    <div>
        <p class="eyebrow">
            <?=e($categories[$s['kategori']]??$s['kategori'])?>
            · <?=e($s['daerah']??'Buleleng')?>
        </p>

        <h3><?=e($s['judul'])?></h3>

        <p>
            <?=e($s['alamat']??'Lokasi belum dilengkapi')?>
        </p>
    </div>


    <!-- FORM EDIT -->

    <details>

        <summary>Edit</summary>

        <form method="post" class="editor">

            <?=csrf_field()?>

            <input type="hidden" name="action" value="save_story">
            <input type="hidden" name="id" value="<?=$s['id']?>">


            <!-- 1. JUDUL -->

            <label>
                Judul
                <input name="judul"
                       value="<?=e($s['judul'])?>"
                       required>
            </label>


            <!-- 2. KECAMATAN: TEPAT DI BAWAH JUDUL -->

            <label>
                Kecamatan

                <select name="daerah" required>

                    <?php foreach($districts as $district): ?>

                        <option
                            value="<?=e($district)?>"
                            <?=$s['daerah']===$district?'selected':''?>
                        >
                            <?=e($district)?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </label>


            <!-- 3. ALAMAT -->

            <label>
                Alamat
                <input name="alamat"
                       value="<?=e($s['alamat']??'')?>">
            </label>


            <!-- 4. FOTO DAN SUMBER -->

            <label>
                URL foto
                <input name="foto"
                       value="<?=e($s['foto']??'')?>">
            </label>

            <label>
                Sumber
                <input name="sumber"
                       value="<?=e($s['sumber']??'')?>">
            </label>


            <!-- 5. KATEGORI -->

            <label>
                Kategori

                <select name="kategori">

                    <?php foreach($categories as $k=>$v): ?>

                        <option
                            value="<?=e($k)?>"
                            <?=$s['kategori']===$k?'selected':''?>
                        >
                            <?=e($v)?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </label>


            <!-- 6. KOORDINAT -->

            <div class="two">

                <label>
                    Latitude
                    <input name="latitude"
                           value="<?=e((string)$s['latitude'])?>"
                           type="number"
                           step="any">
                </label>

                <label>
                    Longitude
                    <input name="longitude"
                           value="<?=e((string)$s['longitude'])?>"
                           type="number"
                           step="any">
                </label>

            </div>


            <!-- 7. ISI CERITA -->

            <label>
                Isi cerita
                <textarea name="isi"><?=e($s['isi'])?></textarea>
            </label>

            <button class="btn btn-gold">
                Simpan perubahan
            </button>

        </form>

    </details>


    <!-- HAPUS CERITA -->

    <form method="post"
          onsubmit="return confirm('Yakin ingin menghapus cerita ini?')">

        <?=csrf_field()?>

        <input type="hidden" name="action" value="delete_story">
        <input type="hidden" name="id" value="<?=$s['id']?>">

        <button class="btn btn-danger">
            Hapus
        </button>

    </form>

</article>

<?php endforeach; ?>

</section>


<?php else: ?>

<section class="hero" style="--hero-image: url('https://commons.wikimedia.org/wiki/Special:FilePath/Ulun_Danu_Bratan_Bali.jpg?width=2000')">

    <div class="hero-overlay"></div>

    <div class="hero-content">

        <p class="eyebrow hero-kicker">
            WARISAN HIDUP · BALI UTARA
        </p>

        <h1>
            Menelusuri<br>
            jejak budaya <em>Buleleng.</em>
        </h1>

        <p class="hero-description">
            Temukan cerita, tradisi, dan kekayaan budaya
            yang hidup di tanah Bali Utara.
        </p>

        <div class="hero-actions">

            <a class="btn btn-gold" href="#kategori">
                Jelajahi sekarang <span aria-hidden="true">↗</span>
            </a>

            <a class="btn btn-glass" href="?page=map">
                Lihat Living Map
            </a>

        </div>

        <div class="hero-caption">
            BALI UTARA · INDONESIA
        </div>

    </div>

</section>


<section class="quick-actions wrap">

    <button class="quick-card" data-open-ai>
        <span class="quick-icon">✦</span>
        <span>
            <b>One Click Recommendation</b>
            <small>Biarkan AI menemukan pengalaman yang cocok.</small>
        </span>
        <i>↗</i>
    </button>

    <a class="quick-card" href="?page=map">
        <span class="quick-icon">⌖</span>
        <span>
            <b>One Click Map</b>
            <small>Lihat cerita dan lokasi budaya dalam satu peta.</small>
        </span>
        <i>↗</i>
    </a>

</section>


<section class="category-section" id="kategori">
    <div class="wrap">
        <div class="category-heading">
            <div>
                <p class="eyebrow">JELAJAHI KATEGORI</p>
                <h2>Kenali lebih dekat<br><em>kekayaan budaya Buleleng.</em></h2>
            </div>
            <p class="category-intro">Setiap tradisi menyimpan cerita. Pilih jejak yang ingin kamu kenali lebih jauh.</p>
        </div>

        <div class="category-grid">
            <a class="category-card<?=$activeCat==='cerita_rakyat'?' is-active':''?>" href="?page=home&kategori=cerita_rakyat#jelajah">
                <img loading="lazy" src="https://commons.wikimedia.org/wiki/Special:FilePath/Balinese_Barong_Dance.jpg?width=900" alt="Pertunjukan Barong Bali" referrerpolicy="no-referrer">
                <span class="category-icon">✺</span><span class="category-name">Cerita Rakyat</span>
            </a>
            <a class="category-card<?=$activeCat==='tradisi'?' is-active':''?>" href="?page=home&kategori=tradisi#jelajah">
                <img loading="lazy" src="https://commons.wikimedia.org/wiki/Special:FilePath/Upacara_Melasti_Masyarakat_Hindu_Bali.jpg?width=900" alt="Upacara Melasti di Bali" referrerpolicy="no-referrer">
                <span class="category-icon">❋</span><span class="category-name">Tradisi &amp; Upacara</span>
            </a>
            <a class="category-card<?=$activeCat==='permainan'?' is-active':''?>" href="?page=home&kategori=permainan#jelajah">
                <img loading="lazy" src="https://commons.wikimedia.org/wiki/Special:FilePath/Melestarikan_Permainan_Tradisional.jpg?width=900" alt="Anak-anak memainkan permainan tradisional" referrerpolicy="no-referrer">
                <span class="category-icon">◇</span><span class="category-name">Permainan Tradisional</span>
            </a>
            <a class="category-card<?=$activeCat==='kesenian'?' is-active':''?>" href="?page=home&kategori=kesenian#jelajah">
                <img loading="lazy" src="https://commons.wikimedia.org/wiki/Special:FilePath/Pertunjukan_Tari_Tradisional_di_Bali.jpg?width=900" alt="Pertunjukan tari tradisional Bali" referrerpolicy="no-referrer">
                <span class="category-icon">✧</span><span class="category-name">Kesenian</span>
            </a>
            <a class="category-card<?=$activeCat==='kuliner'?' is-active':''?>" href="?page=home&kategori=kuliner#jelajah">
                <img loading="lazy" src="https://commons.wikimedia.org/wiki/Special:FilePath/Balinese_Cuisine.jpg?width=900" alt="Hidangan kuliner khas Bali" referrerpolicy="no-referrer">
                <span class="category-icon">❖</span><span class="category-name">Kuliner</span>
            </a>
            <a class="category-card<?=$activeCat==='kerajinan'?' is-active':''?>" href="?page=home&kategori=kerajinan#jelajah">
                <img loading="lazy" src="https://commons.wikimedia.org/wiki/Special:FilePath/Weaving_in_Bali.jpg?width=900" alt="Perajin sedang menenun kain di Bali" referrerpolicy="no-referrer">
                <span class="category-icon">⌘</span><span class="category-name">Kerajinan</span>
            </a>
            <a class="category-card<?=$activeCat==='pengetahuan_lokal'?' is-active':''?>" href="?page=home&kategori=pengetahuan_lokal#jelajah">
                <img loading="lazy" src="https://commons.wikimedia.org/wiki/Special:FilePath/Rice_Terrace_in_Bali_-_Subak_01.jpg?width=900" alt="Lanskap sawah dengan sistem Subak di Bali" referrerpolicy="no-referrer">
                <span class="category-icon">❧</span><span class="category-name">Pengetahuan Lokal</span>
            </a>
        </div>
    </div>
</section>


<section class="wrap explore-section" id="jelajah">

    <div class="section-title">

        <div>
            <p class="eyebrow">DISCOVER NORTH BALI</p>
            <h2>Temukan sisi lain <em>Buleleng.</em></h2>
        </div>

        <a href="?page=map">Jelajahi peta →</a>

    </div>


    <?php if($activeCat!==''): ?>
    <div class="filter-bar">
        <span class="filter-label">Kategori:</span>
        <span class="filter-chip"><?=e($categories[$activeCat])?></span>
        <a class="filter-reset" href="?page=home#jelajah">✕ Tampilkan semua</a>
    </div>
    <?php endif; ?>

    <div class="story-grid">

        <?php foreach($homeStories as $s): ?>

            <article class="story-card">

                <?php if($s['foto']): ?>

                    <img src="<?=e($s['foto'])?>"
                         alt="<?=e($s['judul'])?>">

                <?php else: ?>

                    <div class="story-placeholder">
                        <span>JEJAKWARISAN</span>
                    </div>

                <?php endif; ?>


                <div class="story-info">

                    <p class="eyebrow">
                        <?=e($categories[$s['kategori']]??$s['kategori'])?>
                        · <?=e($s['daerah']??'Buleleng')?>
                    </p>

                    <h3><?=e($s['judul'])?></h3>

                    <p>
                        <?=e(mb_strimwidth(
                            strip_tags($s['isi']),
                            0,
                            130,
                            '…'
                        ))?>
                    </p>

                    <a href="?page=detail&id=<?=$s['id']?>">
                        Jelajahi cerita <span>↗</span>
                    </a>

                </div>

            </article>

        <?php endforeach; ?>


        <?php if(!$homeStories): ?>

            <div class="empty">
                <?=$activeCat!==''
                    ? 'Belum ada cerita untuk kategori '.e($categories[$activeCat]).'.'
                    : 'Belum ada cerita yang diterbitkan. Silakan kembali lagi nanti.'?>
            </div>

        <?php endif; ?>

    </div>

</section>

<?php endif; ?>

</main>


<footer>

    <div class="footer-brand">
        Jejak<span>Warisan</span>
    </div>

    <p>
        Merawat cerita. Menjaga identitas budaya Buleleng.
    </p>

    <small>
        © <?=date('Y')?> JEJAKWARISAN · MERAWAT CERITA, MENJAGA WARISAN
    </small>
</footer>


<!-- POPUP REKOMENDASI AI -->

<div class="modal-backdrop"
     id="aiModal"
     aria-hidden="true">

    <section class="ai-modal"
             role="dialog"
             aria-modal="true"
             aria-labelledby="aiTitle">

        <button class="modal-close"
                id="closeAi"
                aria-label="Tutup">
            ×
        </button>

        <p class="eyebrow">
            ✦ YOUR PERSONAL BULELENG GUIDE
        </p>

        <h2 id="aiTitle">
            Temukan perjalanan <em>versimu.</em>
        </h2>

        <p>
            Ceritakan pengalaman yang kamu cari.
            AI akan mencocokkannya dengan arsip JejakWarisan.
        </p>

        <label class="ai-label" for="aiPrompt">
            Apa yang ingin kamu jelajahi?
        </label>

        <textarea id="aiPrompt"
                  placeholder="Contoh: Saya suka alam, budaya lokal, dan kuliner tradisional..."></textarea>

        <button class="btn btn-gold" id="getRecommendation">
            Buat rekomendasi →
        </button>

        <div id="aiResult"
             class="ai-result"
             aria-live="polite">
        </div>

    </section>

</div>


<script>
window.JW_STORIES=<?=json_encode(
    array_map(
        fn($s)=>[
            'id'=>(int)$s['id'],
            'title'=>$s['judul'],
            'lat'=>$s['latitude'],
            'lng'=>$s['longitude'],
            'area'=>$s['daerah'],
            'category'=>$categories[$s['kategori']]??$s['kategori'],
            'address'=>$s['alamat'],
            'photo'=>$s['foto'],
            'excerpt'=>mb_strimwidth(
                strip_tags($s['isi']),
                0,
                180,
                '…'
            )
        ],
        $stories
    ),
    JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT
)?>;

window.JW_CSRF=<?=json_encode($_SESSION['csrf']??'')?>;
</script>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="assets/app.js"></script>

</body>
</html>
