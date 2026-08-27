<?php
declare(strict_types=1);
session_set_cookie_params([
    'httponly' => true,
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
session_start();

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$adminUser = getenv('PLANNING_ADMIN_USER');
$adminPass = getenv('PLANNING_ADMIN_PASS');

if ($adminUser === false || $adminUser === '') {
    $adminUser = 'admin';
}
if ($adminPass === false || $adminPass === '') {
    // Compatibilité locale avec l'ancienne version.
    // En production, définir PLANNING_ADMIN_PASS.
    $adminPass = 'MDSAdmin2026!';
}

$error = $_SESSION['error'] ?? '';
unset($_SESSION['error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login'])) {
    $user = (string)($_POST['admin_user'] ?? '');
    $pass = (string)($_POST['admin_pass'] ?? '');
    $csrf = (string)($_POST['csrf_token'] ?? '');

    $valid = hash_equals((string)$_SESSION['csrf_token'], $csrf)
        && hash_equals((string)$adminUser, $user)
        && hash_equals((string)$adminPass, $pass);

    if ($valid) {
        session_regenerate_id(true);
        $_SESSION['is_admin'] = true;
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } else {
        $_SESSION['error'] = 'Identifiants administrateur incorrects.';
    }

    header('Location: ' . ($_SERVER['PHP_SELF'] ?? 'index.php'));
    exit;
}

if (isset($_GET['admin_logout'])) {
    $csrf = (string)($_GET['csrf'] ?? '');
    if (hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
        unset($_SESSION['is_admin']);
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    header('Location: ' . ($_SERVER['PHP_SELF'] ?? 'index.php'));
    exit;
}

$isAdmin = !empty($_SESSION['is_admin']);
$logoutUrl = '?admin_logout=1&csrf=' . rawurlencode((string)$_SESSION['csrf_token']);
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="light">
<title>PlannASS — Planning intelligent</title>
<script src="https://cdn.jsdelivr.net/npm/exceljs@4.4.0/dist/exceljs.min.js"></script>
<style>

/* =========================================================
   VARIABLES
   ========================================================= */

:root{
  --navy:#18394D;
  --navy-2:#244B61;
  --blue:#2785AD;
  --blue-light:#E8F2F6;

  --text:#263B47;
  --muted:#71828C;

  --line:#D9E2E7;
  --line-dark:#C4D1D8;

  --white:#FFFFFF;
  --bg:#F3F6F7;
  --bg-soft:#F7F9FA;

  --success:#21845C;
  --warning:#C78A25;
  --danger:#C84B55;
  --purple:#7656A8;

  --radius:8px;
  --shadow:0 5px 18px rgba(24,57,77,.07);
}


/* =========================================================
   BASE
   ========================================================= */

*{
  box-sizing:border-box;
}

html{
  scroll-behavior:smooth;
}

body{
  margin:0;
  min-height:100vh;

  color:var(--text);
  background:var(--bg);

  font-family:
    Inter,
    ui-sans-serif,
    system-ui,
    -apple-system,
    BlinkMacSystemFont,
    "Segoe UI",
    sans-serif;

  font-size:14px;
}

button,
input,
select{
  font:inherit;
}

button{
  cursor:pointer;
}

button:disabled{
  opacity:.5;
  cursor:not-allowed;
}

::selection{
  background:#D7EAF2;
}


/* =========================================================
   CONTENEUR
   ========================================================= */

.shell{
  width:min(1840px,calc(100% - 52px));
  margin:0 auto;
}


/* =========================================================
   NAVBAR
   ========================================================= */

header{
  position:sticky;
  top:0;
  z-index:100;

  height:64px;

  background:#fff;
  border-bottom:1px solid var(--line);

  box-shadow:
    0 2px 8px rgba(24,57,77,.05);
}

.nav{
  height:64px;

  display:flex;
  align-items:center;
  gap:12px;
}

.nav > div:first-child{
  display:flex;
  align-items:center;
  gap:9px;

  color:var(--navy);

  font-size:19px;
  font-weight:800;
  letter-spacing:-.025em;
}

.nav > div:first-child::before{
  content:"P";

  width:28px;
  height:28px;

  display:grid;
  place-items:center;

  border-radius:6px;

  color:#fff;
  background:var(--blue);

  font-size:12px;
  font-weight:800;
}

.status{
  margin-left:auto;

  padding:6px 10px;

  border:1px solid #CFE0E7;
  border-radius:6px;

  background:#F5FAFC;

  color:#28627D;

  font-size:10px;
  font-weight:700;
}


/* =========================================================
   BOUTONS
   ========================================================= */

.primary,
.ghost,
.admin-form button,
.admin-link{

  min-height:38px;

  display:inline-flex;
  align-items:center;
  justify-content:center;

  gap:7px;

  padding:0 14px;

  border-radius:7px;

  font-size:12px;
  font-weight:700;

  transition:
    background .15s ease,
    border-color .15s ease,
    color .15s ease;
}

.primary{
  color:#fff;

  background:var(--blue);

  border:1px solid var(--blue);

  box-shadow:
    0 2px 5px rgba(39,133,173,.14);
}

.primary:hover{
  background:#216F92;
  border-color:#216F92;
}

.ghost{
  color:#35586A;

  background:#fff;

  border:1px solid #CBD9E0;
}

.ghost:hover{
  color:#1D698C;
  background:#F5FAFC;
  border-color:#9EBCCA;
}

.admin-form{
  display:flex;
  align-items:center;
  gap:6px;
}

.admin-form input{
  width:128px;
  height:38px;

  padding:0 10px;

  border:1px solid #CBD9E0;
  border-radius:7px;

  background:#fff;

  outline:none;
}

.admin-form input:focus{
  border-color:var(--blue);

  box-shadow:
    0 0 0 3px rgba(39,133,173,.10);
}

.admin-form button,
.admin-link{
  color:#fff;

  background:var(--navy-2);

  border:1px solid var(--navy-2);
}

.admin-form button:hover,
.admin-link:hover{
  background:var(--navy);
}


/* =========================================================
   SIDEBAR
   ========================================================= */

.sidebar{

  position:fixed;

  left:14px;
  top:14px;

  z-index:200;

  width:224px;
  height:calc(100vh - 28px);

  padding:12px;

  display:flex;
  flex-direction:column;

  background:var(--navy);

  border:1px solid var(--navy-2);
  border-radius:12px;

  box-shadow:
    0 12px 30px rgba(24,57,77,.15);

  transition:
    width .2s ease,
    padding .2s ease;
}

.sidebar.compact{
  width:68px;
  padding:10px 7px;
}

.sidebar-logo{

  display:flex;
  align-items:center;

  gap:9px;

  min-height:46px;

  padding:7px 8px 17px;

  color:#fff;

  font-size:17px;
  font-weight:800;
}

.sidebar-logo::before{

  content:"P";

  width:30px;
  height:30px;

  flex:0 0 30px;

  display:grid;
  place-items:center;

  border-radius:7px;

  color:#fff;

  background:var(--blue);

  font-size:13px;
  font-weight:800;
}

.sidebar.compact .sidebar-logo span{
  opacity:0;
  width:0;
  pointer-events:none;
}

.sidebar-title{

  padding:9px 9px 6px;

  color:#8DA7B5;

  font-size:9px;
  font-weight:700;

  letter-spacing:.12em;

  text-transform:uppercase;
}

.sidebar.compact .sidebar-title{
  opacity:0;
  height:0;
  padding:0;
}

.sidebar-menu{

  display:flex;
  flex-direction:column;

  gap:2px;
}

.sidebar button{

  width:100%;
  min-height:40px;

  display:flex;
  align-items:center;

  gap:10px;

  padding:8px 10px;

  border:1px solid transparent;
  border-radius:7px;

  background:transparent;

  color:#B9CBD5;

  font-size:12px;
  font-weight:650;

  text-align:left;
}

.sidebar button:hover{
  color:#fff;
  background:#244B61;
}

.sidebar button.active{
  color:#fff;

  background:#28617C;

  border-color:#377997;

  box-shadow:
    inset 3px 0 #65B9D8;
}

.sidebar-icon{
  width:21px;
  min-width:21px;

  text-align:center;

  font-size:14px;
}

.sidebar-bottom{

  margin-top:auto;

  padding-top:11px;

  border-top:1px solid rgba(255,255,255,.10);
}

.sidebar .new-file{

  justify-content:center;

  color:#fff;

  background:var(--blue);

  border-color:var(--blue);
}

.sidebar .new-file:hover{
  background:#216F92;
}

.sidebar-toggle{

  position:absolute;

  right:-12px;
  top:12px;

  width:27px;
  height:27px;

  display:flex;
  align-items:center;
  justify-content:center;

  border-radius:7px;

  background:#fff;

  border:1px solid #CBD9E0;

  color:#31596D;

  box-shadow:
    0 3px 10px rgba(24,57,77,.12);

  font-size:11px;
  font-weight:800;
}


/* =========================================================
   LAYOUT AVEC SIDEBAR
   ========================================================= */

@media(min-width:701px){

  body.has-sidebar .shell{

    width:min(
      1840px,
      calc(100% - 52px)
    );

    margin-left:258px;
    margin-right:26px;
  }

  body.has-sidebar header .shell{
    margin-left:258px;
  }
}


/* =========================================================
   PAGE IMPORT
   ========================================================= */

.hero{

  min-height:calc(100vh - 64px);

  display:grid;

  grid-template-columns:
    minmax(0,1.1fr)
    minmax(380px,.9fr);

  gap:50px;

  align-items:center;

  padding:60px 0 70px;
}

.import-wrapper{
  display:contents;
}

.import-card{

  position:relative;

  width:100%;
  max-width:720px;

  margin:0 auto;

  padding:30px;

  background:#fff;

  border:1px solid #D7E1E6;

  border-radius:12px;

  box-shadow:
    0 10px 30px rgba(24,57,77,.07);
}

.import-card h1{

  margin:0 0 24px;

  color:var(--navy);

  font-size:clamp(34px,4vw,56px);

  line-height:1.04;

  letter-spacing:-.045em;

  font-weight:800;
}

.import-card h1 em{

  color:var(--blue);

  font-style:normal;
}

.drop{

  min-height:230px;

  display:grid;
  place-items:center;

  padding:28px;

  text-align:center;

  background:#F7FAFB;

  border:1px dashed #AFC5CF;

  border-radius:9px;

  transition:
    background .15s ease,
    border-color .15s ease;
}

.drop:hover,
.drop.dragover{

  border-color:#5A9BB8;

  background:#F0F7FA;
}

.drop strong{

  display:block;

  color:#244B61;

  font-size:20px;

  font-weight:750;
}

.drop span{

  display:block;

  margin-top:8px;

  color:#738691;

  font-size:12px;
}

.drop::before{

  content:"↑";

  display:grid;
  place-items:center;

  width:48px;
  height:48px;

  margin:0 auto 12px;

  border-radius:8px;

  color:var(--blue);

  background:#E4F1F6;

  font-size:23px;
  font-weight:700;
}

.drop input{
  display:none;
}

.file-name{

  margin:11px 2px;

  padding:9px 11px;

  color:#28627D;

  background:#F4F8FA;

  border:1px solid #D8E4E9;

  border-radius:7px;

  font-size:11px;
  font-weight:650;

  overflow:hidden;

  text-overflow:ellipsis;

  white-space:nowrap;
}

.import-card > .primary{
  width:100%;
  min-height:44px;
  font-size:13px;
}


/* =========================================================
   APPLICATION
   ========================================================= */

.app{

  display:none;

  padding:25px 0 60px;
}

.app-head{

  display:flex;

  align-items:flex-end;

  justify-content:space-between;

  gap:20px;

  margin-bottom:15px;
}

.app-head h2{

  margin:0 0 4px;

  color:var(--navy);

  font-size:32px;

  font-weight:800;

  letter-spacing:-.035em;
}

.app-head p{

  margin:0;

  color:var(--muted);

  font-size:12px;
}

.eyebrow{

  margin:0 0 7px;

  color:var(--blue);

  font-size:9px;

  font-weight:800;

  letter-spacing:.12em;

  text-transform:uppercase;
}

.actions{

  display:flex;

  flex-wrap:wrap;

  justify-content:flex-end;

  gap:6px;
}


/* =========================================================
   NOTIFICATIONS
   ========================================================= */

.notice{

  margin-bottom:11px;

  padding:11px 13px;

  background:#fff;

  border:1px solid var(--line);

  border-left:3px solid #4A93B1;

  border-radius:7px;

  color:#536A76;

  font-size:12px;
}

.notice.success{

  background:#F1FAF6;

  border-color:#CBE6D8;

  border-left-color:var(--success);

  color:#246345;
}

.notice.error{

  background:#FFF3F4;

  border-color:#EBCACD;

  border-left-color:var(--danger);

  color:#883C43;
}


/* =========================================================
   BARRE DE PLANNING
   ========================================================= */

.planning-toolbar{

  display:flex;

  justify-content:space-between;

  align-items:center;

  gap:10px;

  flex-wrap:wrap;

  margin:13px 0;

  padding:10px;

  background:#fff;

  border:1px solid var(--line);

  border-radius:8px;
}

.date-nav,
.planning-actions{

  display:flex;

  align-items:center;

  gap:6px;

  flex-wrap:wrap;
}

.date-nav select{

  min-width:220px;

  padding:9px 11px;

  border:1px solid #CBD9E0;

  border-radius:7px;

  background:#fff;

  color:#31586B;

  font-weight:650;

  outline:none;
}

.date-nav select:focus{

  border-color:#5A9BB8;

  box-shadow:
    0 0 0 3px rgba(39,133,173,.08);
}

#dateNavLabel{

  font-size:11px;

  color:var(--muted);

  font-weight:650;
}


/* =========================================================
   STATISTIQUES
   ========================================================= */

.stats-grid{

  display:grid;

  grid-template-columns:
    repeat(8,minmax(110px,1fr));

  gap:7px;

  margin:10px 0;
}

.stat-card{

  min-height:78px;

  padding:11px 12px;

  background:#fff;

  border:1px solid var(--line);

  border-radius:8px;
}

.stat-card strong{

  display:block;

  color:#244B61;

  font-size:21px;

  font-weight:800;

  letter-spacing:-.035em;
}

.stat-card span{

  display:block;

  margin-top:3px;

  color:#748690;

  font-size:10px;

  font-weight:650;

  line-height:1.25;
}

#effectifBox.ok{

  border-color:#AED9C2;

  background:#F3FAF6;
}

#effectifBox.bad{

  border-color:#E4B7BB;

  background:#FFF5F5;
}


/* =========================================================
   ONGLETS
   ========================================================= */

.tabs{

  display:flex;

  gap:3px;

  overflow-x:auto;

  padding:2px 2px 0;
}

.tab{

  padding:10px 15px;

  background:#E8EEF1;

  border:1px solid #D4E0E5;

  border-bottom:0;

  border-radius:7px 7px 0 0;

  color:#637B87;

  font-size:12px;

  font-weight:700;

  white-space:nowrap;
}

.tab:hover{

  background:#F5F8F9;

  color:#28627D;
}

.tab.active{

  background:#fff;

  color:#244B61;

  box-shadow:
    inset 0 2px var(--blue);
}


/* =========================================================
   FEUILLE
   ========================================================= */

.sheet{

  overflow:hidden;

  background:#fff;

  border:1px solid var(--line);

  border-radius:0 9px 9px 9px;

  box-shadow:
    0 8px 24px rgba(24,57,77,.06);
}


/* =========================================================
   FORMULAIRE
   ========================================================= */

.formula-bar{

  display:none;

  align-items:center;

  gap:6px;

  padding:7px;

  background:#EDF3F6;

  border:1px solid var(--line);

  border-bottom:0;

  border-radius:8px 8px 0 0;
}

.excel-mode .formula-bar{
  display:flex;
}

.formula-address{

  min-width:62px;

  padding:7px 8px;

  background:#fff;

  border:1px solid #D3DFE5;

  border-radius:6px;

  color:#28627D;

  font-size:11px;

  font-weight:800;

  text-align:center;
}

.formula-input{

  flex:1;

  min-width:0;

  padding:7px 9px;

  background:#fff;

  border:1px solid #D3DFE5;

  border-radius:6px;

  color:var(--text);

  font:12px Consolas,Monaco,monospace;

  outline:none;
}


/* =========================================================
   TABLEAU
   ========================================================= */

.table-wrap{

  /*
   * IMPORTANT :
   * Le conteneur est le scroll.
   * On ne met PAS position:fixed ici.
   */

  position:relative;

  width:100%;

  max-height:calc(100vh - 180px);

  min-height:280px;

  overflow:auto;

  background:#fff;

  scrollbar-width:thin;

  scrollbar-color:
    #AEBBC4
    #F1F3F5;
}

.table-wrap::-webkit-scrollbar{

  width:10px;
  height:10px;
}

.table-wrap::-webkit-scrollbar-track{

  background:#F1F3F5;
}

.table-wrap::-webkit-scrollbar-thumb{

  background:#AEBBC4;

  border-radius:4px;

  border:2px solid #F1F3F5;
}

.table-wrap::-webkit-scrollbar-thumb:hover{

  background:#8798A3;
}


/* =========================================================
   TABLE
   ========================================================= */

#planningTable{

  width:max-content;

  min-width:100%;

  border-collapse:separate;

  border-spacing:0;

  font-size:12px;
}

#planningTable th,
#planningTable td{

  min-width:82px;

  height:40px;

  padding:7px 10px;

  vertical-align:middle;

  border-right:1px solid #DFE6EA;

  border-bottom:1px solid #DFE6EA;

  white-space:pre-wrap;
}

#planningTable td{

  background:#fff;

  color:#304651;
}

#planningTable tbody tr:nth-child(even) td{

  background:#FAFBFC;
}

#planningTable tbody tr:hover td{

  background:#F3F7F9;
}


/* =========================================================
   ⭐⭐ EN-TÊTE DU TABLEAU FIXE ⭐⭐
   
   TOUT LE THEAD RESTE FIXE.
   
   Donc :
   ASSISTANTES SOCIALES
   L M M J V
   5 6 7 8 9
   etc.
   
   restent ensemble en haut.
   ========================================================= */

#planningTable thead{

  position:sticky;

  top:0;

  z-index:40;
}


/*
 * IMPORTANT :
 * Chaque cellule du THEAD est également sticky.
 * Cela permet aux différentes lignes de rester empilées.
 */

#planningTable thead tr:nth-child(1) th{

  position:sticky;

  top:0;

  z-index:45;

  background:#244B61;

  color:#fff;
}

#planningTable thead tr:nth-child(2) th{

  position:sticky;

  top:40px;

  z-index:44;

  background:#E8F0F4;

  color:#36576A;
}

#planningTable thead tr:nth-child(3) th{

  position:sticky;

  top:80px;

  z-index:43;

  background:#F2F5F7;

  color:#536C7B;
}

#planningTable thead tr:nth-child(4) th{

  position:sticky;

  top:120px;

  z-index:42;

  background:#F7F9FA;

  color:#536C7B;
}

#planningTable thead tr:nth-child(5) th{

  position:sticky;

  top:160px;

  z-index:41;

  background:#F7F3E9;

  color:#756544;
}


/* =========================================================
   ⭐ COIN SUPÉRIEUR GAUCHE
   ASSISTANTES SOCIALES
   ========================================================= */

#planningTable thead th:first-child{

  position:sticky;

  left:0;

  z-index:60;

  min-width:250px;

  max-width:320px;

  background:#18394D;

  color:#fff;

  border-right:2px solid #AABCC7;
}


/* =========================================================
   ⭐ PREMIÈRE COLONNE DU PLANNING
   ========================================================= */

#planningTable tbody td:first-child{

  position:sticky;

  left:0;

  z-index:30;

  min-width:250px;

  max-width:320px;

  text-align:left;

  background:#F1F5F7;

  color:#18394D;

  font-weight:700;

  box-shadow:
    4px 0 8px rgba(24,57,77,.06);
}

#planningTable tbody td:first-child::before{

  content:"";

  display:inline-block;

  width:5px;

  height:5px;

  margin:0 7px 2px 0;

  border-radius:50%;

  background:var(--blue);
}


/* =========================================================
   FEUILLE 2
   ========================================================= */

body.sheet-two #planningTable{

  font-size:12px;
}

body.sheet-two #planningTable td:not(:first-child),
body.sheet-two #planningTable th:not(:first-child){

  text-align:center;
}

body.sheet-two #planningTable th[colspan],
body.sheet-two #planningTable td[colspan]{

  text-align:center!important;

  vertical-align:middle!important;

  white-space:normal!important;

  overflow:hidden;

  font-weight:700;
}


/* Première ligne */
body.sheet-two #planningTable thead tr:first-child th[colspan]{

  background:#244B61;

  color:#fff;

  font-size:11px;
}


/* Deuxième ligne */
body.sheet-two #planningTable thead tr:nth-child(2) th{

  background:#E8F0F4;

  color:#36576A;
}


/* Troisième ligne */
body.sheet-two #planningTable thead tr:nth-child(3) th{

  background:#F2F5F7;

  color:#536C7B;
}


/* Quatrième ligne */
body.sheet-two #planningTable thead tr:nth-child(4) th{

  background:#F7F9FA;

  color:#536C7B;

  font-size:10px;
}


/* Cinquième ligne */
body.sheet-two #planningTable thead tr:nth-child(5) th{

  background:#F7F3E9;

  color:#756544;

  font-size:10px;
}


/* =========================================================
   CELLULES AUTOMATIQUES
   ========================================================= */

#planningTable td.automated{

  background:#F1EBFF!important;

  color:#6337A6;

  box-shadow:
    inset 3px 0 #8662C7;
}

#planningTable td.empty{

  color:#AEBBC3;
}

#planningTable td.excel-selected,
#planningTable th.excel-selected{

  outline:2px solid var(--blue);

  outline-offset:-2px;

  position:relative;

  z-index:70;

  box-shadow:
    inset 0 0 0 1px rgba(39,133,173,.12);
}

body.sheet-two #planningTable td.excel-selected{

  background:#E8F4F8!important;

  outline-color:var(--blue);
}

#planningTable td.excel-editing{

  background:#fff!important;

  outline:2px solid #D18A28;

  outline-offset:-2px;

  box-shadow:
    0 0 0 3px rgba(209,138,40,.10);
}

#planningTable td.activity-absence{

  background:#FFF2B8;

  color:#5B4B00;

  font-weight:700;
}

#planningTable td.activity-formation{

  background:#FFE0A8;

  color:#704100;

  font-weight:700;
}

#planningTable td.automated-cell{

  background:#DFD0FA!important;

  color:#4C1D95!important;

  font-weight:700;

  box-shadow:
    inset 0 0 0 1px #B99BE8;
}

#planningTable .split-cell-part.automated-part{

  background:#DFD0FA;

  color:#4C1D95;

  font-weight:700;
}

#planningTable td.reference-date-hidden{

  font-size:0!important;

  color:transparent!important;

  background:transparent!important;

  border-color:transparent!important;
}


/* =========================================================
   ALERTES
   ========================================================= */

.planning-alerts{

  min-height:0;

  margin:7px 0;
}

.alert{

  padding:9px 12px;

  border-radius:7px;

  font-size:12px;

  font-weight:700;
}

.alert.success{

  background:#EFF9F4;

  border:1px solid #B9DCC8;

  color:#24643F;
}

.alert.danger{

  background:#FFF1F2;

  border:1px solid #E5B8BD;

  color:#88373E;
}


/* =========================================================
   LÉGENDE
   ========================================================= */

.legend{

  display:flex;

  flex-wrap:wrap;

  gap:6px;

  margin-top:11px;

  color:var(--muted);

  font-size:10px;
}

.legend span{

  display:inline-flex;

  align-items:center;

  gap:6px;

  padding:6px 9px;

  background:#fff;

  border:1px solid var(--line);

  border-radius:6px;
}

.legend span::before{

  content:"";

  width:7px;

  height:7px;

  border-radius:50%;

  background:var(--blue);
}

.legend .legend-absence::before{

  background:#E2B72D;
}

.legend .legend-formation::before{

  background:#D99032;
}

.legend .legend-warning::before{

  background:#C84B55;
}


/* =========================================================
   MODALE
   ========================================================= */

.modal-backdrop{

  position:fixed;

  inset:0;

  z-index:1000;

  display:none;

  place-items:center;

  padding:20px;

  background:rgba(24,57,77,.48);

  backdrop-filter:blur(3px);
}

.modal{

  width:min(540px,100%);

  padding:25px;

  background:#fff;

  border:1px solid var(--line);

  border-radius:11px;

  box-shadow:
    0 18px 50px rgba(24,57,77,.20);
}

.modal h3{

  margin:0 0 7px;

  color:var(--navy);

  font-size:25px;

  font-weight:800;

  letter-spacing:-.025em;
}

.modal p{

  margin:0;

  color:var(--muted);

  font-size:13px;

  line-height:1.6;
}

.modal-actions{

  display:flex;

  justify-content:flex-end;

  gap:7px;

  margin-top:20px;
}


/* =========================================================
   RESPONSIVE
   ========================================================= */

@media(max-width:1200px){

  .hero{

    grid-template-columns:1fr;

    min-height:auto;

    padding:50px 0 60px;
  }

  .stats-grid{

    grid-template-columns:
      repeat(4,minmax(120px,1fr));
  }
}


@media(max-width:1000px){

  .app-head{

    align-items:flex-start;

    flex-direction:column;
  }

  .actions{

    justify-content:flex-start;
  }
}


@media(max-width:700px){

  .shell{

    width:calc(100% - 20px);
  }

  header,
  .nav{

    min-height:60px;
    height:60px;
  }

  .nav > div:first-child{

    font-size:17px;
  }

  .admin-form input{

    width:92px;
  }

  .hero{

    padding:32px 0 45px;
  }

  .import-card{

    padding:20px;

    border-radius:10px;
  }

  .import-card h1{

    font-size:38px;
  }

  .drop{

    min-height:205px;
  }

  .stats-grid{

    grid-template-columns:1fr 1fr;
  }

  .planning-toolbar{

    align-items:stretch;
  }

  .date-nav{

    width:100%;
  }

  .date-nav select{

    min-width:0;

    flex:1;
  }

  .table-wrap{

    max-height:calc(100vh - 130px);
  }

  #planningTable th:first-child,
  #planningTable td:first-child{

    min-width:175px;
  }

  .sidebar{

    left:8px;
    top:8px;

    width:62px;

    height:calc(100vh - 16px);

    padding:9px 6px;

    border-radius:10px;
  }

  .sidebar-logo span,
  .sidebar-title,
  .sidebar button span:not(.sidebar-icon){

    display:none;
  }

  .sidebar-logo{

    justify-content:center;

    padding:5px 0 16px;
  }

  .sidebar button{

    justify-content:center;

    padding:8px 4px;
  }

  .sidebar-icon{

    width:auto;
  }

  body.has-sidebar .shell{

    width:calc(100% - 82px);

    margin-left:74px;

    margin-right:8px;
  }

  body.has-sidebar header .shell{

    margin-left:74px;
  }
}


@media(max-width:480px){

  .import-card h1{

    font-size:33px;
  }

  .actions{

    width:100%;
  }

  .actions button{

    flex:1;
  }

  .stats-grid{

    grid-template-columns:1fr 1fr;
  }

  .admin-form input{

    width:78px;
  }
}



/* =========================================================
   MODIFICATION DEMANDEE — EN-TETE ASSISTANTES SOCIALES
   Même style que :
   background-color: rgb(255,255,0);
   color: rgb(255,0,0);
   font-weight: 700;
   font-size: 12px;
   font-family: "Arial Narrow";
   text-align: center;
   vertical-align: middle;
   transform: none;
   transform-origin: initial;

   Seul le fond jaune est remplacé par du blanc.
   ========================================================= */

#planningTable thead th {
  background-color: #FFFFFF !important;
  color: rgb(255, 0, 0) !important;
  font-weight: 700 !important;
  font-size: 12px !important;
  font-family: "Arial Narrow", Arial, sans-serif !important;
  text-align: center !important;
  vertical-align: middle !important;
  transform: none !important;
  transform-origin: initial !important;
}

#planningTable thead th:first-child {
  background-color: #FFFFFF !important;
  color: rgb(255, 0, 0) !important;
  font-weight: 700 !important;
  font-size: 12px !important;
  font-family: "Arial Narrow", Arial, sans-serif !important;
  text-align: center !important;
  vertical-align: middle !important;
  transform: none !important;
  transform-origin: initial !important;
}

#planningTable thead th[colspan] {
  background-color: #FFFFFF !important;
  color: rgb(255, 0, 0) !important;
  font-weight: 700 !important;
  font-size: 12px !important;
  font-family: "Arial Narrow", Arial, sans-serif !important;
  text-align: center !important;
  vertical-align: middle !important;
  transform: none !important;
  transform-origin: initial !important;
}

</style>

</head>
<body class="has-sidebar">

<aside class="sidebar" id="sidebar" aria-label="Barre latérale des outils">
  <div class="sidebar-logo">
    <div class="sidebar-toggle" onclick="toggleSidebar()">✖</div>

    <span>PlannASS</span>
  </div>
  <div class="sidebar-title">Outils</div>
  <nav class="sidebar-menu">

  <button type="button" class="active" onclick="sidebarAction('excel')">
    <span class="sidebar-icon">🔣</span><span>Mode Excel</span>
  </button>

  <button type="button" onclick="sidebarAction('formulas')">
    <span class="sidebar-icon">ƒx</span><span>Afficher les formules</span>
  </button>

    <button type="button" onclick="sidebarAction('localSave')">
        <span class="sidebar-icon">💾</span><span>Sauvegarder localement</span>
    </button>

    <button type="button" <?= $isAdmin ? '' : 'style="display:none"' ?> onclick="sidebarAction('renameFile')">
        <span class="sidebar-icon">📝</span><span>Renommer le fichier</span>
    </button>

  <!-- ADMIN : Automatiser -->
  <button type="button" <?= $isAdmin ? '' : 'style="display:none"' ?> onclick="sidebarAction('automate')">
    <span class="sidebar-icon">🛜</span><span>Automatiser</span>
  </button>

  <!-- ADMIN : Ajouter une feuille -->
  <button type="button" <?= $isAdmin ? '' : 'style="display:none"' ?> onclick="sidebarAction('add')">
    <span class="sidebar-icon">➕</span><span>Ajouter une feuille</span>
  </button>

  <!-- ADMIN : Dupliquer une feuille -->
  <button type="button" <?= $isAdmin ? '' : 'style="display:none"' ?> onclick="sidebarAction('duplicate')">
    <span class="sidebar-icon">📋</span><span>Dupliquer une feuille</span>
  </button>

  <!-- ADMIN : Renommer la feuille active -->
  <button type="button" <?= $isAdmin ? '' : 'style="display:none"' ?> onclick="sidebarAction('renameSheet')">
    <span class="sidebar-icon">✏️</span><span>Renommer la feuille</span>
  </button>

  <!-- ADMIN : Importer -->
  <button type="button" <?= $isAdmin ? '' : 'style="display:none"' ?> onclick="sidebarAction('import')">
    <span class="sidebar-icon">📩</span><span>Importer une feuille</span>
  </button>

  <!-- ADMIN : Verrouiller -->
  <button type="button" <?= $isAdmin ? '' : 'style="display:none"' ?> onclick="sidebarAction('lock')">
    <span class="sidebar-icon">🔒</span><span>Verrouiller</span>
  </button>

  <!-- ADMIN : Ajouter une personne -->
  <button type="button" <?= $isAdmin ? '' : 'style="display:none"' ?> onclick="sidebarAction('addPerson')">
    <span class="sidebar-icon">➕</span><span>Ajouter une personne</span>
  </button>

  <!-- ADMIN : Neutraliser une personne -->
  <button type="button" <?= $isAdmin ? '' : 'style="display:none"' ?> onclick="sidebarAction('neutralize')">
    <span class="sidebar-icon">✖️</span><span>Neutraliser une personne</span>
  </button>

  <button type="button" <?= $isAdmin ? '' : 'style="display:none"' ?> onclick="sidebarAction('deletePerson')">
    <span class="sidebar-icon">🗑️</span><span>Supprimer une personne</span>
  </button>

  <button type="button" <?= $isAdmin ? '' : 'style="display:none"' ?> onclick="sidebarAction('reactivate')">
    <span class="sidebar-icon">↩️</span><span>Réactiver une personne</span>
  </button>

<div class="sidebar-bottom">
  <button type="button" class="new-file" onclick="sidebarAction('new')">
    <span class="sidebar-icon">➕</span><span>Nouveau fichier</span>
  </button>
</div>
</nav>
</aside>

<header>
  <div class="shell nav">
    <div>PlannASS</div>
    <?php if ($isAdmin): ?>
      <a class="admin-link" href="<?=e($logoutUrl)?>">Déconnexion admin</a>
    <?php else: ?>
      <form class="admin-form" method="post" autocomplete="on">
        <input type="hidden" name="csrf_token" value="<?=e((string)$_SESSION['csrf_token'])?>">
        <input name="admin_user" placeholder="Identifiant" autocomplete="username" required>
        <input name="admin_pass" type="password" placeholder="Mot de passe" autocomplete="current-password" required>
        <button name="admin_login" value="1" type="submit">Admin</button>
      </form>
    <?php endif; ?>
  </div>
</header>

<main class="shell">
  <?php if ($error): ?><div class="notice error" role="alert"><?=e((string)$error)?></div><?php endif; ?>

  <section class="hero" id="home">
    <div class="import-wrapper">

    <div class="import-card">
      <h1><em>Votre planning Excel.<br>Plus simple. Plus intelligent.</em></h1>
    
      <label class="drop" id="dropZone" for="file">
        <div>
          <strong>Déposer votre fichier ici</strong>
          <span>.xlsx ou .xlsm · traitement local dans votre navigateur</span>
        </div>
        <input id="file" type="file" accept=".xlsx,.xlsm">
      </label>
      <div class="file-name" id="fileName">Aucun fichier sélectionné</div>
      <button class="primary" id="open" disabled type="button">Ouvrir le planning</button>
    </div>
        </div>
  </section>

  <section class="app" id="app">
    <div class="app-head">
      <div>
        <p class="eyebrow">Espace de travail</p>
        <h2 id="title">Planning</h2>
        <p id="meta"></p>
      </div>
    </div>

        <div class="planning-toolbar">
            <div class="date-nav" aria-label="Navigation des dates">
                <button type="button" class="ghost" id="prevDay" aria-label="Jour précédent">&lt;</button>
                <select id="dateSelect" aria-label="Sélectionner une date"></select>
                <button type="button" class="ghost" id="nextDay" aria-label="Jour suivant">&gt;</button>
                <span id="dateNavLabel">Aucune date</span>
            </div>
            <span id="lockState" class="status">Planning déverrouillé</span>
        </div>

    <div class="notice" id="notice"><?= $isAdmin ? 'Compte administrateur actif : outils avancés disponibles.' : 'Mode consultation : connectez-vous comme administrateur pour modifier le planning.' ?></div>

    <div class="formula-bar" id="formulaBar">
      <span class="formula-address" id="formulaAddress">A1</span>
      <input class="formula-input" id="formulaInput" type="text" spellcheck="false" placeholder="Sélectionnez une cellule">
    </div>

    

        <div class="planning-alerts" id="alerts" aria-live="polite"></div>

    <div class="tabs" id="tabs"></div>
    <div class="sheet">
      <div class="table-wrap" id="tableWrap">
        <table id="planningTable"><thead></thead><tbody></tbody></table>
      </div>
    </div>
  </section>
</main>

<div class="modal-backdrop" id="modal">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="choiceTitle">
    <h3 id="choiceTitle">Choisir l’activité</h3>
    <p id="cellNotice">Choisissez une activité pour le matin et/ou l’après-midi.</p>
    <div id="choices" style="margin-top:16px"></div>
    <label style="display:block;margin-top:12px;font-size:12px;font-weight:800;color:#526979">
      Valeur personnalisée
      <input id="customCellValue" type="text" placeholder="Autre..." style="display:block;width:100%;margin-top:6px;padding:10px;border:1px solid #D6E2EA;border-radius:8px">
    </label>
    <div class="modal-actions">
      <button type="button" class="ghost" onclick="document.getElementById('modal').style.display='none'">Annuler</button>
    </div>
  </div>
</div>

<script>
'use strict';


window.addEventListener('load', () => {
    if (!window.ExcelJS) {
        const message = 'ExcelJS n’a pas pu être chargé. Vérifie la connexion Internet ou l’accès aux CDN.';
        const noticeEl = document.getElementById('notice');
        if (noticeEl) {
            noticeEl.textContent = message;
            noticeEl.className = 'notice error';
        }
        const openBtn = document.getElementById('open');
        if (openBtn) openBtn.disabled = true;
    }
});

/* ============================================================
   PlannASS — moteur Excel amélioré
   ============================================================ */

const state = {
    exportFileName: '',
    workbook: null,
    worksheet: null,
    file: null,

    added: 0,
    excelMode: false,
    showFormulas: false,
    selected: null,
    locked: false,

    isAdmin: <?= $isAdmin ? 'true' : 'false' ?>,
    dirty: false
};

const $ = id => document.getElementById(id);

const clean = value =>
    String(value ?? '')
        .replace(/\s+/g, ' ')
        .trim();

/* ============================================================
   UTILITAIRES
   ============================================================ */

function notice(message, type = '') {
    const el = $('notice');
    if (!el) return;

    el.textContent = message;
    el.className = 'notice' + (type ? ` ${type}` : '');
}

function requireAdmin() {
    if (!state.isAdmin) {
        notice(
            'Accès réservé au compte administrateur. Connectez-vous avec le compte Admin.',
            'error'
        );
        return false;
    }

    return true;
}

function colName(number) {
    let label = '';

    while (number > 0) {
        label =
            String.fromCharCode(65 + ((number - 1) % 26)) +
            label;

        number = Math.floor((number - 1) / 26);
    }

    return label || 'A';
}

function toggleSidebar() {
    document.getElementById('sidebar')?.classList.toggle('compact');
}

function colNum(label) {
    let number = 0;

    for (const char of String(label).toUpperCase()) {
        number =
            number * 26 +
            char.charCodeAt(0) -
            64;
    }

    return number;
}


function address(row, col) {
    return `${colName(col)}${row}`;
}

/* ============================================================
   CELLULES EXCEL
   ============================================================ */

function cellText(cell) {
    if (!cell) return '';

    const value = cell.value;

    if (value === null || value === undefined) {
        return '';
    }

    if (value instanceof Date) {
        return value.toLocaleDateString('fr-FR');
    }

    if (typeof value === 'object') {

        if (value.formula !== undefined) {
            if (value.result !== undefined && value.result !== null) {
                return String(value.result);
            }

            return `=${value.formula}`;
        }

        if (Array.isArray(value.richText)) {
            return value.richText
                .map(item => item.text || '')
                .join('');
        }

        if (value.text !== undefined) {
            return String(value.text);
        }

        if (value.result !== undefined) {
            return String(value.result);
        }

        if (value.error !== undefined) {
            return String(value.error);
        }

        return '';
    }

    return String(value);
}

function formulaOf(cell) {
    if (!cell) return '';

    const value = cell.value;

    if (
        value &&
        typeof value === 'object' &&
        value.formula !== undefined
    ) {
        return '=' + value.formula;
    }

    return '';
}

function normalizeFormula(value) {
    return String(value ?? '')
        .trim()
        .replace(/^=/, '');
}
function updateExcelMiniBar(td){
    const name = document.getElementById('excelMiniName');
    const value = document.getElementById('excelMiniValue');
    if(!name || !value) return;

    if(!td){
        name.textContent = 'A1';
        value.textContent = '';
        return;
    }

    const row = Number(td.dataset.excelRow || 1);
    let columnNumber = Number(td.dataset.excelCol || 1);
    let column = '';

    while(columnNumber > 0){
        const remainder = (columnNumber - 1) % 26;
        column = String.fromCharCode(65 + remainder) + column;
        columnNumber = Math.floor((columnNumber - 1) / 26);
    }

    name.textContent = column + row;
    value.textContent = td.dataset.formula || cleanText(td.textContent || '');
}

window.IS_ADMIN =
    <?= $isAdmin ? 'true' : 'false' ?>;

const DEMI_EFFECTIF = 6;

const activities = [

    ['', ''],

    ['Absence / Congé', 'absence'],

    ['Formation', 'formation'],

    ['Perm suivi', 'suivi'],

    ['Télétravail', 'teletravail'],

    ['Groupe Analyse Pratique', 'gap'],

    ['TP', 'tp'],

    ['atelier', 'atelier'],

    ['TLT', 'tlt'],

    ['RTT', 'rtt'],

    ['AP matin', 'ap'],

    ['AP après-midi', 'ap2'], // interdit le mardi après-midi

    ['Urg.', 'urg'],

    ['Renf.', 'renf'],

    ['Autre', 'autre'],

    ['Pas dispo', 'pasdispo']

];

let locked = false;

let excelMode = false;

let neutralized = new Set();

let workbook = null;

let activeWorksheet = null;

let dates = [];

let currentDay = 0;

let selectedCell = null;

let selectedExcelCell = null;

let mergeStartCell = null;

let mergeEndCell = null;
let automationMode = false;
const automatedCells = new Set();
let fillSourceCell = null;
let fillTargetCell = null;
let fillingCells = false;



function cleanText(v){
    return String(v ?? '')
        .replace(/[\u200B-\u200D\u2060\uFEFF]/g, '')
        .replace(/\u00A0/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();
}

function norm(v){
    return cleanText(v)
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '');
}


function escapeHtml(v){

    return String(v ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}


function activityLabel(type){

    return activities.find(
        x => x[1] === type
    )?.[0] || '';
}
function typeOf(value){

    const s = norm(value);

    const compact =
        s.replace(/[^a-z0-9]/g, '');

    if(!s)
        return '';

    if(s.includes('formation'))
        return 'formation';

    if(
        s.includes('absence') ||
        s.includes('absente') ||
        s.includes('conge') ||
        s.includes('jour chome') ||
        s.includes('maladie') ||
        s.includes('maternite') ||
        s.includes('garde d enfant') ||
        s.includes("garde d' enfant") ||
        s.includes('enfant')
    )
        return 'absence';

    if(
        s.includes('pas dispo') ||
        s.includes('pas disponible') ||
        s.includes('indispo') ||
        s.includes('indisponible')
    )
        return 'pasdispo';

    if(
        s.includes('perm suivi') ||
        s.includes('perm accomp') ||
        s.includes('perm. accomp') ||
        s.includes('suivi') ||
        compact.includes('permsuivi')
    )
        return 'suivi';

    if(
        s.includes('teletravail')
    )
        return 'teletravail';

    if(s.includes('groupe analyse pratique'))
        return 'gap';

    if(s === 'tp')
        return 'tp';

    if(s === 'atelier')
        return 'atelier';

    if(s === 'tlt')
        return 'tlt';

    if(s === 'rtt')
        return 'rtt';

    if(
        s.includes('ap2') ||
        s.includes('ap 2') ||
        s === 'physique 2' ||
        s.includes('ap apres midi') ||
        compact.includes('apapresmidi')
    )
        return 'ap2';

    if(
        s === 'ap' ||
        s === 'accueil' ||
        s.includes('ap matin') ||
        s.includes('accueil physique') ||
        s.includes('accueil matin') ||
        compact.includes('apmatin')
    )
        return 'ap';

    if(
        s.includes('renf') ||
        s.includes('renfort')
    )
        return 'renf';

    if(
        s === 'urg' ||
        s.includes('urg.') ||
        s.includes('urgence') ||
        s.includes('urgent')
    )
        return 'urg';

    if(s.includes('autre'))
        return 'autre';

    return '';
}
function countTypeInCell(value, type){

    const s = cleanText(value);

    if(!s)
        return 0;

    const patterns = {

        absence:[
            /absence/gi,
            /absente/gi,
            /cong[ée]s?/gi,
            /conges/gi,
            /jour\s+ch[oô]me/gi,
            /maladie/gi,
            /maternit[ée]/gi,
            /garde\s+d['’]?\s*enfant/gi
        ],

        formation:[
            /formation/gi
        ],

        suivi:[
            /perm(?:ission)?\s*suivi/gi,
            /perm\.?\s*accomp\.?/gi,
            /suivi/gi
        ],

        teletravail:[
            /t[ée]l[ée]travail/gi
        ],

        tlt:[
            /\btlt\b/gi
        ],

        rtt:[
            /\brtt\b/gi
        ],

        ap:[
            /^accueil$/gi,
            /^ap$/gi,
            /\bap\s*matin\b/gi,
            /\baccueil\s+(?:physique|matin)\b/gi,
            /\bap1\b/gi
        ],

        ap2:[
            /^physique\s*2$/gi,
            /\bap\s*2\b/gi,
            /\bap\s*apr[eè]s[\s-]*midi\b/gi,
            /\bap2\b/gi
        ],

        urg:[
            /\burg(?:ence)?\.?\b/gi,
            /\burgent(?:e)?\b/gi
        ],

        renf:[
            /\brenf(?:ort)?\.?\b/gi
        ],

        pasdispo:[
            /pas\s+dispo(?:nible)?/gi,
            /indispo(?:nible)?/gi
        ],

        autre:[
            /\bautre\b/gi
        ]
    };

    const list = patterns[type];

    if(!list)
        return typeOf(s) === type ? 1 : 0;

    let total = 0;

    list.forEach(regex => {

        const matches = s.match(regex);

        if(matches)
            total += matches.length;
    });

    return total;
}
function toggleSidebar() {
    document.getElementById('sidebar')?.classList.toggle('compact');
}

function parseDate(value){

    if(
        value instanceof Date &&
        !isNaN(value)
    )
        return new Date(value);

    if(
        value &&
        typeof value === 'object'
    ){

        if(value.result instanceof Date)
            return new Date(value.result);

        if(value.text)
            return parseDate(value.text);
    }

    const s = cleanText(value);

    if(!s)
        return null;

    let m = s.match(
        /^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{2,4})$/
    );

    if(m){

        let d = +m[1];
        let mo = +m[2];
        let y = +m[3];

        if(y < 100)
            y += 2000;

        const dt =
            new Date(y, mo - 1, d);

        if(
            dt.getFullYear() === y &&
            dt.getMonth() === mo - 1 &&
            dt.getDate() === d
        )
            return dt;
    }

    if(
        /^\d{4}-\d{2}-\d{2}$/.test(s)
    ){

        const dt =
            new Date(s + 'T00:00:00');

        return isNaN(dt)
            ? null
            : dt;
    }

    // Les nombres seuls sont des jours ou des compteurs, pas des dates.
    if(!/[\/.-]/.test(s))
        return null;

    const dt = new Date(s);

    return isNaN(dt)
        ? null
        : dt;
}
function excelCellText(cell){

    const v = cell.value;

    if(v == null)
        return '';

    if(v instanceof Date)
        return v.toLocaleDateString('fr-FR');

    if(typeof v === 'object'){

        if(v.text !== undefined)
            return cleanText(v.text);

        if(v.richText)
            return cleanText(
                v.richText
                    .map(x => x.text || '')
                    .join('')
            );

        if(v.result !== undefined)
            return cleanText(v.result);

        if(v.formula !== undefined)
            return v.result === undefined
                ? ''
                : cleanText(v.result);
    }

    return cleanText(v);
}

function excelFormulaText(cell){
    const value = cell?.value;
    return value && typeof value === 'object' && value.formula !== undefined
        ? '=' + value.formula
        : excelCellText(cell);
}

function excelFormulaResult(cell, stack = new Set()){
    const value = cell?.value;
    if(!value || typeof value !== 'object' || value.formula === undefined)
        return excelCellText(cell);

    const key = cell.address;
    if(stack.has(key)) return '#CIRC!';
    stack.add(key);

    let expression = String(value.formula).trim();
    const readRef = reference => {
        const referenced = activeWorksheet?.getCell(reference);
        if(!referenced) return 0;
        const raw = referenced.value;
        if(raw && typeof raw === 'object' && raw.formula !== undefined)
            return Number(excelFormulaResult(referenced, new Set(stack))) || 0;
        const number = Number(String(excelCellText(referenced)).replace(',', '.'));
        return Number.isFinite(number) ? number : 0;
    };
    const readRange = range => {
        const parts = range.split(':');
        if(parts.length !== 2) return [readRef(range)];
        const start = activeWorksheet.getCell(parts[0]);
        const end = activeWorksheet.getCell(parts[1]);
        const values = [];
        for(let row = start.row; row <= end.row; row++){
            for(let column = start.col; column <= end.col; column++){
                values.push(readRef(activeWorksheet.getCell(row, column).address));
            }
        }
        return values;
    };
    const readRangeTexts = range => {
        const parts = range.split(':');
        if(parts.length !== 2) return [excelCellText(activeWorksheet.getCell(range))];

        const start = activeWorksheet.getCell(parts[0]);
        const end = activeWorksheet.getCell(parts[1]);
        const values = [];
        for(let row = start.row; row <= end.row; row++){
            for(let column = start.col; column <= end.col; column++){
                values.push(excelCellText(activeWorksheet.getCell(row, column)));
            }
        }
        return values;
    };

    const functions = {
        SUM: values => values.reduce((total, value) => total + value, 0),
        AVERAGE: values => values.length ? values.reduce((total, value) => total + value, 0) / values.length : 0,
        COUNT: values => values.filter(value => Number.isFinite(value)).length,
        MIN: values => values.length ? Math.min(...values) : 0,
        MAX: values => values.length ? Math.max(...values) : 0
    };

    expression = expression.replace(/(COUNTIF|NB\.SI)\(\s*([A-Z]{1,3}\$?\d+\s*:\s*[A-Z]{1,3}\$?\d+|[A-Z]{1,3}\$?\d+)\s*[,;]\s*("[^"]*"|'[^']*'|[^,;)]+)\s*\)/gi, (_, __, range, criterion) => {
        const expected = cleanText(criterion.replace(/^['"]|['"]$/g, ''));
        const hasWildcard = expected.includes('*') || expected.includes('?');
        const normalizedText = text => cleanText(text)
            .toLowerCase()
            .replace(/[.!?]+$/g, '');
        const pattern = expected
            .replace(/[.+^${}()|[\]\\]/g, '\\$&')
            .replace(/\*/g, '.*')
            .replace(/\?/g, '.');
        const matcher = new RegExp(`^${pattern}$`, 'i');
        const values = readRangeTexts(range.trim());
        const count = values.filter(item => hasWildcard
            ? matcher.test(cleanText(item))
            : normalizedText(item) === normalizedText(expected)
        ).length;
        return String(count);
    });

    expression = expression.replace(/(SUM|SOMME|AVERAGE|MOYENNE|COUNT|NB|MIN|MAX)\(([^)]+)\)/gi, (_, name, args) => {
        const values = args.split(/[;,]/).flatMap(arg => {
            const item = arg.trim();
            return /^[A-Z]+\d+:[A-Z]+\d+$/i.test(item) ? readRange(item) : [readRef(item)];
        });
        const englishName = {SOMME:'SUM', MOYENNE:'AVERAGE', NB:'COUNT'}[name.toUpperCase()] || name.toUpperCase();
        return String(functions[englishName](values));
    });
    expression = expression.replace(/\b\$?([A-Z]{1,3})\$?(\d+)\b/gi, (_, column, row) =>
        String(readRef(column.toUpperCase() + row))
    );

    if(!/^[0-9+\-*/().\s]+$/.test(expression))
        return value.result !== undefined && value.result !== null
            ? cleanText(value.result)
            : '#VALEUR!';
    try{
        const result = Function(`"use strict"; return (${expression});`)();
        return Number.isFinite(result) ? String(result) : '#VALEUR!';
    }catch(error){
        return '#VALEUR!';
    }
}

function cellValueFromInput(raw, cell){
    const value = cleanText(raw);
    if(!value) return null;
    if(value.startsWith('=')){
        return {
            formula: value.slice(1),
            result: excelFormulaResult({value:{formula:value.slice(1)}, address:cell.address})
        };
    }
    return value;
}
function autoSave() {
    const state = {
        locked,
        excelMode,
        neutralized: Array.from(neutralized),
        dates,
        currentDay,
        // ajoute ici ce que tu veux sauvegarder
    };

    localStorage.setItem('planningState', JSON.stringify(state));
}

// Sauvegarde toutes les 5 secondes
setInterval(autoSave, 5000);
function restoreState() {
    const raw = localStorage.getItem('planningState');
    if (!raw) return;

    const state = JSON.parse(raw);

    locked = state.locked;
    excelMode = state.excelMode;
    neutralized = new Set(state.neutralized);
    dates = state.dates;
    currentDay = state.currentDay;

    // recharge ton tableau ici
}

restoreState();


function colorHex(c){

    if(!c)
        return '';

    if(c.argb)
        return '#' +
            String(c.argb)
                .slice(-6)
                .toUpperCase();

    if(c.rgb)
        return '#' +
            String(c.rgb)
                .replace(/^FF/i, '')
                .toUpperCase();

    return '';
}


function fillHex(cell){

    return cell?.fill?.type === 'pattern'
        ? colorHex(cell.fill.fgColor)
        : '';
}


function isYellow(cell){

    return [
        'FFFF00',
        'FACC15'
    ].includes(
        fillHex(cell)
            .replace('#', '')
            .toUpperCase()
    );
}


function isOrange(cell){

    return [
        'FFC000',
        'FB923C',
        'F8CBAD'
    ].includes(
        fillHex(cell)
            .replace('#', '')
            .toUpperCase()
    );
}


function cellIsExcelUnavailable(cell){

    return !!cell &&
        (
            isYellow(cell) ||
            isOrange(cell)
        );
}

function getWorksheetGrid(){

    if(!activeWorksheet)
        return [];

    const grid = [];

    for(
        let r = 1;
        r <= activeWorksheet.rowCount;
        r++
    ){

        const row = [];

        for(
            let c = 1;
            c <= activeWorksheet.columnCount;
            c++
        ){

            row.push(
                excelCellText(
                    activeWorksheet.getCell(r,c)
                )
            );
        }

        grid.push(row);
    }

    return grid;
}


function findDateColumns(grid){

    if(!grid.length)
        return [];

    let found = [];

    for(
        let r = 0;
        r < Math.min(grid.length, 12);
        r++
    ){

        const tmp = [];

        grid[r].forEach((v,c) => {

            const d = parseDate(v);

            if(d){

                tmp.push({
                    col:c,
                    date:d
                });
            }
        });

        if(tmp.length >= 2){

            found = tmp;
            break;
        }
    }

    const seen = new Set();

    return found
        .filter(
            x =>
                !seen.has(x.col) &&
                seen.add(x.col)
        )
        .sort(
            (a,b) =>
                a.date - b.date
        );
}

function splitDayValue(value){

    const raw = cleanText(value);

    if(!raw){

        return {
            morning:'',
            afternoon:''
        };
    }

    const parts =
        raw.split('/').map(cleanText);

    return parts.length === 2
        ? {
            morning:parts[0],
            afternoon:parts[1]
        }
        : {
            morning:raw,
            afternoon:''
        };
}


function formatSplitCellValue(a,b){

    a = cleanText(a);
    b = cleanText(b);

    return a && b
        ? a + ' / ' + b
        : a || b;
}


function renderCellContent(td,value){

    const raw = cleanText(value);

    const s = splitDayValue(raw);

    td.classList.remove(
        'split-day-cell'
    );

    if(
        s.morning &&
        s.afternoon
    ){

        td.classList.add(
            'split-day-cell'
        );

        td.innerHTML =

            `<div class="split-cell-part"
                data-type="${escapeHtml(
                    typeOf(s.morning)
                )}">
                ${escapeHtml(s.morning)}
            </div>` +

            `<div class="split-cell-part${automatedCells.has(`${+td.dataset.excelRow}:${+td.dataset.excelCol}`) ? ' automated-part' : ''}"
                data-type="${escapeHtml(
                    typeOf(s.afternoon)
                )}">
                ${escapeHtml(s.afternoon)}
            </div>`;

    }else{

        td.textContent = raw;
    }
}

function findWeekdayColumns(){
    if(!activeWorksheet) return [];

    const weekdays = new Set(['l', 'm', 'me', 'j', 'v', 's', 'd']);

    for(let r = 1; r <= Math.min(activeWorksheet.rowCount, 12); r++){
        const columns = [];

        for(let c = 1; c <= activeWorksheet.columnCount; c++){
            if(weekdays.has(norm(excelCellText(activeWorksheet.getCell(r,c))))){
                columns.push(c - 1);
            }
        }

        if(columns.length >= 5) return columns;
    }

    return [];
}

function cellAt(r,c){
    const row = document.querySelector(
        `#planningTable tbody tr[data-excel-row="${Number(r)}"]`
    );
    return row?.cells[Number(c)] || null;
}


function excelCellForUi(r,c){

    const td = cellAt(r,c);

    if(
        !td ||
        !activeWorksheet
    )
        return null;

    const er = Number(td.dataset.excelRow || r);
    const ec = Number(td.dataset.excelCol || (c + 1));

    return er && ec
        ? activeWorksheet.getCell(er,ec)
        : null;
}


function applyUiActivityColor(td, type){
    if(!td) return;
    td.classList.remove('activity-absence','activity-formation');
    if(type === 'absence') td.classList.add('activity-absence');
    if(type === 'formation') td.classList.add('activity-formation');
}

function setCellValue(
    r,
    c,
    value,
    type='',
    automated = automationMode
){

    const td = cellAt(r,c);

    if(!td)
        return;

    const ec =
        excelCellForUi(r,c);

    td.dataset.type =
        type || typeOf(value);

    if(ec){
        ec.value = cellValueFromInput(value, ec);
        const activityType = type || typeOf(value);
        if(activityType === 'absence' || activityType === 'formation'){
            applyExcelStyleToCell(ec, activityType);
        }
    }

    applyUiActivityColor(td, type || typeOf(value));

    const displayedValue =
        ec?.value && typeof ec.value === 'object' && ec.value.formula !== undefined
            ? excelFormulaResult(ec)
            : value;

    renderCellContent(td, displayedValue);
    td.dataset.formula =
        ec?.value && typeof ec.value === 'object' && ec.value.formula !== undefined
            ? '=' + ec.value.formula
            : '';

    const key = `${ec?.row || r}:${ec?.col || c}`;

    if(automated && value){
        automatedCells.add(key);
        td.classList.add('automated-cell');

        // Violet = attribution créée par l'automatisation.
        // Le style est aussi écrit dans Excel pour rester visible après export.
        if(ec){
            ec.fill = {
                type: 'pattern',
                pattern: 'solid',
                fgColor: { argb: 'FFD8B4FE' }
            };
            ec.font = {
                ...(ec.font || {}),
                bold: true,
                color: { argb: 'FF4C1D95' }
            };
        }
    }else if(!automated){
        automatedCells.delete(key);
        td.classList.remove('automated-cell');
    }

    td.classList.remove(
        'excel-absence-empty',
        'excel-formation-empty'
    );

    if(
        td.dataset.excelColor === 'yellow' &&
        !value
    )
        td.classList.add(
            'excel-absence-empty'
        );

    if(
        td.dataset.excelColor === 'orange' &&
        !value
    )
        td.classList.add(
            'excel-formation-empty'
        );

    scheduleLocalSave();
}

function renderDateHeader(){

    const table =
        document.getElementById(
            'planningTable'
        );

    if(!table)
        return;

    table.tHead.innerHTML = '';
    const dateRow = table.tHead.insertRow();
    dateRow.className = 'day-name-row';

    for(let c = 0; c < activeWorksheet.columnCount; c++){
        const th = document.createElement('th');
        th.textContent = excelColumnLabel(c + 1);
        th.className = 'excel-column-label';
        dateRow.appendChild(th);
    }

    const weekRow = table.tHead.insertRow();
    weekRow.className = 'week-info-row';

    const weekdayColumns = findWeekdayColumns();
    const columns = weekdayColumns.length
        ? weekdayColumns
        : dates.map(item => item.col);
    const firstDateColumn = columns[0] ?? 1;
    if(firstDateColumn > 0){
        const nameCell = document.createElement('th');
        nameCell.colSpan = firstDateColumn;
        nameCell.textContent = '';
        weekRow.appendChild(nameCell);
    }

    let previousEnd = firstDateColumn - 1;

    for(let index = 0; index < columns.length; index += 5){
        const firstColumn = columns[index];
        const lastColumn = columns[Math.min(index + 4, columns.length - 1)];

        if(firstColumn > previousEnd + 1){
            const gap = document.createElement('th');
            gap.colSpan = firstColumn - previousEnd - 1;
            weekRow.appendChild(gap);
        }

        const th = document.createElement('th');
        th.colSpan = lastColumn - firstColumn + 1;
        const knownDate = dates.find(item => item.col === firstColumn);
        const firstParity = knownDate ? getWeekParity(knownDate.date) : 'impaire';
        const parity = Math.floor(index / 5) % 2 === 0
            ? firstParity
            : firstParity === 'paire' ? 'impaire' : 'paire';
        th.textContent = `Semaine ${parity}`;
        th.classList.add('week-boundary');
        th.classList.add(
            parity === 'paire'
                ? 'week-paire'
                : 'week-impaire'
        );
        weekRow.appendChild(th);
        previousEnd = lastColumn;
    }

    if(previousEnd < activeWorksheet.columnCount - 1){
        const trailing = document.createElement('th');
        trailing.colSpan = activeWorksheet.columnCount - previousEnd - 1;
        weekRow.appendChild(trailing);
    }
}

function excelColumnLabel(columnNumber){
    let label = '';
    while(columnNumber > 0){
        const remainder = (columnNumber - 1) % 26;
        label = String.fromCharCode(65 + remainder) + label;
        columnNumber = Math.floor((columnNumber - 1) / 26);
    }
    return label;
}

function applyExcelCellStyle(td, cell){
    if(!td || !cell) return;

    const fill = cell.fill;
    if(fill && fill.type === 'pattern' && fill.fgColor){
        const argb = fill.fgColor.argb || fill.fgColor.rgb;
        if(argb){
            td.style.backgroundColor = '#' + String(argb).replace(/^FF/i,'');
        }
    }

    const font = cell.font || {};
    if(font.color){
        const color = font.color.argb || font.color.rgb;
        if(color) td.style.color = '#' + String(color).replace(/^FF/i,'');
    }
    if(font.bold !== undefined) td.style.fontWeight = font.bold ? '800' : '400';
    if(font.italic !== undefined) td.style.fontStyle = font.italic ? 'italic' : 'normal';
    if(font.size) td.style.fontSize = Number(font.size) + 'px';
    if(font.name) td.style.fontFamily = font.name;

    const a = cell.alignment || {};
    if(a.horizontal) td.style.textAlign = a.horizontal;
    if(a.vertical) td.style.verticalAlign = a.vertical;
    if(a.wrapText) td.style.whiteSpace = 'normal';
    /*
     * IMPORTANT : ne jamais appliquer textRotation au <td> lui-même.
     * Excel peut contenir une rotation de texte ; si on fait tourner
     * la cellule entière, ses bordures et sa géométrie deviennent
     * diagonales et le tableau se décale. On conserve donc la cellule
     * parfaitement rectangulaire.
     */
    td.style.transform = 'none';
    td.style.transformOrigin = 'initial';

    const border = cell.border || {};
    const borderCss = side => {
        const b = border[side];
        if(!b || !b.style) return;
        let color = '#dce4ea';
        if(b.color){
            const argb = b.color.argb || b.color.rgb;
            if(argb) color = '#' + String(argb).replace(/^FF/i,'');
        }
        td.style[`border${side[0].toUpperCase()+side.slice(1)}`] = `1px solid ${color}`;
    };
    borderCss('left');
    borderCss('right');
    borderCss('top');
    borderCss('bottom');
}

function getHiddenMonthlyStatColumns(){
    const hidden = new Set();
    if(!activeWorksheet) return hidden;

    const forbidden = new Set([
        'renf.',
        'renfort',
        'urgence',
        'ap 1 + 2',
        'ap + urgence'
    ]);

    // On masque uniquement les colonnes statistiques ajoutées à droite
    // du planning. Les cellules du planning et leurs couleurs restent intactes.
    for(let c = 1; c <= activeWorksheet.columnCount; c++){
        let found = false;

        for(let r = 1; r <= Math.min(3, activeWorksheet.rowCount); r++){
            const value = norm(
                excelCellText(activeWorksheet.getCell(r, c))
            );

            if(forbidden.has(value)){
                found = true;
                break;
            }
        }

        if(found) hidden.add(c);
    }

    return hidden;
}

function renderWorkbook(){

    if(!activeWorksheet)
        return;

    const grid =
        getWorksheetGrid();

    // La détection d'affichage reste compatible avec l'ancienne grille.
    // L'automatisation utilise detectPlanningDateColumns() séparément.
    dates =
        findDateColumns(grid);

    const hiddenMonthlyStatColumns =
        getHiddenMonthlyStatColumns();


    const table =
        document.getElementById(
            'planningTable'
        );

    if(!table || !table.tHead || !table.tBodies[0])
        return;

    table.tHead.innerHTML = '';

    table.tBodies[0].innerHTML = '';
    grid.forEach((arr,r) => {
        if(r <= 1)
            return;

        const tr =
            table.tBodies[0].insertRow();

        tr.classList.toggle('neutralized', neutralized.has(r + 1));

        tr.dataset.excelRow =
            String(r + 1);

        arr.forEach((v,c) => {

            const excelColumn = c + 1;

            if(hiddenMonthlyStatColumns.has(excelColumn))
                return;

            const td =
                tr.insertCell();

            td.dataset.excelRow =
                String(r + 1);

            td.dataset.excelCol =
                String(c + 1);

            const ec =
                activeWorksheet.getCell(
                    r + 1,
                    c + 1
                );

            const displayedValue =
                ec.value && typeof ec.value === 'object' && ec.value.formula !== undefined
                    ? excelFormulaResult(ec)
                    : v;

            // La date de référence Excel (ex. 01/09/2026) sert uniquement
            // à reconstruire les colonnes et à la navigation. Elle ne doit
            // pas apparaître comme une cellule parasite dans le planning.
            const rawDisplay = clean(String(displayedValue ?? ''));
            const isReferenceDate =
                r <= 12 &&
                /^(?:[A-ZÀ-Ÿ]{2,10}[. ]*)?\d{1,2}[\/.\-]\d{1,2}[\/.\-]\d{2,4}$/.test(rawDisplay);

            renderCellContent(
                td,
                isReferenceDate ? '' : displayedValue
            );
            if (isReferenceDate) {
                td.classList.add('reference-date-hidden');
                td.dataset.referenceDate = '1';
            }

            applyUiActivityColor(td, typeOf(displayedValue));

            // Reprend le style REEL de la cellule Excel active.
            // Chaque feuille garde ainsi ses propres couleurs, polices,
            // alignements et bordures au lieu d'utiliser un style générique.
            applyExcelCellStyle(td, ec);

            td.dataset.formula =
                ec.value && typeof ec.value === 'object' && ec.value.formula !== undefined
                    ? '=' + ec.value.formula
                    : '';

            if(isYellow(ec)){

                td.dataset.excelColor =
                    'yellow';

                if(!v)
                    td.classList.add(
                        'excel-absence-empty'
                    );

            }else if(isOrange(ec)){

                td.dataset.excelColor =
                    'orange';

                if(!v)
                    td.classList.add(
                        'excel-formation-empty'
                    );
            }

            td.dataset.type =
                typeOf(v);

            const autoKey = `${r + 1}:${c + 1}`;
            if(automatedCells.has(autoKey)){
                td.classList.add('automated-cell');
            }

            if(c > 0){

                td.classList.add(
                    'editable-cell'
                );

                td.classList.toggle('locked-cell', locked);

                td.addEventListener(
                    'click',
                    () => {

                        if(
                            !locked &&
                            !excelMode
                        ){

                            openChoice(
                                td,
                                r - 2,
                                c
                            );
                        }
                    }
                );
            }
        });
    });


    /*
     * Reprend les largeurs de colonnes du fichier Excel actif.
     * La feuille 2 peut donc avoir une largeur totalement différente
     * de la feuille 1, comme dans Excel.
     */
    for(
        let c = 1;
        c <= activeWorksheet.columnCount;
        c++
    ){
        const excelWidth = activeWorksheet.getColumn(c).width;
        if(!excelWidth) continue;

        // Conversion approximative largeur Excel -> pixels.
        const width = Math.max(40, Math.round(excelWidth * 7.2));
        const hidden = !!activeWorksheet.getColumn(c).hidden;

        document
            .querySelectorAll(
                `#planningTable tr > *:nth-child(${c})`
            )
            .forEach(cell => {
                cell.style.display = hidden ? 'none' : '';
                cell.style.width = width + 'px';
                cell.style.minWidth = width + 'px';
                cell.style.maxWidth = width + 'px';
            });
    }

    // Reprend aussi les hauteurs de lignes propres à chaque feuille.
    Array.from(table.tBodies[0].rows).forEach(tr => {
        const excelRow = Number(tr.dataset.excelRow);
        const h = activeWorksheet.getRow(excelRow)?.height;
        if(h){
            const px = Math.max(20, Math.round(Number(h) * 1.33));
            tr.style.height = px + 'px';
            Array.from(tr.cells).forEach(td => td.style.height = px + 'px');
        }
    });


    renderDateHeader();

    refresh();

    renderSheetTabs();

    if(excelMode)
        installExcelCells();

    document.getElementById(
        'meta'
    ).textContent =

        `${activeWorksheet.name} · ` +

        `${table.tBodies[0].rows.length} ligne(s) · ` +

        `${dates.length} date(s)`;

    updateMonthlyStats();
    checkDuplicateNames(false);
}

function getVisiblePeople(){

    const rows = [];

    Array.from(
        document.querySelectorAll(
            '#planningTable tbody tr'
        )
    ).forEach(tr => {

        const excelRow = Number(tr.dataset.excelRow || 0);
        const name = cleanText(tr.cells[0]?.textContent);

        if(name && excelRow >= 3){
            rows.push({
                row:excelRow,
                name,
                tr
            });
        }
    });

    return rows;
}


function rowIsNeutralized(r){

    return neutralized.has(r);
}



/* =========================================================
   STATISTIQUES DU MOIS — VERSION SÛRE
   Les colonnes sont celles déjà présentes dans le fichier Excel.
   On ne touche jamais aux colonnes de dates ni aux saisies.
   ========================================================= */
function findMonthlyStatColumns(){
    const result = {
        absence:null,
        formation:null,
        urg:null,
        renf:null,
        ap:null,
        ap2:null,
        apCombined:null,
        apUrg:null,
        total:null
    };
    if(!activeWorksheet) return result;

    for(let c=1; c<=activeWorksheet.columnCount; c++){
        const texts=[];
        for(let r=1; r<=Math.min(5, activeWorksheet.rowCount); r++){
            const v=norm(excelCellText(activeWorksheet.getCell(r,c))).replace(/[.:]/g, '');
            if(v) texts.push(v);
        }
        const text = texts.join(' ');
        const isApCombinedHeader = /ap\s*1\s*(?:et|\+|&)\s*2|ap\s*1\s*2|ap\s*et\s*ap2/.test(text);
        const isApUrgHeader = /ap\s*(?:et|\+)\s*(?:urgence|urg)|ap.*urgence/.test(text);
        if(result.absence===null && /absence|conge/.test(text)) result.absence=c;
        if(result.formation===null && /formation/.test(text)) result.formation=c;
        if(result.urg===null && !isApUrgHeader && /urgence|urgences|urg/.test(text)) result.urg=c;
        if(result.renf===null && /renfort|renf/.test(text)) result.renf=c;
        if(result.apCombined===null && isApCombinedHeader) result.apCombined=c;
        if(result.apUrg===null && isApUrgHeader) result.apUrg=c;
        if(result.ap2===null && /ap2|ap 2|ap apres/.test(text)) result.ap2=c;
        if(result.ap===null && !isApCombinedHeader && !isApUrgHeader && /(^| )ap( |$)/.test(text)) result.ap=c;
        if(result.total===null && /total/.test(text)) result.total=c;
    }
    return result;
}

function getMonthlyStatsForRow(rowNumber){
    const stats={absence:0,formation:0,urg:0,renf:0,ap:0,ap2:0,apCombined:0,apUrg:0,total:0};
    if(!activeWorksheet) return stats;

    const mainName = cleanText(excelCellText(activeWorksheet.getCell(rowNumber, 1)));
    const rows = mainName
        ? [rowNumber, getAfternoonRow(rowNumber)].filter(Boolean)
        : [rowNumber];
    const dateColumns = detectPlanningDateColumns(activeWorksheet);
    const countedDays = {
        absence:new Set(),
        formation:new Set(),
        urg:new Set(),
        renf:new Set(),
        ap:new Set(),
        ap2:new Set(),
        apCombined:new Set(),
        apUrg:new Set(),
        total:new Set()
    };

    dateColumns.forEach(item => {
        const typesForDay = new Set();
        rows.forEach(row => {
            const value = excelCellText(activeWorksheet.getCell(row, item.col));
            ['absence','formation','urg','renf','ap','ap2'].forEach(type => {
                if(countTypeInCell(value, type) > 0){
                    countedDays[type].add(item.dateKey);
                    typesForDay.add(type);
                }
            });
        });
        if(typesForDay.has('ap') || typesForDay.has('ap2')){
            countedDays.apCombined.add(item.dateKey);
        }
        if(typesForDay.has('ap') || typesForDay.has('ap2') || typesForDay.has('urg')){
            countedDays.apUrg.add(item.dateKey);
        }
        if(typesForDay.size) countedDays.total.add(item.dateKey);
    });

    Object.keys(countedDays).forEach(type => {
        stats[type] = countedDays[type].size;
    });

    return stats;
}

function monthlyCountPatterns(type){
    if(type === 'apCombined'){
        return [
            ...monthlyCountPatterns('ap'),
            ...monthlyCountPatterns('ap2')
        ];
    }
    if(type === 'apUrg'){
        return [
            ...monthlyCountPatterns('apCombined'),
            ...monthlyCountPatterns('urg')
        ];
    }
    return {
        absence: [
            '*ABSENCE*', '*ABSENTE*', '*CONGE*', '*CONGÉ*',
            '*JOUR CHOME*', '*MALADIE*', '*MATERNITE*',
            '*MATERNITÉ*', '*GARDE*ENFANT*'
        ],
        formation: ['*FORMATION*'],
        ap: ['AP', '*AP MATIN*', '*ACCUEIL PHYSIQUE*'],
        ap2: ['*AP2*', '*AP APRÈS-MIDI*', '*AP APRES-MIDI*'],
        urg: ['*URG*'],
        renf: ['*RENF*']
    }[type] || [];
}

function monthlyCountExpression(rowNumber, item, type){
    const rows = [Number(rowNumber), getAfternoonRow(Number(rowNumber))].filter(Boolean);
    const patterns = type === 'total'
        ? Object.values({
            absence:monthlyCountPatterns('absence'),
            formation:monthlyCountPatterns('formation'),
            ap:monthlyCountPatterns('ap'),
            ap2:monthlyCountPatterns('ap2'),
            urg:monthlyCountPatterns('urg'),
            renf:monthlyCountPatterns('renf')
        }).flat()
        : monthlyCountPatterns(type);

    if(!rows.length || !patterns.length) return '0';

    const col = excelColumnLabel(item.col);
    const counts = patterns.flatMap(pattern =>
        rows.map(row => `COUNTIF(${col}${row},"${pattern}")`)
    );

    // MIN(1, ...) garantit qu'une journée ne vaut jamais plus d'une
    // occurrence, même si RENF est présent sur les deux demi-journées.
    return `MIN(1,${counts.join('+')})`;
}

function monthlyCountFormula(rowNumber, type){
    const dateColumns = activeWorksheet
        ? detectPlanningDateColumns(activeWorksheet)
        : dates;

    if(!dateColumns.length) return '';

    return dateColumns
        .map(item => monthlyCountExpression(rowNumber, item, type))
        .join('+') || '0';
}

function updateMonthlyStats(){
    if(!activeWorksheet || !dates.length) return;
    const cols=findMonthlyStatColumns();
    if(Object.values(cols).every(v=>v===null)) return;

    for(let r=3; r<=activeWorksheet.rowCount; r++){
        const name=cleanText(excelCellText(activeWorksheet.getCell(r,1)));
        if(!name) continue;

        // Ne pas traiter les lignes de titre/statistiques générales.
        const n=norm(name);
        if(n.startsWith('stat du mois') || n==='total' || n.startsWith('total du mois')) continue;

        const s=getMonthlyStatsForRow(r);
        const values={absence:s.absence,formation:s.formation,urg:s.urg,renf:s.renf,ap:s.ap,ap2:s.ap2,apCombined:s.apCombined,apUrg:s.apUrg,total:s.total};

        for(const key of Object.keys(values)){
            const col=cols[key];
            if(col===null) continue;
            const cell=activeWorksheet.getCell(r,col);
            if(cell.isMerged && cell.master && cell.master.address!==cell.address) continue;
            const formula = monthlyCountFormula(r, key);
            cell.value = formula
                ? {
                    formula,
                    result: Number(values[key] || 0)
                }
                : Number(values[key] || 0);
            cell.alignment={...(cell.alignment||{}),horizontal:'center',vertical:'middle'};
            cell.font={...(cell.font||{}),bold:true};
        }
    }

    // Mise à jour immédiate de l'affichage, sans relancer renderWorkbook().
    document.querySelectorAll('#planningTable tbody tr').forEach(tr=>{
        const r=Number(tr.dataset.excelRow);
        if(!r) return;
        const s=getMonthlyStatsForRow(r);
        const values={absence:s.absence,formation:s.formation,urg:s.urg,renf:s.renf,ap:s.ap,ap2:s.ap2,apCombined:s.apCombined,apUrg:s.apUrg,total:s.total};
        for(const key of Object.keys(values)){
            const col=cols[key];
            if(col===null) continue;
            const td=tr.querySelector(`td[data-excel-col="${col}"]`);
            if(td){
                const cell = activeWorksheet.getCell(r, col);
                const formula = monthlyCountFormula(r, key);
                td.textContent=String(values[key]);
                td.dataset.formula=formula;
                td.dataset.type='';
                td.classList.add('monthly-stat-cell');
            }
        }
    });
}

function monthlyLoad(r){
    if(!activeWorksheet) return 9999;

    const dateColumns = detectPlanningDateColumns(activeWorksheet);
    if(!dateColumns.length) return 9999;

    let total = 0;

    dateColumns.forEach(item => {
        // Une seule charge variable par personne et par jour.
        const hasVariable =
            countDailyMissionForPerson(r, item.col, 'ap') ||
            countDailyMissionForPerson(r, item.col, 'ap2') ||
            countDailyMissionForPerson(r, item.col, 'urg') ||
            countDailyMissionForPerson(r, item.col, 'renf');

        if(hasVariable) total++;
    });

    return total;
}


function formatDateShort(date){
    return date.toLocaleDateString('fr-FR', {
        weekday:'short', day:'2-digit', month:'2-digit'
    });
}

function updateDateNav(){
    const label = document.getElementById('dateNavLabel');
    const select = document.getElementById('dateSelect');

    if(!dates.length){
        if(label) label.textContent = 'Aucune date';
        if(select) select.innerHTML = '';
        return;
    }

    currentDay = Math.max(0, Math.min(currentDay, dates.length - 1));
    const item = dates[currentDay];

    if(label){
        label.textContent = `${currentDay + 1}/${dates.length} · ${formatDateShort(item.date)}`;
    }

    if(select && select.options.length !== dates.length){
        select.innerHTML = '';
        dates.forEach((d,i) => {
            const option = document.createElement('option');
            option.value = String(i);
            option.textContent = `${formatDateShort(d.date)} · jour ${i + 1}`;
            select.appendChild(option);
        });
    }

    if(select) select.value = String(currentDay);
}

function goToDay(index){
    if(!dates.length) return;

    currentDay = Math.max(0, Math.min(index, dates.length - 1));
    const item = dates[currentDay];
    const td = document.querySelector(`#planningTable td[data-excel-col="${item.col + 1}"]`);
    const container = document.getElementById('tableWrap');

    if(td && container){
        const targetLeft = Math.max(0, td.offsetLeft - 190);
        container.scrollTo({left:targetLeft, behavior:'smooth'});
    }

    updateDateNav();
    refresh();
}

function previousDay(){
    goToDay(currentDay - 1);
}

function nextDay(){
    goToDay(currentDay + 1);
}

function autoMergeIdenticalCells(showAlert = true){
    if(!requireAdmin() || locked || !activeWorksheet) return 0;

    let merged = 0;

    for(let r = 3; r <= activeWorksheet.rowCount; r++){
        let start = 2;

        while(start <= activeWorksheet.columnCount){
            const first = activeWorksheet.getCell(r, start);
            const value = norm(excelCellText(first));
            let end = start;

            if(value){
                while(end < activeWorksheet.columnCount){
                    const next = activeWorksheet.getCell(r, end + 1);
                    if(norm(excelCellText(next)) !== value) break;
                    end++;
                }
            }

            if(value && end > start){
                const cells = [];
                for(let c = start; c <= end; c++) cells.push(activeWorksheet.getCell(r, c));
                if(cells.every(cell => !cell.isMerged)){
                    activeWorksheet.mergeCells(r, start, r, end);
                    merged++;
                }
            }

            start = end + 1;
        }
    }

    if(merged){
        renderWorkbook();
        scheduleLocalSave();
    }

    if(showAlert){
        alert(merged
            ? `✓ ${merged} fusion(s) automatique(s) créée(s).`
            : 'Aucune séquence de cellules identiques à fusionner.');
    }

    return merged;
}


function setTextSafe(id, value){
    const el = document.getElementById(id);
    if(el) el.textContent = value;
}

function setClassSafe(id, value){
    const el = document.getElementById(id);
    if(el) el.className = value;
}

function refresh(){

    updateDateNav();

    const col =
        dates.length
            ? dates[
                Math.min(
                    currentDay,
                    dates.length - 1
                )
            ].col
            : -1;

    let present = 0;
    let absence = 0;
    let formation = 0;
    let ap = 0;
    let ap2 = 0;
    let urg = 0;
    let renf = 0;

    const rows =
        document.querySelectorAll(
            '#planningTable tbody tr'
        );

    rows.forEach(tr => {

        const excelRow = Number(tr.dataset.excelRow || 0);

        if(
            rowIsNeutralized(excelRow) ||
            col < 0
        )
            return;

        const td = tr.cells[col];

        if(!td)
            return;

        const ec =
            excelCellForUi(excelRow,col);

        const value =
            cleanText(
                td.textContent
            );

        if(
            cellIsExcelUnavailable(ec) &&
            !value
        ){

            if(isYellow(ec))
                absence++;

            if(isOrange(ec))
                formation++;

            return;
        }

        absence +=
            countTypeInCell(
                value,
                'absence'
            );

        formation +=
            countTypeInCell(
                value,
                'formation'
            );

        ap +=
            countTypeInCell(
                value,
                'ap'
            );

        ap2 +=
            countTypeInCell(
                value,
                'ap2'
            );

        urg +=
            countTypeInCell(
                value,
                'urg'
            );

        renf +=
            countTypeInCell(
                value,
                'renf'
            );

        if(
            value &&
            ![
                'absence',
                'formation',
                'pasdispo',
                'autre',
                'tlt',
                'rtt'
            ].includes(
                typeOf(value)
            )
        )
            present++;
    });

    setTextSafe('present', present);

    setTextSafe('abs', absence);

    setTextSafe('form', formation);

    setTextSafe('apTotal', ap);

    setTextSafe('ap2Total', ap2);

    setTextSafe('urgTotal', urg);

    setTextSafe('renfTotal', renf);

    const ok =
        present >= DEMI_EFFECTIF;

    const box =
        document.getElementById(
            'effectifBox'
        );

    if(box){
        box.className =
            ok
                ? 'ok'
                : 'bad';
    }

    setTextSafe(
        'effectif',
        ok
            ? 'Assez de présence'
            : 'ALERTE pas assez d’agent(s)'
    );

    let globalAbsence = 0;
    let globalFormation = 0;
    let globalAp = 0;
    let globalAp2 = 0;
    let globalUrg = 0;
    let globalRenf = 0;
    let globalTotal = 0;

    rows.forEach(tr => {
        const excelRow = Number(tr.dataset.excelRow || 0);
        if(rowIsNeutralized(excelRow)) return;
        Array.from(tr.cells).forEach(td => {
            const v = cleanText(td.textContent);
            const ec = excelCellForUi(excelRow, Number(td.dataset.excelCol || 1) - 1);
            if(!v && ec && isYellow(ec)) globalAbsence++;
            if(!v && ec && isOrange(ec)) globalFormation++;
            globalAbsence += countTypeInCell(v, 'absence');
            globalFormation += countTypeInCell(v, 'formation');
            globalAp += countTypeInCell(v, 'ap');
            globalAp2 += countTypeInCell(v, 'ap2');
            globalUrg += countTypeInCell(v, 'urg');
            globalRenf += countTypeInCell(v, 'renf');
        });
    });
    globalTotal = globalAbsence + globalFormation + globalAp + globalAp2 + globalUrg + globalRenf;

    setTextSafe('globalTotal', globalTotal);

    // Totaux mensuels par catégorie : les formations restent séparées
    // des absences et ne sont jamais ajoutées au compteur d'absences.
    setTextSafe('monthAbs', globalAbsence);
    setTextSafe('monthForm', globalFormation);
    setTextSafe('monthAp', globalAp);
    setTextSafe('monthAp2', globalAp2);
    setTextSafe('monthUrg', globalUrg);
    setTextSafe('monthRenf', globalRenf);
    setTextSafe('monthGlobal', globalTotal);

    // L'alerte porte sur l'ensemble du mois, pas uniquement sur la date affichée.
    const alerts = document.getElementById('alerts');
    if(alerts) {
        const people = typeof getVisiblePeople === 'function' ? getVisiblePeople() : [];
        const lowDays = people.length && dates.length && typeof checkHalfStaff === 'function'
            ? checkHalfStaff(people)
            : [];

        if(!lowDays.length) {
            alerts.innerHTML = `
                <div class="alert success">
                    ✓ Demi-effectif respecté : au moins ${DEMI_EFFECTIF} ASS présentes chaque jour du mois.
                </div>`;
        } else {
            const details = lowDays
                .map(d => `${formatDateShort(d.date)} : ${d.present}/${d.required}`)
                .join(' · ');
            alerts.innerHTML = `
                <div class="alert danger">
                    ⚠️ Demi-effectif non atteint : ${details}
                </div>`;
        }
    }
}
function openChoice(td,r,c){

    if(
        locked ||
        excelMode ||
        c === 0
    )
        return;

    selectedCell = {
        td,
        rowIndex:r,
        columnIndex:c
    };

    const ec =
        excelCellForUi(r,c);

    document.getElementById(
        'cellNotice'
    ).textContent =

        isYellow(ec)

            ? '🟨 Cellule jaune Excel : absence/congé.'

            : isOrange(ec)

                ? '🟧 Cellule orange Excel : formation.'

                : 'La couleur Excel existante est conservée.';

    const box =
        document.getElementById(
            'choices'
        );

    const customValue = document.getElementById('customCellValue');
    if(customValue){
        customValue.value = cleanText(td.textContent);
    }

    box.innerHTML = '';

    const split =
        splitDayValue(
            td.textContent
        );


    function make(label,saved){

        const wrap =
            document.createElement('div');

        wrap.style.cssText =
            'display:grid;gap:6px;margin-bottom:10px';

        const title =
            document.createElement('strong');

        title.textContent = label;

        title.style.cssText =
            'font-size:12px;color:#1e3a8a';

        const select =
            document.createElement('select');

        activities.forEach(
            ([lab,val]) => {

                const o =
                    document.createElement('option');

                o.value = val;
                o.textContent = lab || 'Effacer';

                const isTuesday = ec?.value !== undefined
                    ? (dates.find(d => d.col === c)?.date?.getDay() === 2)
                    : false;

                // AP2 interdit le mardi après-midi.
                if(label === 'Après-midi' && isTuesday && val === 'ap2'){
                    o.disabled = true;
                }

                // Aucun AP/AP2 le jour d'une Perm suivi.
                const sameDayIsSuivi =
                    typeOf(td.textContent) === 'suivi' ||
                    typeOf(ec?.value) === 'suivi';

                if(sameDayIsSuivi && (val === 'ap' || val === 'ap2')){
                    o.disabled = true;
                }

                o.selected =
                    val === saved;

                select.appendChild(o);
            }
        );

        wrap.append(
            title,
            select
        );

        return {
            wrap,
            select
        };
    }


    const m =
        make(
            'Matin',
            typeOf(split.morning)
        );

    const a =
        make(
            'Après-midi',
            typeOf(split.afternoon)
        );

    box.append(
        m.wrap,
        a.wrap
    );


    const btn =
        document.createElement('button');

    btn.className = 'primary';

    btn.textContent = 'Valider';

    btn.style.width = '100%';

    btn.onclick = () => {

        const freeValue = cleanText(customValue?.value || '');
        const selectedValue = formatSplitCellValue(
            activityLabel(m.select.value),
            activityLabel(a.select.value)
        );

        setCellValue(
            r,
            c,
            freeValue !== cleanText(td.textContent)
                ? freeValue
                : selectedValue
        );

        document.getElementById(
            'modal'
        ).style.display = 'none';

        selectedCell = null;

        refresh();
    };

    box.appendChild(btn);

    document.getElementById(
        'modal'
    ).style.display = 'flex';

    if(customValue){
        customValue.focus();
        customValue.select();
    }
}

function installExcelCells(){

    document
        .querySelectorAll(
            '#planningTable tbody td.editable-cell'
        )
        .forEach(td => {

            if(td.dataset.excelEvents)
                return;

            td.dataset.excelEvents = '1';

            td.tabIndex = 0;

            td.addEventListener(
                'click',
                excelSelectCell
            );

            td.addEventListener(
                'mousedown',
                excelStartFill
            );

            td.addEventListener(
                'dblclick',
                excelStartEdit
            );

            td.addEventListener(
                'keydown',
                excelKeyDown
            );

            td.addEventListener(
                'blur',
                () => {

                    if(
                        td.contentEditable ===
                        'true'
                    )
                        excelFinishEdit(td);
                }
            );
        });
}


function toggleExcelMode(){

    excelMode = !excelMode;

    document.body.classList.toggle(
        'excel-mode',
        excelMode
    );

    const btn =
        document.getElementById('excelModeBtn');

    if(btn){
        btn.textContent =
            excelMode
                ? 'Mode Planning'
                : 'Mode Excel';
    }

    if(excelMode){
        installExcelCells();
    }else{
        document
            .querySelectorAll('.excel-selected')
            .forEach(x =>
                x.classList.remove('excel-selected')
            );

        selectedExcelCell = null;
        clearMergeSelection();
    }

    updateMergeButtons();
    updateExcelMiniBar(selectedExcelCell);
}

function excelStartFill(e){
    if(!excelMode || locked || !selectedExcelCell) return;

    const rect = e.currentTarget.getBoundingClientRect();
    const onHandle =
        e.clientX >= rect.right - 10 &&
        e.clientY >= rect.bottom - 10;

    if(!onHandle) return;

    e.preventDefault();
    e.stopPropagation();
    fillSourceCell = selectedExcelCell;
    fillTargetCell = selectedExcelCell;
    fillingCells = true;
}

function shiftFormulaReferences(formula, rowDelta, columnDelta){
    return String(formula).replace(/(\$?)([A-Z]{1,3})(\$?)(\d+)/gi, (_, columnLock, column, rowLock, row) => {
        let columnNumber = column.split('').reduce(
            (total, character) => total * 26 + character.toUpperCase().charCodeAt(0) - 64,
            0
        );
        let rowNumber = Number(row);

        if(!columnLock) columnNumber += columnDelta;
        if(!rowLock) rowNumber += rowDelta;
        if(columnNumber < 1 || rowNumber < 1) return _;

        let nextColumn = '';
        while(columnNumber > 0){
            const remainder = (columnNumber - 1) % 26;
            nextColumn = String.fromCharCode(65 + remainder) + nextColumn;
            columnNumber = Math.floor((columnNumber - 1) / 26);
        }

        return `${columnLock}${nextColumn}${rowLock}${rowNumber}`;
    });
}

function clearFillPreview(){
    document.querySelectorAll('.excel-fill-target').forEach(cell =>
        cell.classList.remove('excel-fill-target')
    );
}

function fillSelectedCells(){
    if(!fillSourceCell || !fillTargetCell || !activeWorksheet) return;

    const sourceRow = Number(fillSourceCell.dataset.excelRow);
    const sourceColumn = Number(fillSourceCell.dataset.excelCol);
    const targetRow = Number(fillTargetCell.dataset.excelRow);
    const targetColumn = Number(fillTargetCell.dataset.excelCol);
    const source = activeWorksheet.getCell(sourceRow, sourceColumn);
    const sourceValue = source.value;
    if(sourceValue == null) return;

    const minRow = Math.min(sourceRow, targetRow);
    const maxRow = Math.max(sourceRow, targetRow);
    const minColumn = Math.min(sourceColumn, targetColumn);
    const maxColumn = Math.max(sourceColumn, targetColumn);

    for(let row = minRow; row <= maxRow; row++){
        for(let column = minColumn; column <= maxColumn; column++){
            if(row === sourceRow && column === sourceColumn) continue;

            const value = sourceValue && typeof sourceValue === 'object' && sourceValue.formula !== undefined
                ? '=' + shiftFormulaReferences(sourceValue.formula, row - sourceRow, column - sourceColumn)
                : excelFormulaText(source);
            const target = activeWorksheet.getCell(row, column);
            target.value = cellValueFromInput(value, target);
        }
    }

    clearFillPreview();
    renderWorkbook();
    scheduleLocalSave();
}

document.addEventListener('mousemove', event => {
    if(!fillingCells || !fillSourceCell) return;

    const target = document
        .elementFromPoint(event.clientX, event.clientY)
        ?.closest('td.editable-cell');

    if(!target || target.cellIndex === 0) return;

    fillTargetCell = target;
    clearFillPreview();

    const sourceRow = Number(fillSourceCell.dataset.excelRow);
    const sourceColumn = Number(fillSourceCell.dataset.excelCol);
    const targetRow = Number(target.dataset.excelRow);
    const targetColumn = Number(target.dataset.excelCol);

    for(let row = Math.min(sourceRow, targetRow); row <= Math.max(sourceRow, targetRow); row++){
        for(let column = Math.min(sourceColumn, targetColumn); column <= Math.max(sourceColumn, targetColumn); column++){
            document.querySelector(
                `#planningTable td[data-excel-row="${row}"][data-excel-col="${column}"]`
            )?.classList.add('excel-fill-target');
        }
    }
});

document.addEventListener('mouseup', () => {
    if(!fillingCells) return;
    fillingCells = false;
    fillSelectedCells();
    fillSourceCell = null;
    fillTargetCell = null;
});


function excelSelectCell(e){

    if(
        !excelMode ||
        locked ||
        e.currentTarget.cellIndex === 0
    )
        return;

    const td =
        e.currentTarget;

    if(
        e.shiftKey &&
        selectedExcelCell
    ){

        mergeStartCell =
            selectedExcelCell;

        mergeEndCell = td;

        highlightMergeRange(
            mergeStartCell,
            mergeEndCell
        );

        updateMergeButtons();

        return;
    }

    clearMergeSelection();

    document
        .querySelectorAll(
            '.excel-selected'
        )
        .forEach(
            x =>
                x.classList.remove(
                    'excel-selected'
                )
        );

    selectedExcelCell = td;

    td.classList.add(
        'excel-selected'
    );

    document
        .querySelectorAll('.excel-fill-source')
        .forEach(cell => cell.classList.remove('excel-fill-source'));
    td.classList.add('excel-fill-source');

    updateExcelMiniBar(td);
    updateMergeButtons();
}


function excelStartEdit(e){

    if(
        !excelMode ||
        locked
    )
        return;

    const td =
        e.currentTarget;

    if(td.cellIndex === 0)
        return;

    const ec = excelCellForUi(
        td.parentElement.rowIndex - 2,
        td.cellIndex
    );

    if(ec?.value && typeof ec.value === 'object' && ec.value.formula !== undefined)
        td.textContent = '=' + ec.value.formula;

    td.contentEditable = 'true';

    td.classList.add(
        'excel-editing',
        'excel-selected'
    );

    selectedExcelCell = td;

    td.focus();

    // Mise à jour réellement en direct pendant la saisie.
    // On écrit dans ExcelJS sans reconstruire le tableau à chaque frappe,
    // ce qui évite de perdre le curseur. Le rendu/statistiques sont
    // finalisés au blur/Entrée.
    if(!td.dataset.liveInputInstalled){
        td.dataset.liveInputInstalled = '1';
        td.addEventListener('input', () => {
            if(td.contentEditable !== 'true' || !activeWorksheet) return;
            const r = td.parentElement.rowIndex - 2;
            const c = td.cellIndex;
            const ec = excelCellForUi(r,c);
            if(ec){
                ec.value = cellValueFromInput(cleanText(td.textContent), ec);
                state.dirty = true;
                td.classList.add('live-modified');
                scheduleLocalSave();
                const saveState = $('saveState');
                if(saveState) saveState.textContent = 'Modification en direct · sauvegarde locale programmée';
            }
        });
    }

    const range =
        document.createRange();

    range.selectNodeContents(td);

    range.collapse(false);

    const s =
        window.getSelection();

    s.removeAllRanges();

    s.addRange(range);
}


function excelFinishEdit(td){

    if(
        !td ||
        td.contentEditable !== 'true'
    )
        return;

    td.contentEditable = 'false';

    td.classList.remove(
        'excel-editing'
    );

    const r =
        td.parentElement.rowIndex - 2;

    const c =
        td.cellIndex;

    const v = cleanText(td.textContent);

    const ec =
        excelCellForUi(r,c);

    if(ec)
        ec.value = cellValueFromInput(v, ec);

    renderCellContent(
        td,
        ec?.value && typeof ec.value === 'object' && ec.value.formula !== undefined
            ? excelFormulaResult(ec)
            : v
    );

    td.dataset.formula =
        ec?.value && typeof ec.value === 'object' && ec.value.formula !== undefined
            ? '=' + ec.value.formula
            : '';

    td.dataset.type =
        typeOf(v);

    td.classList.remove(
        'excel-absence-empty',
        'excel-formation-empty'
    );

    if(
        td.dataset.excelColor === 'yellow' &&
        !v
    )
        td.classList.add(
            'excel-absence-empty'
        );

    if(
        td.dataset.excelColor === 'orange' &&
        !v
    )
        td.classList.add(
            'excel-formation-empty'
        );

    state.dirty = true;
    td.classList.add('live-modified');
    refresh();
    updateMonthlyStats();
    updateExcelMiniBar(td);
    scheduleLocalSave();
    const saveState = $('saveState');
    if(saveState) saveState.textContent = 'Modification visible en direct · en attente d’export';
}


function excelFocus(td){

    if(
        !td ||
        td.cellIndex === 0
    )
        return;

    document
        .querySelectorAll(
            '.excel-selected'
        )
        .forEach(
            x =>
                x.classList.remove(
                    'excel-selected'
                )
        );

    selectedExcelCell = td;

    td.classList.add(
        'excel-selected'
    );

    td.focus();
}

function excelKeyDown(e){

    if(
        !excelMode ||
        locked
    )
        return;

    const td =
        e.currentTarget;

    const tr =
        td.parentElement;

    const tbody =
        tr.parentElement;

    const r =
        tr.rowIndex - 2;

    const c =
        td.cellIndex;

    let next = null;


    if(e.key === 'Enter'){

        e.preventDefault();

        excelFinishEdit(td);

        next =
            tbody.rows[r + 1]
                ?.cells[c];

    }else if(e.key === 'Tab'){

        e.preventDefault();

        excelFinishEdit(td);

        next =

            e.shiftKey

                ? tr.cells[c - 1]

                : tr.cells[c + 1] ||
                  tbody.rows[r + 1]
                      ?.cells[1];

    }else if(e.key === 'ArrowLeft'){

        if(
            td.contentEditable ===
            'true'
        )
            return;

        e.preventDefault();

        next =
            tr.cells[c - 1];

    }else if(e.key === 'ArrowRight'){

        if(
            td.contentEditable ===
            'true'
        )
            return;

        e.preventDefault();

        next =
            tr.cells[c + 1];

    }else if(e.key === 'ArrowUp'){

        e.preventDefault();

        excelFinishEdit(td);

        next =
            tbody.rows[r - 1]
                ?.cells[c];

    }else if(e.key === 'ArrowDown'){

        e.preventDefault();

        excelFinishEdit(td);

        next =
            tbody.rows[r + 1]
                ?.cells[c];

    }else if(e.key === 'Escape'){

        e.preventDefault();

        td.contentEditable = 'false';

        td.classList.remove(
            'excel-editing'
        );

        return;

    }else if(
        (
            e.key === 'Delete' ||
            e.key === 'Backspace'
        ) &&
        td.contentEditable !== 'true'
    ){

        e.preventDefault();

        setCellValue(
            r,
            c,
            ''
        );

        refresh();

        return;
    }

    if(
        next &&
        next.cellIndex !== 0
    )
        excelFocus(next);
}

document.addEventListener(
    'copy',
    e => {

        if(
            excelMode &&
            selectedExcelCell &&
            selectedExcelCell.contentEditable !==
                'true'
        ){

            e.clipboardData.setData(
                'text/plain',
                selectedExcelCell.dataset.formula || selectedExcelCell.textContent
            );

            e.preventDefault();
        }
    }
);


document.addEventListener(
    'paste',
    e => {

        if(
            !excelMode ||
            !selectedExcelCell ||
            locked ||
            selectedExcelCell.contentEditable ===
                'true'
        )
            return;

        e.preventDefault();

        const rows =
            e.clipboardData
                .getData('text/plain')
                .replace(/\r/g,'')
                .split('\n');

        const sr =
            selectedExcelCell
                .parentElement
                .rowIndex - 2;

        const sc =
            selectedExcelCell.cellIndex;

        const tbody =
            document.querySelector(
                '#planningTable tbody'
            );

        rows.forEach(
            (line,r) => {

                if(
                    line === '' &&
                    r === rows.length - 1
                )
                    return;

                line
                    .split('\t')
                    .forEach(
                        (v,c) => {

                            const rr =
                                sr + r;

                            const cc =
                                sc + c;

                            if(
                                tbody.rows[rr]
                                    ?.cells[cc] &&
                                cc !== 0
                            ){

                                setCellValue(
                                    rr,
                                    cc,
                                    cleanText(v)
                                );
                            }
                        }
                    );
            }
        );

        refresh();
    }
);


document.addEventListener(
    'keydown',
    e => {

        if(
            (e.ctrlKey || e.metaKey) &&
            e.key.toLowerCase() === 's'
        ){

            e.preventDefault();

            if(selectedExcelCell?.contentEditable === 'true'){
                excelFinishEdit(selectedExcelCell);
            }

            saveBrowserDraft();
        }
    }
);


function highlightMergeRange(a,b){

    clearMergeHighlight();

    const s = {
        r:a.parentElement.rowIndex - 2,
        c:a.cellIndex
    };

    const e = {
        r:b.parentElement.rowIndex - 2,
        c:b.cellIndex
    };

    const minR =
        Math.min(s.r,e.r);

    const maxR =
        Math.max(s.r,e.r);

    const minC =
        Math.min(s.c,e.c);

    const maxC =
        Math.max(s.c,e.c);

    const tbody =
        document.querySelector(
            '#planningTable tbody'
        );

    for(
        let r = minR;
        r <= maxR;
        r++
    ){

        for(
            let c = minC;
            c <= maxC;
            c++
        ){

            tbody.rows[r]
                ?.cells[c]
                ?.classList.add(
                    'excel-range-selected'
                );
        }
    }

    a.classList.add(
        'excel-merge-start'
    );
}


function clearMergeHighlight(){

    document
        .querySelectorAll(
            '.excel-range-selected,' +
            '.excel-merge-start'
        )
        .forEach(
            x =>
                x.classList.remove(
                    'excel-range-selected',
                    'excel-merge-start'
                )
        );
}


function clearMergeSelection(){

    mergeStartCell = null;

    mergeEndCell = null;

    clearMergeHighlight();

    updateMergeButtons();
}


function getCellCoordinates(td){

    return td
        ? {
            row:
                td.parentElement.rowIndex - 2,
            col:
                td.cellIndex
        }
        : null;
}


function updateMergeButtons(){

    const m =
        document.getElementById(
            'mergeBtn'
        );

    const u =
        document.getElementById(
            'unmergeBtn'
        );

    if(m){

        m.style.display =
            window.IS_ADMIN &&
            excelMode
                ? 'inline-flex'
                : 'none';

        m.disabled =
            !mergeStartCell ||
            !mergeEndCell;
    }

    if(u){

        u.style.display =
            window.IS_ADMIN &&
            excelMode
                ? 'inline-flex'
                : 'none';
    }
}


function columnLetterToNumber(letter){

    let n = 0;

    for(
        const char of String(letter)
            .toUpperCase()
    ){

        n =
            n * 26 +
            (
                char.charCodeAt(0) -
                64
            );
    }

    return n;
}





function mergeSelectedCells(){

    if(
        !requireAdmin() ||
        !excelMode ||
        locked ||
        !mergeStartCell ||
        !mergeEndCell
    ){

        return alert(
            'Sélectionne une première cellule puis fais Shift + clic sur la dernière.'
        );
    }

    const s =
        getCellCoordinates(
            mergeStartCell
        );

    const e =
        getCellCoordinates(
            mergeEndCell
        );

    if(!s || !e)
        return alert(
            'Sélection invalide.'
        );

    if(
        Math.min(
            s.col,
            e.col
        ) === 0
    ){

        return alert(
            'La colonne Nom ne peut pas être fusionnée.'
        );
    }

    const minRow =
        Math.min(s.row,e.row);

    const maxRow =
        Math.max(s.row,e.row);

    const minCol =
        Math.min(s.col,e.col);

    const maxCol =
        Math.max(s.col,e.col);

    const table =
        document.getElementById(
            'planningTable'
        );

    const firstRow =
        table.tBodies[0]
            .rows[minRow];

    const lastRow =
        table.tBodies[0]
            .rows[maxRow];

    const a =
        firstRow?.cells[minCol];

    const b =
        lastRow?.cells[maxCol];

    if(!a || !b)
        return alert(
            'Zone de fusion invalide.'
        );

    const er1 =
        +a.dataset.excelRow;

    const ec1 =
        +a.dataset.excelCol;

    const er2 =
        +b.dataset.excelRow;

    const ec2 =
        +b.dataset.excelCol;

    if(
        !er1 ||
        !ec1 ||
        !er2 ||
        !ec2
    )
        return alert(
            'Impossible de déterminer les coordonnées Excel.'
        );

    for(
        let r = er1;
        r <= er2;
        r++
    ){

        for(
            let c = ec1;
            c <= ec2;
            c++
        ){

            const cell =
                activeWorksheet.getCell(
                    r,c
                );

            if(cell.isMerged){

                clearMergeSelection();

                return alert(
                    'Impossible : une partie de la sélection est déjà fusionnée.'
                );
            }
        }
    }

    try{

        const cell =
            activeWorksheet.getCell(
                er1,
                ec1
            );

        const value =
            excelCellText(cell);

        activeWorksheet.mergeCells(
            er1,
            ec1,
            er2,
            ec2
        );

        activeWorksheet.getCell(
            er1,
            ec1
        ).value =
            value || null;

        clearMergeSelection();

        renderWorkbook();
        updateMonthlyStats();

    }catch(err){

        console.error(err);

        alert(
            'Impossible de fusionner : ' +
            (err?.message || err)
        );
    }
}


function unmergeSelectedCell(){

    if(
        !requireAdmin() ||
        !excelMode ||
        locked ||
        !selectedExcelCell
    ){

        return alert(
            'Sélectionne une cellule appartenant à une fusion.'
        );
    }

    const er =
        +selectedExcelCell.dataset.excelRow;

    const ec =
        +selectedExcelCell.dataset.excelCol;

    if(!er || !ec)
        return alert(
            'Cellule invalide.'
        );

    try{

        const cell =
            activeWorksheet.getCell(
                er,
                ec
            );

        if(!cell.isMerged)
            return alert(
                'Cette cellule ne fait pas partie d’une fusion.'
            );

        let foundRange = null;

        for(
            const range of
                activeWorksheet.model.merges || []
        ){

            const match =
                String(range).match(
                    /^([A-Z]+)(\d+):([A-Z]+)(\d+)$/i
                );

            if(!match)
                continue;

            const r1 =
                Number(match[2]);

            const c1 =
                columnLetterToNumber(
                    match[1]
                );

            const r2 =
                Number(match[4]);

            const c2 =
                columnLetterToNumber(
                    match[3]
                );

            if(
                er >= r1 &&
                er <= r2 &&
                ec >= c1 &&
                ec <= c2
            ){

                foundRange = {
                    startRow:r1,
                    startCol:c1,
                    endRow:r2,
                    endCol:c2
                };

                break;
            }
        }

        if(!foundRange)
            return alert(
                'Fusion introuvable.'
            );

        activeWorksheet.unMergeCells(
            foundRange.startRow,
            foundRange.startCol,
            foundRange.endRow,
            foundRange.endCol
        );

        clearMergeSelection();

        selectedExcelCell = null;

        renderWorkbook();

    }catch(err){

        console.error(err);

        alert(
            'Impossible de séparer cette fusion : ' +
            (err?.message || err)
        );
    }
}


function getCellRaw(rowIndex, colIndex){
    const td = cellAt(rowIndex, colIndex);
    return td ? cleanText(td.textContent) : '';
}

function canAssign(rowIndex, colIndex){
    const td = cellAt(rowIndex, colIndex);
    const ec = excelCellForUi(rowIndex, colIndex);
    return !!td && !rowIsNeutralized(rowIndex) &&
        !cellIsExcelUnavailable(ec) && !getCellRaw(rowIndex, colIndex);
}

function getDayKey(date){
    return date.getDay();
}

function getPlanningReferenceWorksheet(target){
    if(!state.workbook || !target) return null;

    // PRIORITÉ ABSOLUE : la 2e feuille du classeur est le modèle historique
    // demandé pour l'automatisation. On ne choisit plus une autre feuille
    // simplement parce qu'elle contient davantage de dates.
    const sheet2 = state.workbook.worksheets[1] || null;
    if(sheet2 && sheet2 !== target) return sheet2;

    // Si l'utilisateur se trouve sur la feuille 2, on conserve quand même
    // la feuille 2 comme référence et l'appelant doit automatiser la feuille 1.
    if(sheet2) return sheet2;

    // Secours pour les classeurs ne contenant qu'une seule feuille.
    const sheets = state.workbook.worksheets.filter(ws => ws !== target);
    const named = sheets.find(ws =>
        /feuil\s*2|septembre|\bsep\b/i.test(ws.name)
    );
    if(named) return named;

    return sheets
        .map(ws => ({ws, dates:detectPlanningDateColumns(ws)}))
        .filter(item => item.dates.length)
        .sort((a,b) => b.dates[0].date - a.dates[0].date)[0]?.ws || null;
}

function findPersonRow(ws, name){
    if(!ws) return null;
    const wanted = normalizePersonName(name);
    for(let row = 2; row <= ws.rowCount; row++){
        if(normalizePersonName(cellText(ws.getCell(row, 1))) === wanted)
            return row;
    }
    return null;
}

function detectFixedRules(people, referenceWs = null, referenceDates = []){
    const rules = new Map();

    const dateDiffDays = (a,b) =>
        Math.round((a.getTime() - b.getTime()) / 86400000);

    const detectCadence = (arr, preferredCadence = null) => {
        if(!arr.length) return null;
        if(arr.length === 1) return preferredCadence;

        const sorted = [...arr].sort((a,b) => a-b);
        const diffs = [];

        for(let i=1; i<sorted.length; i++){
            const d = Math.abs(dateDiffDays(sorted[i], sorted[i-1]));
            if(d === 7 || d === 14) diffs.push(d);
        }

        if(!diffs.length) return preferredCadence;

        const seven = diffs.filter(d => d === 7).length;
        const fourteen = diffs.filter(d => d === 14).length;
        return seven >= fourteen ? 7 : 14;
    };

    people.forEach(p => {
        const suiviDays = new Set();
        const tltDates = [];
        const rttDates = [];
        const missionPrefs = {
            ap: new Map(),
            ap2: new Map(),
            urg: new Map(),
            renf: new Map()
        };

        const inspect = (item, row, source) => {
            const value = source === activeWorksheet
                ? getCellRaw(row, item.col)
                : clean(cellText(source.getCell(row, item.col)));
            const type = typeOf(value);

            if(type === 'suivi') suiviDays.add(getDayKey(item.date));
            if(type === 'tlt') tltDates.push(item.date);
            if(type === 'rtt') rttDates.push(item.date);

            if(missionPrefs[type]){
                const parity = getWeekParity(item.date);
                const key = `${getDayKey(item.date)}-${parity}`;
                missionPrefs[type].set(
                    key,
                    (missionPrefs[type].get(key) || 0) + 1
                );
            }
        };

        dates.forEach(item => inspect(item, p.row, activeWorksheet));

        const referenceRow = findPersonRow(referenceWs, p.name);
        if(referenceWs && referenceRow){
            referenceDates.forEach(item => inspect(item, referenceRow, referenceWs));
        }

        const suiviDay = suiviDays.size === 1
            ? [...suiviDays][0]
            : null;

        rules.set(p.row, {
            suiviDay,
            // TLT = tous les 15 jours.
            tltCadence: detectCadence(tltDates, 14),
            // RTT = chaque semaine OU tous les 15 jours.
            rttCadence: detectCadence(rttDates, null),
            tltDates,
            rttDates,
            missionPrefs
        });
    });

    return rules;
}

function countPersonType(rowIndex, type){
    const mainRow = Number(rowIndex);
    if(!mainRow || !activeWorksheet) return 0;

    const afternoonRow = getAfternoonRow(mainRow);
    const rows = [mainRow, afternoonRow].filter(Boolean);
    const dateColumns = detectPlanningDateColumns(activeWorksheet);
    const countedDays = new Set();

    // IMPORTANT : une mission est comptée une seule fois par JOUR.
    // Ainsi RENF en matin + RENF en après-midi = 1 RENF, jamais 2.
    dateColumns.forEach(item => {
        const hasMission = rows.some(row => {
            const value = excelCellText(
                activeWorksheet.getCell(row, item.col)
            );
            return countTypeInCell(value, type) > 0;
        });

        if(hasMission){
            countedDays.add(item.dateKey);
        }
    });

    return countedDays.size;
}

function countDailyMissionForPerson(row, col, type){
    if(!activeWorksheet || !row || !col) return 0;

    const rows = [Number(row), getAfternoonRow(Number(row))].filter(Boolean);

    return rows.some(rowNumber => {
        const value = excelCellText(
            activeWorksheet.getCell(rowNumber, col)
        );
        return countTypeInCell(value, type) > 0;
    }) ? 1 : 0;
}

/* =========================================================
   MOTEUR DE REPARTITION EQUITABLE
   ---------------------------------------------------------
   Priorites :
   1. Ne jamais ecraser une saisie Excel existante.
   2. Respecter absences/conges, formations, pas dispo, autre.
   3. Appliquer Perm suivi / TLT / RTT connus dans le fichier.
   4. AP matin + AP apres-midi (sauf mardi apres-midi).
   5. Une seule Urg. et un seul Renf. par jour.
   6. Ne jamais mettre AP/AP2 sur Perm suivi.
   7. Lisser chaque type ET la charge globale sur le mois.
   8. Verifier le demi-effectif de 6 chaque jour.
   ========================================================= */

function missionCount(row, type){
    return countPersonType(row, type);
}

function isUnavailableForPlanning(row, col){
    const td = cellAt(row, col);
    const ec = excelCellForUi(row, col);
    if(!td || rowIsNeutralized(row)) return true;
    if(cellIsExcelUnavailable(ec)) return true;

    const value = getCellRaw(row, col);
    const type = typeOf(value);

    return [
        'absence', 'formation', 'pasdispo', 'autre',
        'tlt', 'rtt', 'teletravail', 'suivi'
    ].includes(type);
}

function dayPresenceCount(col, people){
    let count = 0;

    people.forEach(p => {
        if(rowIsNeutralized(p.row)) return;

        const value = getCellRaw(p.row, col);
        const ec = excelCellForUi(p.row, col);

        // Jaune = absence/congé ; orange = formation.
        // Les deux ne comptent pas dans le demi-effectif.
        if(cellIsExcelUnavailable(ec) && !value) return;

        const type = typeOf(value);

        if([
            'absence',
            'formation',
            'pasdispo',
            'autre',
            'tlt',
            'rtt',
            'teletravail'
        ].includes(type)) return;

        // Une cellule vide ou une activité de travail compte comme présence.
        count++;
    });

    return count;
}

function getWeekParity(date){
    const d = new Date(date.getFullYear(), date.getMonth(), date.getDate());
    const jan1 = new Date(d.getFullYear(), 0, 1);
    const dayOfYear = Math.floor((d - jan1) / 86400000) + 1;
    const week = Math.ceil((dayOfYear + jan1.getDay()) / 7);
    return week % 2 === 0 ? 'paire' : 'impaire';
}

function buildPlanningLoads(people){
    const result = new Map();

    people.forEach(p => {
        const afternoonRow = getAfternoonRow(p.row);
        let am = 0;
        let pm = 0;
        let variableTotal = 0;

        for(const item of dates){
            const morningValue = getCellRaw(p.row, item.col);
            const afternoonValue = afternoonRow
                ? getCellRaw(afternoonRow, item.col)
                : '';

            const morningType = typeOf(morningValue);
            const afternoonType = typeOf(afternoonValue);

            const morningMission =
                ['ap','ap2','urg','renf'].includes(morningType);
            const afternoonMission =
                ['ap','ap2','urg','renf'].includes(afternoonType);

            if(morningMission) am++;
            if(afternoonMission) pm++;

            // Une seule mission variable par personne et par jour.
            if(morningMission || afternoonMission){
                variableTotal++;
            }
        }

        result.set(p.row, {
            total: monthlyLoad(p.row),
            ap: missionCount(p.row, 'ap'),
            ap2: missionCount(p.row, 'ap2'),
            urg: missionCount(p.row, 'urg'),
            renf: missionCount(p.row, 'renf'),
            am,
            pm,
            variableTotal
        });
    });

    return result;
}


function canReceiveVariableMission(row, col, type, assignedToday, personRow = row){
    if(!canAssign(row, col)) return false;
    if(isUnavailableForPlanning(row, col)) return false;

    // AP/AP2 interdits le jour du Perm suivi.
    if((type === 'ap' || type === 'ap2') &&
       typeOf(getCellRaw(row, col)) === 'suivi'){
        return false;
    }

    // Une seule mission variable par personne et par jour.
    const set = assignedToday.get(col);
    if(set && set.has(personRow)) return false;

    const afternoonRow = getAfternoonRow(personRow);
    const otherRows = [personRow, afternoonRow]
        .filter(Boolean)
        .filter(personRowValue => personRowValue !== row);
    if(otherRows.some(personRowValue =>
        ['ap','ap2','urg','renf'].includes(
            typeOf(getCellRaw(personRowValue, col))
        )
    )) return false;

    return true;
}

function candidateScore(person, item, type, loads, rules, assignedToday){
    const row = person.row;

    if(!canReceiveVariableMission(row, item.col, type, assignedToday)){
        return Infinity;
    }

    const l = loads.get(row) || {
        total:0, ap:0, ap2:0, urg:0, renf:0
    };

    const rule = rules.get(row);
    const typeLoad = Number(l[type] || 0);
    const totalLoad = Number(l.total || 0);

    // Equilibrage mensuel : la charge globale reste prioritaire.
    let score = totalLoad * 100 + typeLoad * 55;

    // Feuil2 sert de référence, mais on ne recopie PAS aveuglément
    // les mêmes jours : la référence reste une préférence légère.
    // Cela permet au planning de varier d'un mois à l'autre.
    if(rule?.missionPrefs?.[type]){
        const key = `${getDayKey(item.date)}-${getWeekParity(item.date)}`;
        const pref = rule.missionPrefs[type].get(key) || 0;
        score += Math.min(pref, 3) * 8;
    }

    // Diversification des jours : si cette personne a déjà reçu
    // la même mission un jour de semaine donné dans le mois courant,
    // on la pénalise afin d'éviter les répétitions systématiques.
    let sameWeekday = 0;
    let recent = 0;
    for(const d of dates){
        if(d.date >= item.date) break;
        const personRows = [row, getAfternoonRow(row)].filter(Boolean);
        for(const personRow of personRows){
            const v = planningCellValue(activeWorksheet, personRow, d.col);
            const t = typeOf(v);
            if(!['ap','ap2','urg','renf'].includes(t)) continue;
            if(d.weekday === item.weekday) sameWeekday++;
            const delta = Math.round((item.date - d.date) / 86400000);
            if(delta <= 3) recent++;
        }
    }
    score += sameWeekday * 45;
    score += recent * 20;

    // Pour Urg./Renf., favoriser une personne dont la demi-journée
    // la moins chargée est disponible. Cela évite de remplir tout le matin.
    if(type === 'urg' || type === 'renf'){
        const load = loads.get(row) || {am:0, pm:0};
        score += Math.min(Number(load.am || 0), Number(load.pm || 0)) * 8;
        score += Math.abs(Number(load.am || 0) - Number(load.pm || 0)) * 18;
    }

    // Rotation mensuelle : à charge égale, le départ change selon
    // le mois et le type de mission. On évite ainsi que la même ASS
    // récupère toujours les mêmes jours d'un mois sur l'autre.
    const month = item.date.getMonth() + 1;
    const year = item.date.getFullYear();
    const typeSeed = String(type).split('').reduce((a,ch) => a + ch.charCodeAt(0), 0);
    const rotation = ((row * 17 + month * 31 + year * 7 + typeSeed * 13) % 997) / 1000;
    score += rotation;

    // Une activité fixe dans la même journée augmente légèrement la charge.
    const existing = [row, getAfternoonRow(row)]
        .filter(Boolean)
        .some(personRow => Boolean(getCellRaw(personRow, item.col)));
    if(existing) score += 35;

    return score;
}

/* ------------------------------------------------------------
   LIGNE APRÈS-MIDI D’UNE ASSISTANTE
   ------------------------------------------------------------
   Dans le fichier Excel, une personne peut occuper deux lignes :
   - ligne de la personne = MATIN
   - ligne juste dessous avec colonne A vide = APRÈS-MIDI

   On garde cette structure intacte. AP va sur la première ligne,
   AP2 va sur la seconde.
   ------------------------------------------------------------ */
function getAfternoonRow(mainRow){
    if(!activeWorksheet || !mainRow) return null;

    const next = Number(mainRow) + 1;
    if(next > activeWorksheet.rowCount) return null;

    const nameBelow = cleanText(
        excelCellText(activeWorksheet.getCell(next, 1))
    );

    // Si une autre personne commence immédiatement après, il n’y a pas
    // de ligne après-midi pour la personne courante.
    if(nameBelow) return null;

    return next;
}

function assignmentRowForType(mainRow, type, item = null, loads = null){
    const afternoonRow = getAfternoonRow(mainRow);

    // AP matin = toujours matin.
    if(type === 'ap') return mainRow;

    // AP2 = toujours après-midi. S'il n'existe pas de ligne PM,
    // on refuse l'affectation plutôt que de la mettre le matin.
    if(type === 'ap2') return afternoonRow;

    // Urgence / Renfort : on répartit entre matin et après-midi.
    // On choisit la demi-journée la moins chargée pour cette personne.
    if((type === 'urg' || type === 'renf') && afternoonRow){
        const load = loads?.get(mainRow) || {am:0, pm:0};
        const am = Number(load.am || 0);
        const pm = Number(load.pm || 0);

        if(pm < am) return afternoonRow;
        if(am < pm) return mainRow;

        // En cas d'égalité, on alterne selon le jour pour éviter
        // que toutes les nouvelles affectations commencent le matin.
        if(item?.date){
            const dayIndex = Math.floor(item.date.getTime() / 86400000);
            return Math.abs(mainRow + dayIndex) % 2 === 0
                ? afternoonRow
                : mainRow;
        }
    }

    return mainRow;
}

function hasAssignmentOnRow(row, col, type){
    const value = getCellRaw(row, col);
    return typeOf(value) === type;
}

function assignBalanced(people, item, type, label, loads, assignedToday, rules){
    const candidates = people
        .filter(p => !rowIsNeutralized(p.row))
        .map(p => ({
            person: p,
            targetRow: assignmentRowForType(p.row, type, item, loads)
        }))
        .filter(({person, targetRow}) => {
            if(!targetRow) return false;
            if(type === 'ap2' && targetRow === person.row) return false;

            // Une seule mission sur une même demi-journée.
            if(!canReceiveVariableMission(
                targetRow,
                item.col,
                type,
                assignedToday,
                person.row
            )) return false;

            return true;
        })
        .sort((a,b) => {
            const sa = candidateScore(
                a.person, item, type, loads, rules, assignedToday
            );
            const sb = candidateScore(
                b.person, item, type, loads, rules, assignedToday
            );

            if(sa !== sb) return sa - sb;

            const la = loads.get(a.person.row) || {am:0,pm:0};
            const lb = loads.get(b.person.row) || {am:0,pm:0};
            const halfA = a.targetRow === a.person.row ? Number(la.am || 0) : Number(la.pm || 0);
            const halfB = b.targetRow === b.person.row ? Number(lb.am || 0) : Number(lb.pm || 0);
            return halfA - halfB;
        });

    if(!candidates.length) return null;

    const chosen = candidates[0].person;
    const targetRow = candidates[0].targetRow;

    if(!setCellValue(
        targetRow,
        item.col,
        label,
        type,
        true
    )){
        return null;
    }

    const l = loads.get(chosen.row) || {
        total:0, ap:0, ap2:0, urg:0, renf:0, am:0, pm:0, variableTotal:0
    };a

    l.total++;
    l[type]++;
    l.variableTotal = Number(l.variableTotal || 0) + 1;
    if(targetRow === chosen.row) l.am = Number(l.am || 0) + 1;
    else l.pm = Number(l.pm || 0) + 1;
    loads.set(chosen.row, l);

    if(!assignedToday.has(item.col)){
        assignedToday.set(item.col, new Set());
    }

    // Une seule mission variable par personne et par jour, même si
    // la personne possède une ligne matin et une ligne après-midi.
    assignedToday.get(item.col).add(chosen.row);

    return chosen;
}

function applyFixedRules(people, rules){
    let changed = 0;

    dates.forEach(item => {
        people.forEach(p => {
            if(!canAssign(p.row, item.col)) return;

            const rule = rules.get(p.row);
            if(!rule) return;

            let type = '';
            let label = '';

            // 1. Perm suivi : même jour chaque semaine.
            if(
                rule.suiviDay !== null &&
                getDayKey(item.date) === rule.suiviDay
            ){
                type = 'suivi';
                label = 'Perm suivi';
            }
            else {
                const matchesCadence = (knownDates, cadence) => {
                    if(!cadence || !knownDates.length) return false;

                    return knownDates.some(d =>
                        Math.abs(
                            Math.round((item.date - d) / 86400000)
                        ) % cadence === 0
                    );
                };

                // 2. TLT : tous les 15 jours.
                if(matchesCadence(rule.tltDates, rule.tltCadence)){
                    type = 'tlt';
                    label = 'TLT';
                }
                // 3. RTT : 7 ou 14 jours selon ce qui a été appris.
                else if(matchesCadence(rule.rttDates, rule.rttCadence)){
                    type = 'rtt';
                    label = 'RTT';
                }
            }

            if(type){
                setCellValue(
                    p.row,
                    item.col,
                    label,
                    type
                );
                changed++;
            }
        });
    });

    return changed;
}

function getDayAvailability(item, people){
    return people.filter(p =>
        canAssign(p.row, item.col) &&
        !isUnavailableForPlanning(p.row, item.col)
    ).length;
}

function checkHalfStaff(people){
    const lowDays = [];

    dates.forEach(item => {
        const present = dayPresenceCount(item.col, people);

        if(present < DEMI_EFFECTIF){
            lowDays.push({
                date:item.date,
                present,
                required:DEMI_EFFECTIF
            });
        }
    });

    return lowDays;
}

function showHalfStaffAlert(lowDays){
    const box = document.getElementById('alerts');
    if(!box) return;

    if(!lowDays.length){
        box.innerHTML = `
            <div class="alert success">
                ✓ Demi-effectif respecté : au moins ${DEMI_EFFECTIF} ASS présentes chaque jour.
            </div>`;
        return;
    }

    const details = lowDays.map(d =>
        `${formatDateShort(d.date)} : ${d.present}/${d.required}`
    ).join(' · ');

    box.innerHTML = `
        <div class="alert danger">
            ⚠️ Demi-effectif non atteint : ${details}
        </div>`;
}

function removeLiteralZeroOneFromPlanning(){
    if(!activeWorksheet || !dates.length) return 0;

    let removed = 0;

    // On ne touche qu'aux cellules des colonnes de dates.
    // Les formules (totaux, COUNTIF, etc.) sont conservées.
    for(let row = 1; row <= activeWorksheet.rowCount; row++){
        for(const item of dates){
            const cell = activeWorksheet.getCell(row, item.col);
            if(!cell || cell.value == null) continue;

            const value = cell.value;

            if(
                value &&
                typeof value === 'object' &&
                value.formula !== undefined
            ){
                continue;
            }

            const raw = cleanText(excelCellText(cell));

            if(raw === '0' || raw === '1'){
                cell.value = null;
                removed++;
            }
        }
    }

    if(removed) state.dirty = true;
    return removed;
}

function autoFill(silent = false){
    if(!requireAdmin() || locked) return;

    // Sécurité : la feuille 2 ne doit jamais être modifiée par
    // l'automatisation. Le bouton Automatiser bascule vers la feuille 1
    // lorsqu'on lance l'action depuis le modèle.
    if(isSecondWorksheet(activeWorksheet)){
        const target = (state.workbook?.worksheets?.[0]) || null;
        if(!target){
            notice('⚠️ Impossible de trouver la feuille de planning à automatiser.', 'error');
            return;
        }
        state.worksheet = target;
        activeWorksheet = target;
        dates = detectPlanningDateColumns(target);
        renderWorkbook();
    }

    if(!dates.length) return alert('Aucune date détectée.');

    // IMPORTANT : on conserve les deux lignes du fichier Excel.
    // Pour une assistante, la ligne principale est le MATIN et la ligne
    // immédiatement suivante (si elle est vide en colonne A) est l’APRÈS-MIDI.
    // On ne consolide donc JAMAIS les deux lignes pendant l’automatisation.
    const people = getAutomationPeople(
        getVisiblePeople()
    ).filter(p => !rowIsNeutralized(p.row));

    if(!people.length){
        return alert('Aucune personne trouvée.');
    }

    // Les saisies existantes sont toujours prioritaires.
    // Feuil2 sert de modèle historique : on apprend les jours fixes,
    // cadences et préférences, puis on les reporte sur le mois courant.
    const referenceWs = getPlanningReferenceWorksheet(activeWorksheet);
    const referenceDates = referenceWs
        ? detectPlanningDateColumns(referenceWs)
        : [];
    const rules = detectFixedRules(people, referenceWs, referenceDates);
    const loads = buildPlanningLoads(people);
    const assignedToday = new Map();

    let changed = 0;
    let skipped = 0;

    automationMode = true;

    try {
        // -----------------------------------------------------
        // MISSIONS VARIABLES
        // -----------------------------------------------------
        // Les journées les plus contraintes passent en premier.
        const orderedDates = [...dates].sort((a,b) =>
            getDayAvailability(a, people) -
            getDayAvailability(b, people)
        );

        orderedDates.forEach(item => {
            const missions = [
                ['ap', 'AP matin'],
                ...(item.date.getDay() !== 2
                    ? [['ap2', 'AP après-midi']]
                    : []),
                ['urg', 'Urg.'],
                ['renf', 'Renf.']
            ];

            missions.forEach(([type,label]) => {
                if(assignBalanced(
                    people,
                    item,
                    type,
                    label,
                    loads,
                    assignedToday,
                    rules
                )){
                    changed++;
                }else{
                    skipped++;
                }
            });
        });
    }
    finally {
        automationMode = false;
    }

    currentDay = Math.min(
        currentDay,
        Math.max(0, dates.length - 1)
    );

    refresh();
    updateMonthlyStats();

    const lowDays = checkHalfStaff(people);
    showHalfStaffAlert(lowDays);

    const monthlyTotals = people.reduce((totals, person) => {
        const stats = getMonthlyStatsForRow(person.row);
        totals.urg += stats.urg;
        totals.renf += stats.renf;
        return totals;
    }, {urg:0, renf:0});

    const summary = [
        '✓ Automatisation terminée.',
        '',
        `${changed} attribution(s) effectuée(s).`,
        `Renforts dans le mois : ${monthlyTotals.renf}.`,
        `Urgences dans le mois : ${monthlyTotals.urg}.`,
        skipped
            ? `${skipped} attribution(s) impossible(s) faute de disponibilité.`
            : 'Toutes les missions variables ont été réparties.',
        ''
    ];

    if(lowDays.length){
        summary.push(
            '⚠️ DEMI-EFFECTIF NON ATTEINT :',
            ...lowDays.map(d =>
                `${formatDateShort(d.date)} (${d.present}/${d.required})`
            )
        );
    }else{
        summary.push(
            `✓ Demi-effectif de ${DEMI_EFFECTIF} respecté sur toutes les journées.`
        );
    }

    if(!silent)
        alert(summary.join('\n'));

    scheduleLocalSave();
}

function normalizePersonName(name){
    return cleanText(name || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/['’`\-]/g, ' ')
        .replace(/\s+/g, ' ')
        .trim()
        .toLowerCase();
}

function checkDuplicateNames(showAlert = false){
    if(!activeWorksheet) return [];

    const seen = new Map();
    const duplicates = [];

    activeWorksheet.eachRow((row, rowNumber) => {
        if(rowNumber <= 2) return;
        const value = excelCellText(row.getCell(1));
        const key = normalizePersonName(value);
        if(!key) return;
        if(seen.has(key)) duplicates.push({name:value, firstRow:seen.get(key), duplicateRow:rowNumber});
        else seen.set(key, rowNumber);
    });

    document.querySelectorAll('#planningTable tbody tr').forEach(tr => {
        tr.classList.remove('duplicate-person-row');
        const cell = tr.cells[0];
        if(cell){ cell.classList.remove('duplicate-person-cell'); cell.removeAttribute('title'); }
    });

    if(duplicates.length){
        const duplicateRows = new Set();
        duplicates.forEach(d => { duplicateRows.add(d.firstRow); duplicateRows.add(d.duplicateRow); });
        document.querySelectorAll('#planningTable tbody tr').forEach(tr => {
            const excelRow = Number(tr.dataset.excelRow);
            if(duplicateRows.has(excelRow)){
                tr.classList.add('duplicate-person-row');
                tr.cells[0]?.classList.add('duplicate-person-cell');
                if(tr.cells[0]) tr.cells[0].title = 'Prénom/nom en double dans cette feuille';
            }
        });
    }

    if(showAlert){
        alert(duplicates.length
            ? '⚠️ Doublons détectés :\n\n' + duplicates.map(d => `${d.name} — lignes ${d.firstRow} et ${d.duplicateRow}`).join('\n')
            : '✓ Aucun doublon détecté dans cette feuille.');
    }
    return duplicates;
}

function getAutomationPeople(people){
    const groups = new Map();

    people.forEach(person => {
        const key = normalizePersonName(person.name);
        if(!key) return;
        if(!groups.has(key)) groups.set(key, []);
        groups.get(key).push(person);
    });

    const duplicateRows = new Set();
    groups.forEach(group => {
        if(group.length > 1){
            group.forEach(person => duplicateRows.add(person.row));
        }
    });

    return people.filter(person => !duplicateRows.has(person.row));
}

function consolidateDuplicatePeople(showAlert = true, askConfirmation = true){
    if(!requireAdmin() || locked || !activeWorksheet) return 0;

    const groups = new Map();

    for(let rowNumber = 3; rowNumber <= activeWorksheet.rowCount; rowNumber++){
        const name = excelCellText(activeWorksheet.getCell(rowNumber, 1));
        const key = normalizePersonName(name);
        if(!key) continue;

        if(!groups.has(key)) groups.set(key, []);
        groups.get(key).push(rowNumber);
    }

    const duplicateGroups = [...groups.values()]
        .filter(rows => rows.length > 1)
        .sort((a,b) => b[0] - a[0]);

    if(!duplicateGroups.length){
        if(showAlert) alert('Aucun doublon à consolider.');
        return 0;
    }

    const confirmed = !askConfirmation || confirm(
        `${duplicateGroups.length} personne(s) ont une ligne matin et une ligne après-midi.\n\n` +
        'Les deux lignes seront regroupées sur une seule ligne : chaque case contiendra « matin / après-midi » quand les deux sont renseignés. La deuxième ligne sera supprimée. Continuer ?'
    );
    if(!confirmed) return 0;

    let removed = 0;

    duplicateGroups.forEach(rows => {
        const mainRow = rows[0];

        // La première ligne est le MATIN, la deuxième l’APRÈS-MIDI.
        // S'il existe plus de deux lignes, on conserve l'ordre des lignes.
        for(let column = 2; column <= activeWorksheet.columnCount; column++){
            const values = rows
                .map(rowNumber => cleanText(excelCellText(activeWorksheet.getCell(rowNumber, column))))
                .filter(Boolean);

            if(!values.length){
                activeWorksheet.getCell(mainRow, column).value = null;
                continue;
            }

            // Pour une paire matin/après-midi, on garde volontairement deux
            // valeurs identiques : « AP / AP » signifie bien AP matin + AP après-midi.
            // Les répétitions exactes ne sont supprimées que pour les groupes > 2.
            let combined;
            if(rows.length === 2){
                combined = values.length === 2
                    ? values.join(' / ')
                    : values[0];
            }else{
                combined = [...new Set(values)].join(' / ');
            }

            activeWorksheet.getCell(mainRow, column).value = combined;
        }

        // Un seul nom dans la colonne A : on garde la première ligne.
        activeWorksheet.getCell(mainRow, 1).value =
            excelCellText(activeWorksheet.getCell(mainRow, 1));

        rows.slice(1).reverse().forEach(rowNumber => {
            activeWorksheet.spliceRows(rowNumber, 1);
            removed++;
        });
    });

    neutralized.clear();
    automatedCells.clear();
    renderWorkbook();
    updateMonthlyStats();
    scheduleLocalSave();

    if(showAlert){
        alert(
            `✓ ${removed} ligne(s) doublon(s) supprimée(s).\n\n` +
            'Chaque assistante est maintenant sur une seule ligne, avec matin / après-midi dans la même case.'
        );
    }

    return removed;
}

function autoConsolidateDuplicatePeople(){
    if(!window.IS_ADMIN || locked || !activeWorksheet) return 0;

    return consolidateDuplicatePeople(false, false);
}

function shiftRowTrackingAfterInsert(insertRow){
    const shiftedNeutralized = new Set();
    neutralized.forEach(value => {
        const row = Number(value);
        shiftedNeutralized.add(row >= insertRow ? row + 1 : row);
    });
    neutralized = shiftedNeutralized;

    const shiftedAutomated = new Set();
    automatedCells.forEach(key => {
        const match = String(key).match(/^(\d+):(\d+)$/);
        if(!match){
            shiftedAutomated.add(key);
            return;
        }
        const row = Number(match[1]);
        const col = Number(match[2]);
        shiftedAutomated.add(`${row >= insertRow ? row + 1 : row}:${col}`);
    });
    automatedCells.clear();
    shiftedAutomated.forEach(key => automatedCells.add(key));
}

function addPerson(){
    if(!requireAdmin() || locked || !activeWorksheet) return;

    const name = cleanText(prompt('Nom de la nouvelle personne :'));
    if(!name) return;

    const wanted = normalizePersonName(name);
    const duplicate = activeWorksheet.getColumn(1).values.some((value, index) => {
        if(index <= 2 || value === null || value === undefined) return false;
        return normalizePersonName(String(value)) === wanted;
    });

    if(duplicate){
        notice(`⚠️ ${name} existe déjà dans cette feuille.`, 'error');
        return;
    }

    // Les personnes sont stockées à partir de la ligne 3.
    // On insère la nouvelle personne avant la première personne
    // dont le nom vient après le sien, sans toucher aux lignes d'en-tête.
    let insertRow = activeWorksheet.rowCount + 1;
    for(let r = 3; r <= activeWorksheet.rowCount; r++){
        const existingName = cleanText(
            excelCellText(activeWorksheet.getCell(r, 1))
        );
        if(!existingName) continue; // ligne après-midi éventuelle

        if(normalizePersonName(existingName).localeCompare(wanted, 'fr', {
            sensitivity: 'base'
        }) > 0){
            insertRow = r;
            break;
        }
    }

    const values = new Array(activeWorksheet.columnCount).fill(null);
    activeWorksheet.spliceRows(insertRow, 0, values);

    // Conserver le même format que les lignes voisines.
    const newRow = activeWorksheet.getRow(insertRow);
    const styleSourceRow =
        activeWorksheet.getRow(insertRow + 1).number <= activeWorksheet.rowCount
            ? activeWorksheet.getRow(insertRow + 1)
            : activeWorksheet.getRow(Math.max(3, insertRow - 1));

    for(let c = 1; c <= activeWorksheet.columnCount; c++){
        const src = styleSourceRow?.getCell(c);
        const dst = newRow.getCell(c);
        if(src?.style){
            dst.style = JSON.parse(JSON.stringify(src.style));
        }
    }

    newRow.getCell(1).value = name;

    // L'insertion décale les numéros de lignes mémorisés.
    shiftRowTrackingAfterInsert(insertRow);

    renderWorkbook();
    refresh();
    updateMonthlyStats();
    state.dirty = true;
    scheduleLocalSave();

    notice(`✓ ${name} a été ajouté(e) à la bonne place dans l'ordre alphabétique.`, 'success');
}

function deletePerson(){
    if(!requireAdmin() || locked || !activeWorksheet) return;

    const people = getVisiblePeople();
    if(!people.length){
        notice('Aucune personne à supprimer.', 'error');
        return;
    }

    const n = Number(prompt(
        'Numéro de la personne à SUPPRIMER définitivement :\n\n' +
        people.map((p,i) => `${i + 1}. ${p.name}${rowIsNeutralized(p.row) ? ' (neutralisée)' : ''}`).join('\n') +
        '\n\n⚠️ Cette action supprime réellement sa/ses ligne(s) du planning.'
    ));

    if(!Number.isInteger(n) || n < 1 || n > people.length) return;

    const p = people[n - 1];
    const row = Number(p.row);
    if(!row) return;

    if(!confirm(`Supprimer définitivement « ${p.name} » du planning ?\n\nCette action peut être annulée uniquement en rechargeant une sauvegarde précédente du fichier.`)) return;

    // Si l'assistante possède une ligne matin + une ligne après-midi,
    // on supprime aussi la ligne immédiatement suivante lorsqu'elle n'a
    // pas de nom en colonne A.
    const rowsToDelete = [row];
    const nextName = cleanText(excelCellText(activeWorksheet.getCell(row + 1, 1)));
    if(!nextName && row + 1 <= activeWorksheet.rowCount){
        rowsToDelete.push(row + 1);
    }

    rowsToDelete.sort((a,b) => b-a).forEach(r => activeWorksheet.spliceRows(r, 1));

    // Recalcul complet des références après suppression.
    neutralized = new Set();
    automatedCells.clear();
    dates = detectPlanningDateColumns(activeWorksheet);
    state.dirty = true;
    selectedCell = null;
    selectedExcelCell = null;

    renderWorkbook();
    refresh();
    updateMonthlyStats();
    scheduleLocalSave();

    const saveState = $('saveState');
    if(saveState) saveState.textContent = `« ${p.name} » supprimé(e) · modification en attente d’export`;
    notice(`✓ ${p.name} a été supprimé(e) du planning.`, 'success');
}

function reactivatePerson(){
    if(!requireAdmin() || locked || !activeWorksheet) return;
    const people = getVisiblePeople().filter(p => rowIsNeutralized(p.row));
    if(!people.length){
        notice('Aucune personne neutralisée à réactiver.', 'error');
        return;
    }
    const n = Number(prompt(
        'Numéro de la personne à réactiver :\n\n' +
        people.map((p,i) => `${i + 1}. ${p.name}`).join('\n')
    ));
    if(!Number.isInteger(n) || n < 1 || n > people.length) return;
    const row = Number(people[n-1].row);
    neutralized.delete(row);
    state.dirty = true;
    renderWorkbook();
    refresh();
    updateMonthlyStats();
    scheduleLocalSave();
    notice(`✓ ${people[n-1].name} est de nouveau active.`, 'success');
}

function neutralizePerson(){
    if(!requireAdmin() || locked || !activeWorksheet) return;

    // On travaille directement avec les personnes visibles dans le planning.
    // Les personnes déjà neutralisées ne sont plus proposées.
    const people = getVisiblePeople().filter(p => !rowIsNeutralized(p.row));

    if(!people.length){
        notice('Aucune personne active à neutraliser.', 'error');
        return;
    }

    const n = Number(
        prompt(
            'Numéro de la personne à neutraliser :\n\n' +
            people.map((p, i) => `${i + 1}. ${p.name}`).join('\n')
        )
    );

    if(!Number.isInteger(n) || n < 1 || n > people.length){
        return;
    }

    const p = people[n - 1];
    const row = Number(p.row);
    if(!row) return;

    neutralized.add(row);

    // Ne pas effacer les affectations : la personne est simplement
    // exclue des calculs et de l'automatisation.
    renderWorkbook();
    refresh();
    updateMonthlyStats();
    state.dirty = true;
    scheduleLocalSave();

    const saveState = $('saveState');
    if(saveState) saveState.textContent = `« ${p.name} » neutralisé(e) · modification visible en direct`;
    notice(`✓ ${p.name} est maintenant neutralisé(e).`, 'success');
}

function adminLogin(){

    if(window.IS_ADMIN){

        if(
            confirm(
                'Administrateur connecté.\n\nVoulez-vous vous déconnecter ?'
            )
        )
            location.href =
                '?admin_logout=1';

        return;
    }

    const u =
        prompt(
            'Identifiant administrateur :'
        );

    if(u === null)
        return;

    const pw =
        prompt(
            'Mot de passe administrateur :'
        );

    if(pw === null)
        return;

    const f =
        document.createElement(
            'form'
        );

    f.method = 'POST';

    [
        ['csrf_token', <?= json_encode($_SESSION['csrf_token']) ?>],
        ['admin_login','1'],
        ['admin_user',u],
        ['admin_pass',pw]
    ].forEach(
        ([n,v]) => {

            const i =
                document.createElement(
                    'input'
                );

            i.name = n;

            i.value = v;

            f.appendChild(i);
        }
    );

    document.body.appendChild(f);

    f.submit();
}

function toggleLock(){

    if(!requireAdmin())
        return;

    locked = !locked;

    document.getElementById(
        'lockBtn'
    ).textContent =

        locked
            ? '🔓 Déverrouiller'
            : '🔒 Verrouiller';

    document
        .querySelectorAll(
            '#planningTable td.editable-cell'
        )
        .forEach(
            td =>
                td.classList.toggle(
                    'locked-cell',
                    locked
                )
        );

            scheduleLocalSave();
}


function applyExcelStyleToCell(
    cell,
    type
){

    const colors = {

        absence:{
            bg:'FFFACC15',
            fg:'FF5B4B00'
        },

        formation:{
            bg:'FFFB923C',
            fg:'FF6B2E00'
        },

        suivi:{
            bg:'FF73F1AC',
            fg:'FF14532D'
        },

        teletravail:{
            bg:'FFDBEAFE',
            fg:'FF1E40AF'
        },

        gap:{
            bg:'FFC59600',
            fg:'FF17110A'
        },

        tp:{
            bg:'FFB8B8B8',
            fg:'FF111111'
        },

        atelier:{
            bg:'FFFFFFFF',
            fg:'FF111111'
        },

        ap:{
            bg:'FFDCFCE7',
            fg:'FF166534'
        },

        ap2:{
            bg:'FF059B39',
            fg:'FFFFFFFF'
        },

        urg:{
            bg:'FFFF96D7',
            fg:'FF831843'
        },

        renf:{
            bg:'FFC0EAFC',
            fg:'FF164E63'
        },

        tlt:{
            bg:'FFEF4444',
            fg:'FFFFFFFF'
        },

        rtt:{
            bg:'FFB8B8B8',
            fg:'FF111111'
        },

        pasdispo:{
            bg:'FFE5E7EB',
            fg:'FF4B5563'
        },

        autre:{
            bg:'FFCBD5E1',
            fg:'FF334155'
        }
    };

    const c =
        colors[type];

    if(!c)
        return;

    cell.fill = {

        type:'pattern',

        pattern:'solid',

        fgColor:{
            argb:c.bg
        }
    };

    cell.font = {

        name:'Aptos',

        size:11,

        bold:true,

        color:{
            argb:c.fg
        }
    };

    cell.alignment = {

        horizontal:'center',

        vertical:'middle',

        wrapText:true
    };
}


function improveExcelWorkbook(){

    if(!workbook)
        return;

    workbook.calcProperties.fullCalcOnLoad =
        true;

    workbook.worksheets.forEach(
        ws => {

            /*
             * -------------------------------------------------
             * AFFICHAGE
             * -------------------------------------------------
             */

            ws.views = ws.views?.length ? ws.views : [

                {
                    state:'frozen',

                    xSplit:1,

                    ySplit:2,

                    topLeftCell:'B3',

                    showGridLines:false,

                    zoomScale:90,

                    zoomScaleNormal:90
                }

            ];


            /*
             * -------------------------------------------------
             * MISE EN PAGE
             * -------------------------------------------------
             */

            ws.pageSetup = {

                ...(ws.pageSetup || {}),

                paperSize:9,

                orientation:'landscape',

                fitToPage:true,

                fitToWidth:1,

                fitToHeight:0,

                pageOrder:'overThenDown',

                margins:{

                    left:.25,

                    right:.25,

                    top:.5,

                    bottom:.5,

                    header:.2,

                    footer:.2
                },

                horizontalDpi:300,

                verticalDpi:300
            };


            /*
             * -------------------------------------------------
             * IMPRESSION
             * -------------------------------------------------
             */

            ws.pageSetup.printTitlesRow =
                '1:2';

            ws.pageSetup.printTitlesColumn =
                'A:A';

            ws.headerFooter.oddHeader =
                '&C&BPLANNING ASS';

            ws.headerFooter.oddFooter =
                '&L&A&RPage &P / &N';


            /*
             * -------------------------------------------------
             * LARGEURS
             * -------------------------------------------------
             */

            if(ws.columnCount >= 1){

                ws.getColumn(1).width =
                    Math.max(
                        22,
                        Math.min(
                            32,
                            ws.getColumn(1).width || 22
                        )
                    );
            }

            for(
                let c = 2;
                c <= ws.columnCount;
                c++
            ){

                const column =
                    ws.getColumn(c);

                const oldWidth =
                    column.width || 12;

                column.width =
                    Math.max(
                        12,
                        Math.min(
                            20,
                            oldWidth
                        )
                    );
            }


            /*
             * -------------------------------------------------
             * LIGNES
             * -------------------------------------------------
             */

            /*
             * -------------------------------------------------
             * EN-TETES
             * -------------------------------------------------
             */

            for(
                let c = 1;
                c <= ws.columnCount;
                c++
            ){

                const cell = ws.getCell(1,c);
                cell.font = {
                    ...(cell.font || {}),
                    name:cell.font?.name || 'Calibri',
                    size:cell.font?.size || 11,
                    bold:cell.font?.bold ?? true
                };
                cell.alignment = {
                    ...(cell.alignment || {}),
                    horizontal:cell.alignment?.horizontal || 'center',
                    vertical:cell.alignment?.vertical || 'middle',
                    wrapText:cell.alignment?.wrapText ?? true
                };
                cell.border = {
                    ...(cell.border || {}),
                    bottom:cell.border?.bottom || {style:'thin', color:{argb:'FF808080'}}
                };
            }


            /*
             * Deuxième ligne : semaine
             * Chaque semaine occupe 5 cases (lundi à vendredi).
             */

            if(ws.rowCount >= 2){

                const weekdayColumns = findWeekdayColumns();
                const firstDayColumn = weekdayColumns[0] ?? 1;
                const lastDayColumn =
                    weekdayColumns[weekdayColumns.length - 1] ?? firstDayColumn;

                // Les fusions et les libellés du modèle sont conservés.
            }


            /*
             * -------------------------------------------------
             * CORPS DU PLANNING
             * -------------------------------------------------
             */

            for(
                let r = 3;
                r <= ws.rowCount;
                r++
            ){

                for(
                    let c = 1;
                    c <= ws.columnCount;
                    c++
                ){

                    const cell =
                        ws.getCell(r,c);

                    const value =
                        excelCellText(cell);

                    /*
                     * Police générale
                     */

                    if(!cell.font){

                        cell.font = {

                            name:'Aptos',

                            size:10
                        };

                    }else{

                        cell.font = {

                            ...cell.font,

                            name:
                                cell.font.name ||
                                'Aptos',

                            size:
                                cell.font.size ||
                                10
                        };
                    }


                    /*
                     * Alignement
                     */

                    cell.alignment = {

                        ...(cell.alignment || {}),

                        horizontal:
                            c === 1
                                ? 'left'
                                : 'center',

                        vertical:'middle',

                        wrapText:true
                    };


                    /*
                     * Bordures
                     */

                    cell.border = {

                        ...(cell.border || {}),

                        top:{
                            style:'thin',

                            color:{
                                argb:'FFD9E2EC'
                            }
                        },

                        bottom:{
                            style:'thin',

                            color:{
                                argb:'FFD9E2EC'
                            }
                        },

                        left:{
                            style:'thin',

                            color:{
                                argb:'FFD9E2EC'
                            }
                        },

                        right:{
                            style:'thin',

                            color:{
                                argb:'FFD9E2EC'
                            }
                        }
                    };


                    /*
                     * Nom
                     */

                    if(c === 1){

                        cell.font = {

                            ...cell.font,

                            bold:true,

                            color:{
                                argb:'FF334155'
                            }
                        };

                        if(
                            r % 2 === 0 &&
                            !value
                        ){

                            cell.fill = {

                                type:'pattern',

                                pattern:'solid',

                                fgColor:{
                                    argb:'FFF8FAFC'
                                }
                            };
                        }

                        continue;
                    }


                    /*
                     * Couleur de l'activité
                     */

                    const type =
                        typeOf(value);

                    if(type && (!cell.fill || cell.fill.type !== 'pattern')){

                        applyExcelStyleToCell(
                            cell,
                            type
                        );

                    }else{

                        /*
                         * Conserve les cellules jaunes/oranges
                         * déjà présentes dans le fichier.
                         */

                        if(
                            isYellow(cell)
                        ){

                            cell.fill = {

                                type:'pattern',

                                pattern:'solid',

                                fgColor:{
                                    argb:'FFFACC15'
                                }
                            };

                            cell.font = {

                                ...cell.font,

                                bold:true,

                                color:{
                                    argb:'FF5B4B00'
                                }
                            };

                        }else if(
                            isOrange(cell)
                        ){

                            cell.fill = {

                                type:'pattern',

                                pattern:'solid',

                                fgColor:{
                                    argb:'FFFB923C'
                                }
                            };

                            cell.font = {

                                ...cell.font,

                                bold:true,

                                color:{
                                    argb:'FF6B2E00'
                                }
                            };
                        }
                    }
                }
            }


            /*
             * -------------------------------------------------
             * FILTRE
             * -------------------------------------------------
             *
             * On filtre à partir de la première ligne.
             */

            if(
                ws.rowCount >= 2 &&
                ws.columnCount >= 2
            ){

                ws.autoFilter = {

                    from:'A1',

                    to:{

                        row:Math.max(
                            1,
                            ws.rowCount
                        ),

                        column:
                            Math.max(
                                1,
                                ws.columnCount
                            )
                    }
                };
            }


            /*
             * -------------------------------------------------
             * ONGLET
             * -------------------------------------------------
             */

            if(!ws.properties.tabColor){

                ws.properties.tabColor = {

                    argb:'FF005278'
                };
            }
        }
    );
}

async function importExcelFile(file){
    if(!file) return;

    const lowerName = String(file.name || '').toLowerCase();
    if(!/\.(xlsx|xlsm)$/.test(lowerName)){
        alert('Format non pris en charge. Utilise un fichier .xlsx ou .xlsm.');
        const input = document.getElementById('excelImportInput');
        if(input) input.value = '';
        return;
    }

    const input = document.getElementById('excelImportInput');

    try{
        if(!window.ExcelJS){
            throw new Error('ExcelJS n’est pas chargé.');
        }

        const buffer = await file.arrayBuffer();
        const importedWorkbook = new ExcelJS.Workbook();
        await importedWorkbook.xlsx.load(buffer);

        if(!importedWorkbook.worksheets.length){
            throw new Error('Le fichier Excel ne contient aucune feuille.');
        }

        workbook = importedWorkbook;
        activeWorksheet = workbook.worksheets[0];

        // Affiche tous les onglets du fichier importé.
        if(typeof renderExcelTabs === 'function'){
            renderExcelTabs();
        }

        // Les doublons sont les deux demi-journées d’une même assistante.
        if(window.IS_ADMIN) autoConsolidateDuplicatePeople();

        // Recharge le tableau avec la première feuille et automatise l’import.
        renderWorkbook();

        // L'automatisation se fait uniquement avec le bouton « Automatiser ».


        if(typeof updateStats === 'function'){
            updateStats();
        }

        alert('Fichier Excel importé : ' + file.name);

    }catch(error){
        console.error('Erreur import Excel :', error);
        alert(
            'Impossible d’importer le fichier Excel.\n\n' +
            (error?.message || error)
        );
    }finally{
        if(input) input.value = '';
    }
}

async function saveData(){

    if(
        !workbook ||
        !activeWorksheet
    )
        return alert(
            'Le fichier Excel n’est pas encore chargé.'
        );

    try{

        /*
         * Termine une éventuelle édition.
         */

        if(
            selectedExcelCell?.contentEditable ===
            'true'
        ){

            excelFinishEdit(
                selectedExcelCell
            );
        }

        updateMonthlyStats();


        /*
         * Réinjecte toutes les valeurs
         * visibles dans ExcelJS.
         */

        document
            .querySelectorAll(
                '#planningTable tbody tr'
            )
            .forEach(tr => {

                const er =
                    +tr.dataset.excelRow;

                if(!er)
                    return;

                Array.from(
                    tr.cells
                ).forEach(td => {

                    const ec =
                        +td.dataset.excelCol;

                    if(!ec)
                        return;

                    try{

                        const cell =
                            activeWorksheet.getCell(
                                er,
                                ec
                            );

                        const value =
                            td.dataset.formula ||
                            excelCellText(cell);

                        /*
                         * Ne touche pas aux cellules secondaires
                         * des cellules fusionnées.
                         */

                        if(
                            !cell.isMerged ||
                            cell.master.address ===
                                cell.address
                        ){

                            cell.value = cellValueFromInput(value, cell);
                        }

                    }catch(err){

                        console.warn(
                            'Cellule ignorée',
                            er,
                            ec,
                            err
                        );
                    }
                });
            });


        /*
         * IMPORTANT : on ne relance plus improveExcelWorkbook() ici.
         * Cette fonction réécrivait les couleurs, largeurs et styles
         * des feuilles et pouvait donc modifier le fichier Excel original.
         * La sauvegarde doit préserver le style importé.
         */


        /*
         * Génération du fichier.
         */

        const buffer =
            await workbook.xlsx.writeBuffer();

        const blob =
            new Blob(
                [buffer],
                {
                    type:
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                }
            );

        const a =
            document.createElement('a');

        const url =
            URL.createObjectURL(blob);

        a.href = url;

        a.download =
            'planning_modifie.xlsx';

        document.body.appendChild(a);

        a.click();

        a.remove();

        setTimeout(
            () => {
                URL.revokeObjectURL(url);
            },
            1500
        );


        alert(
            '✓ Excel amélioré et sauvegardé.\n\n' +
            'Le fichier téléchargé contient maintenant :\n' +
            '• mise en page Excel améliorée\n' +
            '• couleurs des activités\n' +
            '• volets figés\n' +
            '• filtres\n' +
            '• bordures\n' +
            '• alignements\n' +
            '• largeur des colonnes\n' +
            '• impression A4 paysage\n' +
            '• en-têtes et pieds de page'
        );

    }catch(err){

        console.error(err);

        alert(
            'Erreur pendant la sauvegarde Excel : ' +
            err.message
        );
    }
}

function renderSheetTabs(){

    const tabs =
        document.getElementById(
            'excelTabs'
        );

    if(
        !tabs ||
        !workbook
    )
        return;

    tabs.innerHTML = '';

    workbook.worksheets.forEach(
        ws => {

            const t =
                document.createElement('div');

            t.className =
                'excel-tab' +
                (
                    ws === activeWorksheet
                        ? ' active'
                        : ''
                );

            t.textContent =
                ws.name;

            t.onclick = () => {

                activeWorksheet = ws;

                selectedExcelCell = null;

                clearMergeSelection();

                renderWorkbook();

                updateMonthlyStats();

            };

            tabs.appendChild(t);
        }
    );
}

function addfeuille(){

    if(!requireAdmin() || !workbook)
        return;

    const def =
        'Feuille ' +
        (workbook.worksheets.length + 1);

    const name =
        cleanText(
            prompt(
                'Nom de la nouvelle feuille :',
                def
            )
        );

    if(!name)
        return;

    if(workbook.getWorksheet(name))
        return alert(
            '⚠️ Une feuille porte déjà ce nom.'
        );

    /*
     * IMPORTANT :
     * Une nouvelle feuille reprend le modèle visuel
     * de la feuille actuellement sélectionnée.
     */
    const source = activeWorksheet;

    const nouvelle =
        workbook.addWorksheet(name);

    if(source){

        source.eachRow(
            {
                includeEmpty:true
            },
            (sourceRow,rowNumber) => {

                const targetRow =
                    nouvelle.getRow(rowNumber);

                targetRow.height =
                    sourceRow.height;

                targetRow.hidden =
                    sourceRow.hidden;

                targetRow.outlineLevel =
                    sourceRow.outlineLevel;

                targetRow.collapsed =
                    sourceRow.collapsed;

                sourceRow.eachCell(
                    {
                        includeEmpty:true
                    },
                    (sourceCell,columnNumber) => {

                        const targetCell =
                            targetRow.getCell(
                                columnNumber
                            );

                        /*
                         * Valeur
                         */
                        targetCell.value =
                            sourceCell.value &&
                            typeof sourceCell.value === 'object'
                                ? JSON.parse(
                                    JSON.stringify(
                                        sourceCell.value
                                    )
                                )
                                : sourceCell.value;

                        /*
                         * STYLE COMPLET
                         */
                        targetCell.style =
                            JSON.parse(
                                JSON.stringify(
                                    sourceCell.style || {}
                                )
                            );

                        /*
                         * Format numérique
                         */
                        if(sourceCell.numFmt){
                            targetCell.numFmt =
                                sourceCell.numFmt;
                        }

                        /*
                         * Protection
                         */
                        if(sourceCell.protection){
                            targetCell.protection =
                                JSON.parse(
                                    JSON.stringify(
                                        sourceCell.protection
                                    )
                                );
                        }
                    }
                );
            }
        );

        /*
         * Colonnes
         */
        for(
            let c = 1;
            c <= source.columnCount;
            c++
        ){

            const src =
                source.getColumn(c);

            const dst =
                nouvelle.getColumn(c);

            dst.width =
                src.width;

            dst.hidden =
                src.hidden;

            dst.outlineLevel =
                src.outlineLevel;

            dst.collapsed =
                src.collapsed;
        }

        /*
         * Fusions
         */
        (source.model?.merges || [])
            .forEach(range => {

                try{
                    nouvelle.mergeCells(range);
                }catch(error){
                    console.warn(
                        'Fusion ignorée :',
                        range,
                        error
                    );
                }
            });

        /*
         * Vue Excel
         */
        nouvelle.views =
            JSON.parse(
                JSON.stringify(
                    source.views || []
                )
            );

        /*
         * Mise en page
         */
        nouvelle.pageSetup =
            JSON.parse(
                JSON.stringify(
                    source.pageSetup || {}
                )
            );

        /*
         * En-tête / pied de page
         */
        nouvelle.headerFooter =
            JSON.parse(
                JSON.stringify(
                    source.headerFooter || {}
                )
            );

        /*
         * Propriétés de la feuille
         * (couleur d'onglet, visibilité, etc.)
         */
        nouvelle.properties =
            JSON.parse(
                JSON.stringify(
                    source.properties || {}
                )
            );
    }

    activeWorksheet =
        nouvelle;

    renderWorkbook();

    scheduleLocalSave();

    alert(
        `✓ Feuille « ${name} » ajoutée avec le style de « ${source?.name || 'la feuille modèle'} ».`
    );
}

async function importExcelSheet(){
    if(!requireAdmin() || !workbook) return;

    const input = document.createElement('input');
    input.type = 'file';
    input.accept = '.xlsx,.xlsm';
    input.style.display = 'none';
    document.body.appendChild(input);

    input.onchange = async () => {
        const file = input.files?.[0];
        input.remove();
        if(!file) return;

        try{
            const imported = new ExcelJS.Workbook();
            await imported.xlsx.load(await file.arrayBuffer());
            if(!imported.worksheets.length) throw new Error('Le fichier ne contient aucune feuille.');

            let source;
            if(imported.worksheets.length === 1){
                source = imported.worksheets[0];
            }else{
                const choice = prompt('Quelle feuille importer ?\n\n' + imported.worksheets.map((ws,i) => `${i+1}. ${ws.name}`).join('\n'));
                const index = Number(choice) - 1;
                if(!Number.isInteger(index) || !imported.worksheets[index]) return;
                source = imported.worksheets[index];
            }

            const defaultName = source.name || `Feuille ${workbook.worksheets.length + 1}`;
            let targetName = cleanText(prompt('Nom de la feuille importée :', defaultName));
            if(!targetName) return;

            if(workbook.getWorksheet(targetName)){
                let i = 2;
                const base = targetName;
                while(workbook.getWorksheet(`${base} (${i})`)) i++;
                targetName = `${base} (${i})`;
            }

            const target = workbook.addWorksheet(targetName);

            source.eachRow({includeEmpty:true}, (srcRow, rowNumber) => {
                const dstRow = target.getRow(rowNumber);
                dstRow.height = srcRow.height;
                dstRow.hidden = srcRow.hidden;
                srcRow.eachCell({includeEmpty:true}, (srcCell, colNumber) => {
                    const dst = dstRow.getCell(colNumber);
                    dst.value = srcCell.value;
                    dst.style = JSON.parse(JSON.stringify(srcCell.style || {}));
                    if(srcCell.numFmt) dst.numFmt = srcCell.numFmt;
                    if(srcCell.alignment) dst.alignment = JSON.parse(JSON.stringify(srcCell.alignment));
                    if(srcCell.border) dst.border = JSON.parse(JSON.stringify(srcCell.border));
                    if(srcCell.fill) dst.fill = JSON.parse(JSON.stringify(srcCell.fill));
                    if(srcCell.font) dst.font = JSON.parse(JSON.stringify(srcCell.font));
                    if(srcCell.protection) dst.protection = JSON.parse(JSON.stringify(srcCell.protection));
                });
            });

            for(let c=1; c<=source.columnCount; c++){
                const srcCol = source.getColumn(c);
                const dstCol = target.getColumn(c);
                if(srcCol.width) dstCol.width = srcCol.width;
                dstCol.hidden = srcCol.hidden;
            }

            if(Array.isArray(source.mergedCells)) source.mergedCells.forEach(range => { try{ target.mergeCells(range); }catch(e){} });
            target.views = JSON.parse(JSON.stringify(source.views || []));
            target.pageSetup = JSON.parse(JSON.stringify(source.pageSetup || {}));
            target.properties.tabColor = source.properties?.tabColor
                ? JSON.parse(JSON.stringify(source.properties.tabColor))
                : {argb:'FF005278'};

            activeWorksheet = target;
            renderWorkbook();
            scheduleLocalSave();
            alert(`✓ Feuille « ${targetName} » importée depuis ${file.name}.`);
        }catch(err){
            console.error(err);
            alert('❌ Import Excel impossible : ' + err.message);
        }
    };
    input.click();
}
const LOCAL_STORAGE_KEY =
    'planning_autosave_v2_plannass';

const LOCAL_WORKBOOK_DB = 'plannass_local_workbook';
const LOCAL_WORKBOOK_STORE = 'workbooks';
let restoringLocalWorkbook = false;

function openLocalWorkbookDb(){
    return new Promise((resolve, reject) => {
        if(!window.indexedDB){
            reject(new Error('Le stockage local du navigateur est indisponible.'));
            return;
        }

        const request = indexedDB.open(LOCAL_WORKBOOK_DB, 1);
        request.onupgradeneeded = () => {
            const db = request.result;
            if(!db.objectStoreNames.contains(LOCAL_WORKBOOK_STORE)){
                db.createObjectStore(LOCAL_WORKBOOK_STORE, {keyPath:'id'});
            }
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error || new Error('Base locale inaccessible.'));
    });
}

async function saveWorkbookLocally(){
    if(!state.workbook || restoringLocalWorkbook) return false;

    try{
        const buffer = await state.workbook.xlsx.writeBuffer();
        const db = await openLocalWorkbookDb();
        await new Promise((resolve, reject) => {
            const transaction = db.transaction(LOCAL_WORKBOOK_STORE, 'readwrite');
            transaction.objectStore(LOCAL_WORKBOOK_STORE).put({
                id: 'current',
                name: state.file?.name || 'planning.xlsx',
                activeSheet: state.worksheet?.name || '',
                savedAt: Date.now(),
                locked: state.locked,
                neutralized: [...neutralized],
                excelMode: state.excelMode,
                buffer
            });
            transaction.oncomplete = resolve;
            transaction.onerror = () => reject(transaction.error);
        });
        db.close();
        if($('saveState')) $('saveState').textContent = 'Sauvegardé localement dans le navigateur';
        return true;
    }catch(error){
        console.warn('Sauvegarde locale du classeur impossible :', error);
        return false;
    }
}

async function restoreLocalWorkbook(){
    if(!window.ExcelJS || state.workbook || restoringLocalWorkbook) return;

    restoringLocalWorkbook = true;
    try{
        const db = await openLocalWorkbookDb();
        const saved = await new Promise((resolve, reject) => {
            const request = db.transaction(LOCAL_WORKBOOK_STORE, 'readonly')
                .objectStore(LOCAL_WORKBOOK_STORE).get('current');
            request.onsuccess = () => resolve(request.result || null);
            request.onerror = () => reject(request.error);
        });
        db.close();
        if(!saved?.buffer) return;

        const restored = new ExcelJS.Workbook();
        await restored.xlsx.load(saved.buffer);
        state.workbook = restored;
        state.file = {name: saved.name || 'planning.xlsx'};
        state.worksheet = restored.getWorksheet(saved.activeSheet) || restored.worksheets[0];
        state.locked = saved.locked === true;
        state.excelMode = saved.excelMode === true;
        locked = state.locked;
        excelMode = state.excelMode;
        neutralized = new Set(
            (saved.neutralized || []).map(value => Number(value)).filter(Number.isInteger)
        );
        state.dirty = false;
        syncLegacyEngine();
        $('home').style.display = 'none';
        $('app').style.display = 'block';
        render();
        notice('Dernier planning restauré depuis le stockage local du navigateur.', 'success');
    }catch(error){
        console.warn('Restauration locale impossible :', error);
    }finally{
        restoringLocalWorkbook = false;
    }
}

async function saveLocalNow(){
    if(!state.workbook){
        notice('Aucun planning ouvert à sauvegarder localement.', 'error');
        return;
    }
    saveLocalDraft();
    const saved = await saveWorkbookLocally();
    notice(
        saved
            ? 'Planning sauvegardé localement dans ce navigateur.'
            : 'La sauvegarde locale a échoué.',
        saved ? 'success' : 'error'
    );
}

let localSaveTimer = null;
function saveLocalDraft(){
    if(!workbook) return;

    try{

        const data = {
            activeSheet: activeWorksheet?.name || '',

            sheets: workbook.worksheets.map(ws => ({

                name: ws.name,

                columns: Array.from(
                    {length: ws.columnCount},
                    (_, i) => {
                        const width = ws.getColumn(i + 1).width;
                        return width || null;
                    }
                ),

                merges: Array.isArray(ws.mergedCells)
                    ? [...ws.mergedCells]
                    : [],

                cells: (() => {

                    const cells = [];

                    /*
                     * On ne sauvegarde que les cellules réellement
                     * utilisées.
                     */
                    for(let r = 1; r <= ws.rowCount; r++){

                        for(let c = 1; c <= ws.columnCount; c++){

                            const cell = ws.getCell(r, c);

                            const value = excelFormulaText(cell);

                            if(value !== ''){
                                cells.push([
                                    r,
                                    c,
                                    value
                                ]);
                            }
                        }
                    }

                    return cells;

                })()

            })),

            automatedCells: [...automatedCells],
            neutralized: [...neutralized],
            locked
        };


        const json = JSON.stringify(data);


        /*
         * Vérifie approximativement la taille avant stockage.
         * localStorage est généralement limité à quelques Mo.
         */
        const sizeMB =
            new Blob([json]).size / 1024 / 1024;


        /*
         * Au-delà de 3 Mo, on évite volontairement
         * localStorage.
         */
        if(sizeMB > 3){

            console.warn(
                `Brouillon local trop volumineux (${sizeMB.toFixed(2)} Mo).`
            );

            const meta = document.getElementById('meta');

            if(meta){
                meta.textContent =
                    'Auto-sauvegarde locale désactivée : planning trop volumineux';

                setTimeout(() => {

                    if(
                        meta.textContent ===
                        'Auto-sauvegarde locale désactivée : planning trop volumineux'
                    ){
                        meta.textContent = 'Planning chargé';
                    }

                }, 3000);
            }

            return;
        }


        /*
         * Tentative d'écriture.
         */
        localStorage.setItem(
            LOCAL_STORAGE_KEY,
            json
        );


    }catch(err){

        /*
         * Quota dépassé :
         * on supprime uniquement l'ancien brouillon
         * correspondant à ce planning.
         */
        if(
            err &&
            (
                err.name === 'QuotaExceededError' ||
                String(err.message || '').includes('quota')
            )
        ){

            try{
                localStorage.removeItem(
                    LOCAL_STORAGE_KEY
                );
            }catch(cleanError){
                console.warn(
                    'Impossible de nettoyer le brouillon local :',
                    cleanError
                );
            }

            console.warn(
                'Brouillon local trop volumineux : stockage ignoré.'
            );

            return;
        }

        console.warn(
            'Sauvegarde locale impossible :',
            err
        );
    }
}

function scheduleLocalSave(){
    clearTimeout(localSaveTimer);
    localSaveTimer = setTimeout(() => {
        saveLocalDraft();
        saveWorkbookLocally();
    }, 250);
}

function saveBrowserDraft(){
    saveLocalDraft();

    const meta = document.getElementById('meta');
    if(!meta) return;

    const previous = meta.textContent;
    meta.textContent = 'Brouillon enregistré dans le navigateur';
    setTimeout(() => {
        if(meta.textContent === 'Brouillon enregistré dans le navigateur'){
            meta.textContent = previous;
        }
    }, 1800);
}

window.addEventListener('beforeunload', saveLocalDraft);
window.addEventListener('load', restoreLocalWorkbook);

function loadLocalDraft(){
    if(!workbook) return;

    try{
        const raw = localStorage.getItem(LOCAL_STORAGE_KEY);
        if(!raw) return;

        const data = JSON.parse(raw);
        if(!data || !Array.isArray(data.sheets)) return;

        data.sheets.forEach(saved => {
            let ws = workbook.getWorksheet(saved.name);

            if(!ws){
                ws = workbook.addWorksheet(saved.name);
            }

            (saved.columns || []).forEach((width, i) => {
                if(width) ws.getColumn(i + 1).width = width;
            });

            // Les fusions du fichier Excel chargé existent déjà.
            // Les fusions créées dans le brouillon doivent aussi survivre
            // à un rafraîchissement.
            (saved.merges || []).forEach(range => {
                try{
                    const match = String(range).match(/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/i);
                    if(!match) return;

                    const startRow = Number(match[2]);
                    const startCol = columnLetterToNumber(match[1]);
                    const endRow = Number(match[4]);
                    const endCol = columnLetterToNumber(match[3]);
                    const master = ws.getCell(startRow, startCol);

                    if(!master.isMerged){
                        ws.mergeCells(startRow, startCol, endRow, endCol);
                    }
                }catch(error){
                    console.warn('Fusion locale ignorée :', range, error);
                }
            });

            (saved.cells || []).forEach(([r,c,value]) => {
                const cell = ws.getCell(r,c);

                // Dans une zone fusionnée, seule la cellule principale
                // doit recevoir une valeur.
                if(
                    !cell.isMerged ||
                    cell.master.address === cell.address
                ){
                    cell.value = cellValueFromInput(value, cell);
                }
            });
        });

        automatedCells.clear();
        (data.automatedCells || []).forEach(key => automatedCells.add(key));

        neutralized = new Set(
            (data.neutralized || []).map(value => Number(value)).filter(Number.isInteger)
        );
        locked = data.locked === true;

        const savedActive =
            data.activeSheet &&
            workbook.getWorksheet(data.activeSheet);

        activeWorksheet =
            savedActive ||
            activeWorksheet ||
            workbook.worksheets[0];

    }catch(err){
        console.warn('Restauration locale impossible :', err);
    }
}

async function loadExcel(){

    try{

        if(
            typeof ExcelJS ===
            'undefined'
        ){

            throw new Error(
                'ExcelJS n’a pas pu être chargé.'
            );
        }

        const response = await fetch('file.php', {cache:'no-store'});

        if(!response.ok){

            throw new Error(
                'Impossible de récupérer le fichier Excel. HTTP ' +
                response.status
            );
        }

        workbook = new ExcelJS.Workbook();

        await workbook.xlsx.load(
            await response.arrayBuffer()
        );

        if(
            !workbook.worksheets.length
        ){

            throw new Error(
                'Le fichier Excel ne contient aucune feuille.'
            );
        }

        activeWorksheet =
            workbook.worksheets[0];

        loadLocalDraft();

        // Regroupe automatiquement les deux lignes matin/après-midi d’une
        // même assistante avant le calcul du planning.
        if(window.IS_ADMIN) autoConsolidateDuplicatePeople();

        renderWorkbook();

        // Pas d'automatisation automatique au chargement.


    }catch(err){

        console.error(err);

        const b =
            document.getElementById(
                'error'
            );

        if(b){
            b.style.display = 'block';
            b.textContent =
                'Erreur : ' +
                err.message;
        }else{
            console.error('Erreur :', err.message);
        }

        const meta = document.getElementById('meta');
        if(meta) meta.textContent = 'Impossible de charger le planning.';
    }
}
const modal = document.getElementById('modal');
if(modal){
    modal.addEventListener(
        'click',
        e => {

            if(
                e.target.id ===
                'modal'
            ){

                e.target.style.display =
                    'none';

                selectedCell = null;
            }
        }
    );
}
/* ============================================================
   COULEURS / STYLES
   ============================================================ */

function color(value) {
    if (!value) return '';

    if (value.argb) {
        return '#' + String(value.argb).slice(-6);
    }

    if (value.rgb) {
        return '#' + String(value.rgb).replace(/^FF/i, '');
    }

    return '';
}

function copyStyle(target, source) {
    if (!target || !source) return;

    /* --------------------------------------------------------
       STYLE EXCEL -> HTML
       On ne remplace pas le style Excel par le thème du site.
       On recopie au contraire les propriétés de la cellule Excel.
       -------------------------------------------------------- */

    const fill = source.fill;

    if (fill?.type === 'pattern') {
        const bg = color(fill.fgColor) || color(fill.bgColor);
        if (bg) target.style.backgroundColor = bg;
    } else if (fill?.type === 'gradient') {
        const stops = Array.isArray(fill.stops) ? fill.stops : [];
        if (stops.length >= 2) {
            const first = color(stops[0].color);
            const last = color(stops[stops.length - 1].color);
            if (first && last) {
                const angle = fill.direction === 'angle' ? 90 : 180;
                target.style.background = `linear-gradient(${angle}deg, ${first}, ${last})`;
            }
        }
    }

    const font = source.font || {};
    const fg = color(font.color);
    if (fg) target.style.color = fg;
    if (font.bold !== undefined) target.style.fontWeight = font.bold ? '700' : '400';
    if (font.italic !== undefined) target.style.fontStyle = font.italic ? 'italic' : 'normal';
    if (font.underline) target.style.textDecoration = font.strike ? 'underline line-through' : 'underline';
    else if (font.strike) target.style.textDecoration = 'line-through';
    if (font.size) target.style.fontSize = `${font.size}px`;
    if (font.name) target.style.fontFamily = font.name;

    const align = source.alignment || {};
    if (align.horizontal) target.style.textAlign = align.horizontal;
    if (align.vertical) target.style.verticalAlign = align.vertical;
    if (align.wrapText) target.style.whiteSpace = 'pre-wrap';
    if (align.shrinkToFit) target.style.fontSize = `${Math.max(8, Number(font.size || 11) * .9)}px`;
    /*
       Ne pas faire tourner le <td>. Une rotation Excel appliquée
       directement au conteneur déforme toute la cellule et donne
       exactement les cases en diagonale visibles dans le planning.
       La géométrie de la grille reste donc toujours rectangulaire.
    */
    target.style.transform = 'none';
    target.style.transformOrigin = 'initial';
    if (align.indent) target.style.paddingLeft = `${8 + Number(align.indent) * 10}px`;

    /* Bordures Excel : couleur + épaisseur + type. */
    const border = source.border || {};
    const borderStyle = value => {
        if (!value?.style) return null;
        const map = {
            thin: '1px solid',
            hair: '1px solid',
            dotted: '1px dotted',
            dashed: '1px dashed',
            medium: '2px solid',
            thick: '3px solid',
            double: '3px double'
        };
        return map[value.style] || '1px solid';
    };
    ['left','right','top','bottom'].forEach(side => {
        const b = border[side];
        if (!b?.style) return;
        const cssStyle = borderStyle(b);
        const cssColor = color(b.color) || '#000000';
        target.style[`border-${side}`] = `${cssStyle} ${cssColor}`;
    });

    /* Excel peut définir une bordure diagonale. */
    if (border.diagonal?.style) {
        target.dataset.hasExcelDiagonalBorder = '1';
    }
}

/* ============================================================
   FEUILLE 2
   ============================================================ */

function isSecondWorksheet(ws) {
    const currentWorkbook = state.workbook || workbook;
    return (
        currentWorkbook &&
        currentWorkbook.worksheets.indexOf(ws) === 1
    );
}

function secondSheetHeaderRows(ws) {
    return [1, 2, 3, 4, 5]
        .filter(row => row <= ws.rowCount);
}

function styleSecondSheetStructure(ws) {
    /*
     * Feuille Excel : aucune normalisation visuelle automatique.
     * Le style doit provenir du fichier importé.
     */
    return;
}

/* ============================================================
   FUSIONS
   ============================================================ */

function getMergedMap(ws) {
    const map = new Map();

    if (!ws.model?.merges) {
        return map;
    }

    for (const range of ws.model.merges) {

        const parts = range.split(':');

        if (parts.length !== 2) continue;

        const start = parseRef(parts[0]);
        const end = parseRef(parts[1]);

        if (!start || !end) continue;

        map.set(
            `${start.row}:${start.col}`,
            {
                start,
                end,
                rowspan:
                    end.row - start.row + 1,
                colspan:
                    end.col - start.col + 1
            }
        );
    }

    return map;
}

function parseRef(ref) {

    const match =
        String(ref)
            .replace(/\$/g, '')
            .match(/^([A-Z]+)(\d+)$/i);

    if (!match) return null;

    return {
        row: Number(match[2]),
        col: colNum(match[1])
    };
}

/* ============================================================
   FORMULES
   ============================================================ */

function cellsFromRange(range) {

    const parts =
        String(range)
            .replace(/\$/g, '')
            .split(':');

    const start = parseRef(parts[0]);
    const end = parseRef(parts[1] || parts[0]);

    if (!start || !end || !state.worksheet) {
        return [];
    }

    const cells = [];

    for (
        let row = Math.min(start.row, end.row);
        row <= Math.max(start.row, end.row);
        row++
    ) {
        for (
            let col = Math.min(start.col, end.col);
            col <= Math.max(start.col, end.col);
            col++
        ) {
            cells.push(
                state.worksheet.getCell(row, col)
            );
        }
    }

    return cells;
}

function evaluateFormula(formula) {

    const f =
        String(formula || '')
            .trim();

    /* --------------------------------------------------------
       COUNTIF
       -------------------------------------------------------- */

    const countif =
        /^COUNTIF\(\s*([A-Z]+)(\d+):([A-Z]+)(\d+)\s*,\s*"([^"]*)"\s*\)$/i
            .exec(f);

    if (countif) {

        const [
            ,
            c1,
            r1,
            c2,
            r2,
            criteria
        ] = countif;

        const start =
            parseRef(`${c1}${r1}`);

        const end =
            parseRef(`${c2}${r2}`);

        if (!start || !end) return 0;

        const wanted =
            criteria
                .replace(/\*/g, '')
                .replace(/\./g, '')
                .trim()
                .toLocaleLowerCase('fr-FR');

        let total = 0;

        for (
            let row = start.row;
            row <= end.row;
            row++
        ) {
            for (
                let col = start.col;
                col <= end.col;
                col++
            ) {

                const value =
                    clean(
                        cellText(
                            state.worksheet.getCell(
                                row,
                                col
                            )
                        )
                    )
                    .replace(/\./g, '')
                    .toLocaleLowerCase('fr-FR');

                if (!value) continue;

                if (criteria.includes('*')) {

                    if (value.includes(wanted)) {
                        total++;
                    }

                } else {

                    if (
                        value === wanted ||
                        value.startsWith(wanted + ' ')
                    ) {
                        total++;
                    }
                }
            }
        }

        return total;
    }

    /* --------------------------------------------------------
       SUM(A1,B1)
       -------------------------------------------------------- */

    const sumTwo =
        /^SUM\(\s*([A-Z]+\d+)\s*,\s*([A-Z]+\d+)\s*\)$/i
            .exec(f);

    if (sumTwo) {

        const a = parseRef(sumTwo[1]);
        const b = parseRef(sumTwo[2]);

        if (!a || !b) return 0;

        const valueA =
            Number(
                cellText(
                    state.worksheet.getCell(
                        a.row,
                        a.col
                    )
                )
            );

        const valueB =
            Number(
                cellText(
                    state.worksheet.getCell(
                        b.row,
                        b.col
                    )
                )
            );

        return (
            Number.isFinite(valueA)
                ? valueA
                : 0
        ) +
        (
            Number.isFinite(valueB)
                ? valueB
                : 0
        );
    }

    /* --------------------------------------------------------
       SUM(A1,B1,C1)
       -------------------------------------------------------- */

    const sumMany =
        /^SUM\(([^)]+)\)$/i.exec(f);

    if (sumMany) {

        const refs =
            sumMany[1]
                .split(',')
                .map(x => x.trim());

        let total = 0;

        for (const ref of refs) {

            const parsed = parseRef(ref);

            if (!parsed) continue;

            const value =
                Number(
                    cellText(
                        state.worksheet.getCell(
                            parsed.row,
                            parsed.col
                        )
                    )
                );

            if (Number.isFinite(value)) {
                total += value;
            }
        }

        return total;
    }

    return null;
}

function inferredWeekdayLabel(column) {
    const ws = state.worksheet;
    if (!ws || !column) return '';

    const parseDate = value => {
        if (value instanceof Date && !isNaN(value.getTime())) {
            return new Date(value.getFullYear(), value.getMonth(), value.getDate());
        }

        const s = cleanText(value);
        const m = s.match(/^(\d{1,2})[\/.-](\d{1,2})[\/.-](\d{2,4})$/);
        if (!m) return null;

        let year = Number(m[3]);
        if (year < 100) year += 2000;

        const d = new Date(year, Number(m[2]) - 1, Number(m[1]));
        return isNaN(d.getTime()) ? null : d;
    };

    let baseDate = null;

    for (let r = 1; r <= Math.min(8, ws.rowCount) && !baseDate; r++) {
        for (let c = 1; c <= Math.min(8, ws.columnCount); c++) {
            const cell = ws.getCell(r, c);
            baseDate =
                parseDate(cell.value) ||
                parseDate(cellText(cell));

            if (baseDate) break;
        }
    }

    if (!baseDate) return '';

    let dayRow = null;
    let bestCount = 0;

    for (let r = 1; r <= Math.min(12, ws.rowCount); r++) {
        let count = 0;

        for (let c = 1; c <= ws.columnCount; c++) {
            const raw = cleanText(cellText(ws.getCell(r, c)));

            if (/^\d{1,2}$/.test(raw)) {
                const n = Number(raw);
                if (n >= 1 && n <= 31) count++;
            }
        }

        if (count > bestCount) {
            bestCount = count;
            dayRow = r;
        }
    }

    if (!dayRow || bestCount < 3) return '';

    const rawDay = cleanText(cellText(ws.getCell(dayRow, column)));
    if (!/^\d{1,2}$/.test(rawDay)) return '';

    const day = Number(rawDay);
    const d = new Date(
        baseDate.getFullYear(),
        baseDate.getMonth(),
        day
    );

    if (
        d.getFullYear() !== baseDate.getFullYear() ||
        d.getMonth() !== baseDate.getMonth() ||
        d.getDate() !== day
    ) {
        return '';
    }

    return ['D', 'L', 'M', 'M', 'J', 'V', 'S'][d.getDay()];
}

function displayText(cell) {

    // La première ligne de ton planning contient les jours
    // (L, M, M, J, V...). Certaines cellules peuvent être des
    // formules Excel qui renvoient 0/1 dans notre moteur local.
    // On reconstruit alors le jour depuis la vraie date du planning.
    if (cell && cell.row === 1) {
        const inferred = inferredWeekdayLabel(cell.col);
        if (inferred) return inferred;
    }

    const formula = formulaOf(cell);

    if (!formula) {
        return cellText(cell);
    }

    if (state.showFormulas) {
        return formula;
    }

    const result =
        evaluateFormula(
            formula.slice(1)
        );

    return result === null
        ? ''
        : String(result);
}

/* ============================================================
   MODIFICATION CELLULE
   ============================================================ */

function setStateCellValue(cell, raw) {

    if (!cell) return;

    const value =
        String(raw ?? '').trim();

    if (value.startsWith('=')) {

        cell.value = {
            formula:
                normalizeFormula(value)
        };

    } else {

        cell.value =
            value === ''
                ? null
                : value;
    }

    state.dirty = true;

    scheduleLocalSave();

    const saveState = $('saveState');

    if (saveState) {
        saveState.textContent =
            'Modifications en attente d’export';
    }
}

/* ============================================================
   SÉLECTION
   ============================================================ */

function selectCell(td) {

    if (!td || !state.worksheet) return;

    state.selected = td;

    const row =
        Number(td.dataset.row);

    const col =
        Number(td.dataset.col);

    const cell =
        state.worksheet.getCell(
            row,
            col
        );

    const addressEl =
        $('formulaAddress');

    const input =
        $('formulaInput');

    if (addressEl) {
        addressEl.textContent =
            address(row, col);
    }

    if (input) {
        input.value =
            formulaOf(cell) ||
            cellText(cell);
    }

    document
        .querySelectorAll('.excel-selected')
        .forEach(el =>
            el.classList.remove('excel-selected')
        );

    td.classList.add('excel-selected');
}

/* ============================================================
   ÉDITION DES CELLULES
   ============================================================ */

function attachCellEvents(td, cell) {

    td.dataset.row = cell.row;
    td.dataset.col = cell.col;

    td.tabIndex = 0;

    td.addEventListener(
        'click',
        () => {
            selectCell(td);

            // En mode planning normal, un clic sur une cellule
            // ouvre la liste déroulante des activités.
            if (
                !state.excelMode &&
                state.isAdmin &&
                !state.locked &&
                cell.col > 1
            ) {
                openChoice(
                    td,
                    cell.row,
                    cell.col - 1
                );
            }
        }
    );

    td.addEventListener(
        'dblclick',
        () => {

            if (
                !state.isAdmin ||
                state.locked ||
                !state.excelMode
            ) {
                return;
            }

            td.contentEditable = 'true';
            td.classList.add('excel-editing');

            td.focus();

            const range =
                document.createRange();

            range.selectNodeContents(td);

            const selection =
                window.getSelection();

            selection.removeAllRanges();
            selection.addRange(range);
        }
    );

    td.addEventListener(
        'blur',
        () => {

            if (
                !state.isAdmin ||
                state.locked ||
                !state.excelMode
            ) {
                return;
            }

            if (
                !td.classList.contains(
                    'excel-editing'
                )
            ) {
                return;
            }

            setStateCellValue(
                cell,
                td.textContent
            );

            td.classList.remove(
                'excel-editing'
            );
        }
    );
}

/* ============================================================
   RENDU DU TABLEAU
   ============================================================ */

function render() {

    const ws = state.worksheet;

    if (!ws) return;

    document.body.classList.toggle(
        'sheet-two',
        isSecondWorksheet(ws)
    );

    /*
     * IMPORTANT : ne pas recolorer la feuille 2 à l'import/rendu.
     * Elle doit conserver exactement les styles présents dans Excel.
     */

    const table = $('planningTable');

    if (!table) return;

    const head = table.tHead;
    const body = table.tBodies[0];

    head.innerHTML = '';
    body.innerHTML = '';

    const mergedMap =
        getMergedMap(ws);

    /* --------------------------------------------------------
       EN-TÊTE
       -------------------------------------------------------- */

    const headerRow =
        head.insertRow();

    for (
        let col = 1;
        col <= ws.columnCount;
        col++
    ) {

        const merge =
            mergedMap.get(`1:${col}`);

        if (
            merge &&
            merge.start.row === 1 &&
            merge.start.col === col
        ) {

            const th =
                document.createElement('th');

            const cell =
                ws.getCell(1, col);

            th.textContent =
                displayText(cell);

            if (merge.colspan > 1) {
                th.colSpan = merge.colspan;
            }

            if (merge.rowspan > 1) {
                th.rowSpan = merge.rowspan;
            }

            copyStyle(th, cell);

            attachCellEvents(
                th,
                cell
            );

            headerRow.appendChild(th);

            col += merge.colspan - 1;

            continue;
        }

        const th =
            document.createElement('th');

        const cell =
            ws.getCell(1, col);

        th.textContent =
            displayText(cell) ||
            colName(col);

        copyStyle(th, cell);

        attachCellEvents(
            th,
            cell
        );

        headerRow.appendChild(th);
    }

    /* --------------------------------------------------------
       CORPS
       -------------------------------------------------------- */

    for (
        let row = 2;
        row <= ws.rowCount;
        row++
    ) {

        const excelRow =
            ws.getRow(row);

        if (excelRow.hidden) {
            continue;
        }

        const tr =
            body.insertRow();
        tr.dataset.excelRow = String(row);

        for (
            let col = 1;
            col <= ws.columnCount;
            col++
        ) {

            const cell =
                ws.getCell(row, col);

            const td =
                tr.insertCell();

            const merge =
                mergedMap.get(
                    `${row}:${col}`
                );

            if (
                merge &&
                merge.start.row === row &&
                merge.start.col === col
            ) {

                if (merge.colspan > 1) {
                    td.colSpan =
                        merge.colspan;
                }

                if (merge.rowspan > 1) {
                    td.rowSpan =
                        merge.rowspan;
                }
            }

            const renderedCellText =
                cell._plannassAutomated &&
                /^[-+]?\d+(?:[.,]\d+)?$/.test(displayText(cell).trim())
                    ? ''
                    : displayText(cell);

            td.textContent = renderedCellText;
            td.dataset.excelRow = String(row);
            td.dataset.excelCol = String(col);

            td.classList.toggle(
                'empty',
                !clean(td.textContent)
            );

            applyUiActivityColor(td, typeOf(td.textContent));

            if (cell._plannassAutomated) {
                td.classList.add('automated');
            }

            copyStyle(td, cell);

            if (excelRow.height) {
                const rowPx = Math.max(18, Math.round(Number(excelRow.height) * 1.333));
                td.style.height = `${rowPx}px`;
            }

            attachCellEvents(
                td,
                cell
            );

            if (
                merge &&
                merge.start.row === row &&
                merge.start.col === col
            ) {
                col += merge.colspan - 1;
            }
        }
    }

    /* --------------------------------------------------------
       LARGEURS
       -------------------------------------------------------- */

    for (
        let col = 1;
        col <= ws.columnCount;
        col++
    ) {

        const width =
            ws.getColumn(col).width;

        if (!width) continue;

        document
            .querySelectorAll(
                `#planningTable tr>*:nth-child(${col})`
            )
            .forEach(el => {

                const px = Math.max(20, Math.round(Number(width) * 7.2));
                el.style.width = `${px}px`;
                el.style.minWidth = `${px}px`;
                el.style.maxWidth = `${px}px`;
            });
    }

    /* --------------------------------------------------------
       MÉTADONNÉES
       -------------------------------------------------------- */

    if ($('title')) {
        $('title').textContent =
            ws.name;
    }

    const uniqueAssistants =
        new Set();

    for (
        let row = 2;
        row <= ws.rowCount;
        row++
    ) {

        if (ws.getRow(row).hidden) {
            continue;
        }

        const name =
            clean(
                cellText(
                    ws.getCell(row, 1)
                )
            );

        if (name) {
            uniqueAssistants.add(
                name.toLocaleLowerCase(
                    'fr-FR'
                )
            );
        }
    }

    if ($('meta')) {

        $('meta').textContent =
            `${uniqueAssistants.size} assistante` +
            `${uniqueAssistants.size > 1 ? 's' : ''}` +
            ` · ${ws.columnCount} colonnes` +
            ` · ${state.excelMode ? 'mode Excel actif' : 'mode lecture'}` +
            `${state.locked ? ' · verrouillé' : ''}`;
    }

    if ($('stats')) {

        $('stats').textContent =
            `${state.added} attribution` +
            `${state.added > 1 ? 's' : ''}`;
    }

    renderTabs();
}

/* ============================================================
   ONGLETS
   ============================================================ */

function renderTabs() {

    const tabs = $('tabs');

    if (!tabs || !state.workbook) {
        return;
    }

    tabs.innerHTML = '';

    state.workbook.worksheets
        .forEach(ws => {

            const tab =
                document.createElement('button');

            tab.type = 'button';

            tab.className =
                'tab' +
                (
                    ws === state.worksheet
                        ? ' active'
                        : ''
                );

            tab.textContent =
                ws.name;

            tab.onclick = () => {

                state.worksheet = ws;
                state.selected = null;
                state.added = 0;

                render();

                $('tableWrap')?.scrollTo({
                    top: 0,
                    left: 0
                });
            };

            tabs.appendChild(tab);
        });
}

/* ============================================================
   MODE EXCEL
   ============================================================ */

function toggleExcelMode() {

    if (!requireAdmin()) return;

    state.excelMode =
        !state.excelMode;

    document.body.classList.toggle(
        'excel-mode',
        state.excelMode
    );

    render();

    notice(
        state.excelMode
            ? 'Mode Excel activé : double-cliquez sur une cellule pour la modifier.'
            : 'Mode Excel désactivé.',
        'success'
    );
}

/* ============================================================
   FORMULES
   ============================================================ */

function toggleFormulaMode() {

    state.showFormulas =
        !state.showFormulas;

    render();

    notice(
        state.showFormulas
            ? 'Affichage des formules activé.'
            : 'Affichage des résultats activé.',
        'success'
    );
}

function commitFormula() {

    if (
        !requireAdmin() ||
        state.locked ||
        !state.selected
    ) {
        return;
    }

    const row =
        Number(
            state.selected.dataset.row
        );

    const col =
        Number(
            state.selected.dataset.col
        );

    const cell =
        state.worksheet.getCell(
            row,
            col
        );

    const input =
        $('formulaInput');

    if (!input) return;

    setStateCellValue(
        cell,
        input.value
    );

    render();

    const newCell =
        document.querySelector(
            `[data-row="${row}"][data-col="${col}"]`
        );

    if (newCell) {
        selectCell(newCell);
    }
}

/* ============================================================
   COLONNES STATISTIQUES
   ============================================================ */

function findSummaryColumns() {

    const result = {
        renf: null,
        ap: null,
        urg: null,
        apu: null,
        total: null
    };

    const ws = state.worksheet;

    if (!ws) return result;

    for (
        let col = 1;
        col <= ws.columnCount;
        col++
    ) {

        for (
            let row = 1;
            row <= Math.min(8, ws.rowCount);
            row++
        ) {

            const label =
                clean(
                    cellText(
                        ws.getCell(row, col)
                    )
                )
                .toLowerCase()
                .replace(/\./g, '');

            if (
                result.renf === null &&
                /^(renf|renfort)$/.test(label)
            ) {
                result.renf = col;
            }

            if (
                result.ap === null &&
                /^ap$/.test(label)
            ) {
                result.ap = col;
            }

            if (
                result.urg === null &&
                /^urg(ence)?$/.test(label)
            ) {
                result.urg = col;
            }

            if (
                result.apu === null &&
                /^(ap2|ap\+u|ap\+urg|ap et urg)$/.test(label)
            ) {
                result.apu = col;
            }

            if (
                result.total === null &&
                /^(total|total mois|total du mois)$/.test(label)
            ) {
                result.total = col;
            }
        }
    }

    return result;
}
/* ============================================================
   AUTOMATISATION
   ============================================================ */

function syncLegacyEngine(){
    if(!state.workbook || !state.worksheet) return false;
    workbook = state.workbook;
    activeWorksheet = state.worksheet;
    // Ne pas écraser les dates de l'automatisation avec l'ancien
    // moteur findDateColumns(), qui ne sait pas reconstruire 5,6,7...
    // à partir de la date de base 01/10/2026.
    dates = findDateColumns(getWorksheetGrid());
    return !!activeWorksheet;
}

/* ============================================================
   AUTOMATISATION INTELLIGENTE DU PLANNING ASS
   ============================================================ */

const PLANNASS = {
    demiEffectif: 6,

    absence: [
        'absence',
        'abs',
        'congé',
        'conges',
        'congé',
        'cp'
    ],

    formation: [
        'formation',
        'form.'
    ],

    perm: [
        'perm suiv',
        'perm. suiv',
        'perm suivi',
        'permanence suivi'
    ],

    tlt: [
        'tlt'
    ],

    rtt: [
        'rtt'
    ],

    ap: [
        'ap'
    ],

    ap2: [
        'ap2',
        'ap 2',
        'ap après',
        'ap apres'
    ],

    urg: [
        'urg',
        'urg.',
        'urgence'
    ],

    renf: [
        'renf',
        'renf.'
    ],

    indisponible: [
        'pas dispo',
        'pas disponible',
        'indisponible',
        'indispo',
        'neutralisé',
        'neutralise'
    ]
};


/* ------------------------------------------------------------
   TEXTE NORMALISÉ
   ------------------------------------------------------------ */

function planningNormalize(value) {

    return clean(value)
        .toLocaleLowerCase('fr-FR')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/\./g, '')
        .trim();
}


function planningContains(value, list) {

    const text =
        planningNormalize(value);

    return list.some(item =>
        text.includes(
            planningNormalize(item)
        )
    );
}


/* ------------------------------------------------------------
   DÉTECTION DES ACTIVITÉS
   ------------------------------------------------------------ */

function isAbsence(value) {
    return planningContains(
        value,
        PLANNASS.absence
    );
}

function isFormation(value) {
    return planningContains(
        value,
        PLANNASS.formation
    );
}

function isPerm(value) {
    return planningContains(
        value,
        PLANNASS.perm
    );
}

function isTLT(value) {
    return planningContains(
        value,
        PLANNASS.tlt
    );
}

function isRTT(value) {
    return planningContains(
        value,
        PLANNASS.rtt
    );
}

function isAP(value) {
    // AP = uniquement AP matin. AP2 / AP après-midi ne doit JAMAIS
    // être compté comme un AP du matin.
    return typeOf(value) === 'ap';
}

function isAP2(value) {
    return typeOf(value) === 'ap2';
}

function isUrg(value) {
    return planningContains(
        value,
        PLANNASS.urg
    );
}

function isRenf(value) {
    return planningContains(
        value,
        PLANNASS.renf
    );
}

function isUnavailable(value) {
    return planningContains(
        value,
        PLANNASS.indisponible
    );
}


/* ------------------------------------------------------------
   DÉTECTION D'UNE CELLULE OCCUPÉE
   ------------------------------------------------------------ */

function planningCellValue(ws, row, col) {

    return clean(
        cellText(
            ws.getCell(row, col)
        )
    );
}


function planningIsBlank(ws, row, col) {

    return !planningCellValue(
        ws,
        row,
        col
    );
}


/* ------------------------------------------------------------
   DÉTECTION DES DATES
   ------------------------------------------------------------ */

function planningDateFromValue(value) {

    if (value instanceof Date) {
        return new Date(value);
    }

    if (typeof value === 'number') {
        return null;
    }

    const text =
        clean(value);

    if (!text) {
        return null;
    }

    // Un simple numéro de jour (5, 6, 7...) n'est pas une date complète.
    if (!/[\/\.\-]/.test(text)) {
        return null;
    }

    /* Date Excel / JS */

    const date =
        new Date(text);

    if (
        !Number.isNaN(
            date.getTime()
        )
    ) {
        return date;
    }

    /* Formats français :
       01/09
       01/09/2026
       LUN. 01/09
       LUN 01/09
    */

    const match =
        text.match(
            /(\d{1,2})[\/\-](\d{1,2})(?:[\/\-](\d{2,4}))?/
        );

    if (!match) {
        return null;
    }

    const day =
        Number(match[1]);

    const month =
        Number(match[2]) - 1;

    let year =
        match[3]
            ? Number(match[3])
            : new Date().getFullYear();

    if (year < 100) {
        year += 2000;
    }

    const result =
        new Date(
            year,
            month,
            day
        );

    if (
        result.getDate() !== day ||
        result.getMonth() !== month
    ) {
        return null;
    }

    return result;
}

/* ------------------------------------------------------------
   DÉTECTION DES COLONNES DE DATES
   Version robuste pour le planning PlannASS

   Gère notamment :
   - ligne mois / année
   - ligne des numéros de jours : 1 2 3 4 5...
   - dates complètes : 01/09/2026
   - dates partielles : 01/09
   - cellules Date Excel
   - cellules avec formule + résultat
   - mois fusionnés au-dessus des jours
   - plusieurs mois dans le même planning
   ------------------------------------------------------------ */
/* ------------------------------------------------------------
   DÉTECTION DES COLONNES DE DATES
   Version automatisée pour le planning PlannASS

   Gère :
   - vraies dates Excel
   - dates complètes : 01/10/2026
   - dates avec jour : LUN 01/10/2026
   - numéros seuls : 5, 6, 7, 8...
   - mois / année
   - cellules avec formule + résultat
   - validation stricte des dates
   ------------------------------------------------------------ */

function detectPlanningDateColumns(ws) {

    const result = [];
    const seen = new Set();

    if (!ws) return result;

    const maxRows = Math.min(
        Math.max(ws.rowCount, 1),
        20
    );

    const maxCols = ws.columnCount;

    /* --------------------------------------------------------
       OUTILS
       -------------------------------------------------------- */

    const normalize = value => {

        if (value == null) {
            return '';
        }

        let text = String(value)
            .trim()
            .toLowerCase();

        try {
            text = text
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '');
        } catch (e) {}

        return text
            .replace(/\s+/g, ' ')
            .trim();
    };


    const getCellText = cell => {

        if (!cell) {
            return '';
        }

        const value = cell.value;

        if (value == null) {
            return '';
        }

        /* ----------------------------------------------------
           Vraie date Excel
           ---------------------------------------------------- */

        if (value instanceof Date) {

            if (!Number.isNaN(value.getTime())) {

                return value.toLocaleDateString(
                    'fr-FR'
                );
            }

            return '';
        }

        /* ----------------------------------------------------
           Objet ExcelJS
           ---------------------------------------------------- */

        if (
            typeof value === 'object' &&
            value !== null
        ) {

            /* Rich text / texte */
            if (value.text !== undefined) {

                return String(
                    value.text
                ).trim();
            }

            /* RichText ExcelJS */
            if (Array.isArray(value.richText)) {

                return value.richText
                    .map(item => item.text || '')
                    .join('')
                    .trim();
            }

            /* Formule avec résultat */
            if (value.result !== undefined) {

                if (value.result instanceof Date) {

                    return value.result.toLocaleDateString(
                        'fr-FR'
                    );
                }

                return String(
                    value.result
                ).trim();
            }

            if (value.formula !== undefined) {

                return value.result !== undefined
                    ? String(value.result).trim()
                    : '';
            }
        }

        return String(value).trim();
    };


    /* --------------------------------------------------------
       AJOUT D'UNE DATE
       -------------------------------------------------------- */

    const addDate = (col, date) => {

        if (
            !(date instanceof Date) ||
            Number.isNaN(date.getTime())
        ) {
            return;
        }

        /*
         * On normalise à minuit.
         */

        const cleanDate = new Date(
            date.getFullYear(),
            date.getMonth(),
            date.getDate()
        );

        const dateKey =
            `${cleanDate.getFullYear()}-` +
            `${String(
                cleanDate.getMonth() + 1
            ).padStart(2, '0')}-` +
            `${String(
                cleanDate.getDate()
            ).padStart(2, '0')}`;

        const key =
            `${col}|${dateKey}`;

        if (seen.has(key)) {
            return;
        }

        seen.add(key);

        result.push({
            col: col,
            date: cleanDate,
            weekday: cleanDate.getDay(),
            dateKey: dateKey
        });
    };


    /* --------------------------------------------------------
       PARSE DATE COMPLÈTE
       --------------------------------------------------------

       Accepte :

       01/10/2026
       1/10/2026
       01-10-2026
       01.10.2026
       LUN 01/10/2026
       LUN. 01/10/2026

       IMPORTANT :
       On exige ici une année.
       -------------------------------------------------------- */

    const parseCompleteDate = text => {

        if (!text) {
            return null;
        }

        const value = normalize(text);

        const match = value.match(
            /(?:[a-z]{2,10}[.\s]+)?(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{2,4})/
        );

        if (!match) {
            return null;
        }

        const day =
            Number(match[1]);

        const month =
            Number(match[2]) - 1;

        let year =
            Number(match[3]);

        if (year < 100) {
            year += 2000;
        }

        if (
            day < 1 ||
            day > 31 ||
            month < 0 ||
            month > 11
        ) {
            return null;
        }

        const date = new Date(
            year,
            month,
            day
        );

        /*
         * Validation stricte.
         *
         * Exemple :
         * 31/02/2026 => rejeté
         */

        if (
            date.getFullYear() !== year ||
            date.getMonth() !== month ||
            date.getDate() !== day
        ) {
            return null;
        }

        return date;
    };


    /* --------------------------------------------------------
       PARSE NUMÉRO DE JOUR
       --------------------------------------------------------

       Exemples :

       5  -> 05/10/2026
       6  -> 06/10/2026
       7  -> 07/10/2026
       30 -> 30/10/2026

       Le mois et l'année viennent de baseDate.
       -------------------------------------------------------- */

    const parseDayNumber = (text, baseDate) => {

        if (!text) {
            return null;
        }

        const value =
            normalize(text);

        /*
         * Uniquement un nombre seul.
         */

        if (!/^\d{1,2}$/.test(value)) {
            return null;
        }

        const day =
            Number(value);

        if (
            day < 1 ||
            day > 31
        ) {
            return null;
        }

        if (!(baseDate instanceof Date)) {
            return null;
        }

        const year =
            baseDate.getFullYear();

        const month =
            baseDate.getMonth();

        const date =
            new Date(
                year,
                month,
                day
            );

        /*
         * Validation stricte.
         *
         * Exemple :
         * 31 février => rejeté.
         */

        if (
            date.getFullYear() !== year ||
            date.getMonth() !== month ||
            date.getDate() !== day
        ) {
            return null;
        }

        return date;
    };


    /* --------------------------------------------------------
       DÉTECTION MOIS / ANNÉE
       -------------------------------------------------------- */

    const monthNames = {

        janvier: 0,
        jan: 0,

        fevrier: 1,
        fev: 1,

        mars: 2,
        mar: 2,

        avril: 3,
        avr: 3,

        mai: 4,

        juin: 5,
        jun: 5,

        juillet: 6,
        juil: 6,
        jul: 6,

        aout: 7,
        aou: 7,

        septembre: 8,
        sept: 8,
        sep: 8,

        octobre: 9,
        oct: 9,

        novembre: 10,
        nov: 10,

        decembre: 11,
        dec: 11
    };


    const monthInfoByCell =
        new Map();

    let detectedYears = [];


    /* --------------------------------------------------------
       RECHERCHE DES ANNÉES
       -------------------------------------------------------- */

    for (
        let row = 1;
        row <= maxRows;
        row++
    ) {

        for (
            let col = 1;
            col <= maxCols;
            col++
        ) {

            const text =
                normalize(
                    getCellText(
                        ws.getCell(row, col)
                    )
                );

            if (!text) {
                continue;
            }

            const years =
                text.match(
                    /\b20\d{2}\b/g
                );

            if (!years) {
                continue;
            }

            years.forEach(year => {

                const n =
                    Number(year);

                if (
                    n >= 2000 &&
                    n <= 2100 &&
                    !detectedYears.includes(n)
                ) {

                    detectedYears.push(n);
                }
            });
        }
    }


    /*
     * Année par défaut.
     */

    const defaultYear =
        detectedYears.length
            ? detectedYears[0]
            : new Date().getFullYear();


    /* --------------------------------------------------------
       RECHERCHE DES MOIS
       -------------------------------------------------------- */

    for (
        let row = 1;
        row <= maxRows;
        row++
    ) {

        for (
            let col = 1;
            col <= maxCols;
            col++
        ) {

            const text =
                normalize(
                    getCellText(
                        ws.getCell(row, col)
                    )
                );

            if (!text) {
                continue;
            }

            let foundMonth = null;

            for (
                const [
                    monthName,
                    monthNumber
                ]
                of Object.entries(monthNames)
            ) {

                const regex =
                    new RegExp(
                        `\\b${monthName}\\b`,
                        'i'
                    );

                if (regex.test(text)) {

                    foundMonth =
                        monthNumber;

                    break;
                }
            }

            if (foundMonth === null) {
                continue;
            }

            const yearMatch =
                text.match(
                    /\b(20\d{2})\b/
                );

            const year =
                yearMatch
                    ? Number(yearMatch[1])
                    : defaultYear;

            monthInfoByCell.set(
                `${row}:${col}`,
                {
                    row,
                    col,
                    month: foundMonth,
                    year
                }
            );
        }
    }


    /* --------------------------------------------------------
       DÉTECTION DE LA DATE DE BASE
       --------------------------------------------------------

       On cherche une vraie date :

       01/10/2026

       ou une vraie cellule Date Excel.

       Cette date servira ensuite à transformer :

       5
       6
       7
       ...

       en dates complètes.
       -------------------------------------------------------- */

    let baseDate = null;

    for (
        let row = 1;
        row <= maxRows && !baseDate;
        row++
    ) {

        for (
            let col = 1;
            col <= maxCols;
            col++
        ) {

            const cell =
                ws.getCell(
                    row,
                    col
                );

            if (!cell) {
                continue;
            }

            const value =
                cell.value;


            /* ------------------------------------------------
               Vraie date Excel
               ------------------------------------------------ */

            if (
                value instanceof Date &&
                !Number.isNaN(
                    value.getTime()
                )
            ) {

                baseDate =
                    new Date(
                        value.getFullYear(),
                        value.getMonth(),
                        value.getDate()
                    );

                break;
            }


            /* ------------------------------------------------
               Formule avec résultat Date
               ------------------------------------------------ */

            if (
                value &&
                typeof value === 'object' &&
                value.result instanceof Date &&
                !Number.isNaN(
                    value.result.getTime()
                )
            ) {

                baseDate =
                    new Date(
                        value.result.getFullYear(),
                        value.result.getMonth(),
                        value.result.getDate()
                    );

                break;
            }


            /* ------------------------------------------------
               Texte contenant une date complète
               ------------------------------------------------ */

            const text =
                getCellText(cell);

            const date =
                parseCompleteDate(text);

            if (date) {

                baseDate = date;

                break;
            }
        }
    }


    /* --------------------------------------------------------
       DEBUG BASE DATE
       -------------------------------------------------------- */

    console.log(
        'PlannASS — date de base :',
        baseDate
            ? baseDate.toLocaleDateString('fr-FR')
            : null
    );


    /* --------------------------------------------------------
       DÉTECTION DES VRAIES DATES
       --------------------------------------------------------

       On parcourt toutes les colonnes.
       Si une cellule contient directement une date,
       on l'enregistre.
       -------------------------------------------------------- */

    for (
        let col = 2;
        col <= maxCols;
        col++
    ) {

        for (
            let row = 1;
            row <= maxRows;
            row++
        ) {

            const cell =
                ws.getCell(
                    row,
                    col
                );

            if (!cell) {
                continue;
            }

            const value =
                cell.value;


            /* ------------------------------------------------
               Date Excel
               ------------------------------------------------ */

            if (
                value instanceof Date &&
                !Number.isNaN(
                    value.getTime()
                )
            ) {

                addDate(
                    col,
                    value
                );

                break;
            }


            /* ------------------------------------------------
               Formule avec résultat Date
               ------------------------------------------------ */

            if (
                value &&
                typeof value === 'object' &&
                value.result instanceof Date
            ) {

                if (
                    !Number.isNaN(
                        value.result.getTime()
                    )
                ) {

                    addDate(
                        col,
                        value.result
                    );

                    break;
                }
            }


            /* ------------------------------------------------
               Texte
               ------------------------------------------------ */

            const text =
                getCellText(cell);


            /* ------------------------------------------------
               DATE COMPLÈTE
               ------------------------------------------------ */

            let date =
                parseCompleteDate(text);

            if (date) {

                addDate(
                    col,
                    date
                );

                break;
            }


            /* ------------------------------------------------
               NUMÉRO DE JOUR
               ------------------------------------------------

               Exemple :

               5  -> 05/10/2026
               6  -> 06/10/2026
               7  -> 07/10/2026
               ------------------------------------------------ */

            if (baseDate) {

                const numDate =
                    parseDayNumber(
                        text,
                        baseDate
                    );

                if (numDate) {

                    addDate(
                        col,
                        numDate
                    );

                    break;
                }
            }
        }
    }


    /* --------------------------------------------------------
       DÉTECTION DES LIGNES DE JOURS
       --------------------------------------------------------

       Cette partie permet notamment de gérer ton tableau :

       5  6  7  8  9
       12 13 14 15 16
       19 20 21 22 23
       26 27 28 29 30
       -------------------------------------------------------- */

    const dayRows = [];


    for (
        let row = 1;
        row <= maxRows;
        row++
    ) {

        let count = 0;

        for (
            let col = 2;
            col <= maxCols;
            col++
        ) {

            const text =
                normalize(
                    getCellText(
                        ws.getCell(
                            row,
                            col
                        )
                    )
                );

            if (
                !/^\d{1,2}$/.test(text)
            ) {
                continue;
            }

            const day =
                Number(text);

            if (
                day >= 1 &&
                day <= 31
            ) {

                count++;
            }
        }

        /*
         * Une ligne contenant au moins
         * 3 numéros est probablement
         * une ligne de jours.
         */

        if (count >= 3) {

            dayRows.push({
                row,
                count
            });
        }
    }


    /* --------------------------------------------------------
       TRAITEMENT DES LIGNES DE JOURS
       -------------------------------------------------------- */

    dayRows.forEach(dayInfo => {

        const dayRow =
            dayInfo.row;


        for (
            let col = 2;
            col <= maxCols;
            col++
        ) {

            const text =
                getCellText(
                    ws.getCell(
                        dayRow,
                        col
                    )
                );


            /* -----------------------------------------------
               DATE COMPLÈTE
               ----------------------------------------------- */

            let date =
                parseCompleteDate(text);

            if (date) {

                addDate(
                    col,
                    date
                );

                continue;
            }


            /* -----------------------------------------------
               NUMÉRO DE JOUR
               ----------------------------------------------- */

            if (baseDate) {

                const numDate =
                    parseDayNumber(
                        text,
                        baseDate
                    );

                if (numDate) {

                    addDate(
                        col,
                        numDate
                    );

                    continue;
                }
            }
        }
    });


    /* --------------------------------------------------------
       DERNIER SECOURS :
       UTILISER LE MOIS DÉTECTÉ
       --------------------------------------------------------

       Si aucune baseDate n'a été trouvée, mais que le fichier
       contient "octobre 2026", on peut quand même convertir
       5, 6, 7... en dates.

       C'est utile si la cellule 01/10/2026 n'existe pas
       réellement dans le fichier Excel.
       -------------------------------------------------------- */

    if (!baseDate) {

        const months =
            [...monthInfoByCell.values()];

        if (months.length === 1) {

            const info =
                months[0];

            baseDate =
                new Date(
                    Number(info.year),
                    Number(info.month),
                    1
                );

            console.log(
                'PlannASS — baseDate reconstruite depuis le mois :',
                baseDate.toLocaleDateString('fr-FR')
            );
        }
    }


    /* --------------------------------------------------------
       SI UNE BASE DATE A ÉTÉ TROUVÉE TARDIVEMENT
       --------------------------------------------------------

       On repasse sur les lignes de jours.

       Cela permet de récupérer :

       5
       6
       7
       ...

       même lorsque la base date provenait du mois détecté.
       -------------------------------------------------------- */

    if (baseDate) {

        dayRows.forEach(dayInfo => {

            const dayRow =
                dayInfo.row;

            for (
                let col = 2;
                col <= maxCols;
                col++
            ) {

                /*
                 * Vérifie si cette colonne possède déjà
                 * une date.
                 */

                const already =
                    result.some(
                        item =>
                            item.col === col
                    );

                if (already) {
                    continue;
                }

                const text =
                    getCellText(
                        ws.getCell(
                            dayRow,
                            col
                        )
                    );

                const date =
                    parseDayNumber(
                        text,
                        baseDate
                    );

                if (date) {

                    addDate(
                        col,
                        date
                    );
                }
            }
        });
    }


    /* --------------------------------------------------------
       TRI FINAL
       -------------------------------------------------------- */

    result.sort(
        (a, b) =>
            a.col - b.col
    );


    /* --------------------------------------------------------
       DEBUG
       -------------------------------------------------------- */

    console.log(
        'PlannASS — dates détectées :',
        result.map(item => ({
            colonne: item.col,
            date:
                item.date.toLocaleDateString(
                    'fr-FR'
                ),
            jour:
                item.weekday,
            dateKey:
                item.dateKey
        }))
    );


    return result;
}
/* ------------------------------------------------------------
   INFORMATIONS SUR LES ASS
   ------------------------------------------------------------ */

function getPlanningPeople(ws) {

    const people = [];

    for (
        let row = 2;
        row <= ws.rowCount;
        row++
    ) {

        if (
            ws.getRow(row).hidden
        ) {
            continue;
        }

        const name =
            clean(
                cellText(
                    ws.getCell(row, 1)
                )
            );

        if (!name) {
            continue;
        }

        people.push({
            row,
            name,
            key:
                planningNormalize(name),
            assignments: {
                ap: 0,
                ap2: 0,
                urg: 0,
                renf: 0
            }
        });
    }

    return people;
}


/* ------------------------------------------------------------
   HISTORIQUE D'UNE PERSONNE
   ------------------------------------------------------------ */

function planningCountPerson(
    ws,
    person,
    dates
) {

    for (const item of dates) {

        const value =
            planningCellValue(
                ws,
                person.row,
                item.col
            );

        if (isAP(value)) {
            person.assignments.ap++;
        }

        if (isAP2(value)) {
            person.assignments.ap2++;
        }

        // AP2 est normalement sur la ligne après-midi de la même personne.
        const afternoonRow = getAfternoonRow(person.row);
        if (afternoonRow) {
            const afternoonValue = planningCellValue(ws, afternoonRow, item.col);
            if (isAP2(afternoonValue)) {
                person.assignments.ap2++;
            }
        }

        if (isUrg(value)) {
            person.assignments.urg++;
        }

        if (isRenf(value)) {
            person.assignments.renf++;
        }
    }
}


/* ------------------------------------------------------------
   PERSONNE DISPONIBLE POUR UNE DATE
   ------------------------------------------------------------ */

function personAvailable(
    ws,
    person,
    dateInfo
) {

    const value =
        planningCellValue(
            ws,
            person.row,
            dateInfo.col
        );

    /*
     * Une cellule déjà renseignée n'est jamais
     * remplacée par l'automatisation.
     */

    if (value) {
        return false;
    }

    /*
     * On regarde aussi les informations éventuellement
     * placées sur la même journée.
     */

    return true;
}


/* ------------------------------------------------------------
   PERSONNE ABSENTE / FORMATION
   ------------------------------------------------------------ */

function personUnavailableForDay(
    ws,
    person,
    dateInfo
) {

    const value =
        planningCellValue(
            ws,
            person.row,
            dateInfo.col
        );

    if (isAbsence(value)) {
        return true;
    }

    if (isFormation(value)) {
        return true;
    }

    if (isUnavailable(value)) {
        return true;
    }

    return false;
}


/* ------------------------------------------------------------
   PERM SUIV EXISTANTE
   ------------------------------------------------------------ */

function getPermDays(
    ws,
    person,
    dates
) {

    return dates
        .filter(item =>
            isPerm(
                planningCellValue(
                    ws,
                    person.row,
                    item.col
                )
            )
        );
}


/* ------------------------------------------------------------
   DÉTECTION DU JOUR FIXE DE PERM
   ------------------------------------------------------------ */

function detectPermWeekday(
    ws,
    person,
    dates
) {

    const perms =
        getPermDays(
            ws,
            person,
            dates
        );

    if (!perms.length) {
        return null;
    }

    const counts = {};

    perms.forEach(item => {

        counts[item.weekday] =
            (counts[item.weekday] || 0) + 1;
    });

    return Number(
        Object.keys(counts)
            .sort(
                (a, b) =>
                    counts[b] -
                    counts[a]
            )[0]
    );
}


/* ------------------------------------------------------------
   DÉTECTION DU RYTHME TLT
   ------------------------------------------------------------ */

function detectEvery15Days(
    ws,
    person,
    dates,
    detector
) {

    const found =
        dates.filter(item =>
            detector(
                planningCellValue(
                    ws,
                    person.row,
                    item.col
                )
            )
        );

    if (found.length < 2) {
        return null;
    }

    const distances = [];

    for (
        let i = 1;
        i < found.length;
        i++
    ) {

        const diff =
            Math.round(
                (
                    found[i].date -
                    found[i - 1].date
                ) /
                86400000
            );

        distances.push(diff);
    }

    if (!distances.length) {
        return null;
    }

    const average =
        distances.reduce(
            (a, b) => a + b,
            0
        ) /
        distances.length;

    return (
        average >= 12 &&
        average <= 18
    );
}


/* ------------------------------------------------------------
   DÉTECTION RTT HEBDOMADAIRE / 15 JOURS
   ------------------------------------------------------------ */

function detectRTTFrequency(
    ws,
    person,
    dates
) {

    const found =
        dates.filter(item =>
            isRTT(
                planningCellValue(
                    ws,
                    person.row,
                    item.col
                )
            )
        );

    if (found.length < 2) {
        return 'unknown';
    }

    const distances = [];

    for (
        let i = 1;
        i < found.length;
        i++
    ) {

        distances.push(
            Math.round(
                (
                    found[i].date -
                    found[i - 1].date
                ) /
                86400000
            )
        );
    }

    const average =
        distances.reduce(
            (a, b) => a + b,
            0
        ) /
        distances.length;

    if (average <= 9) {
        return 'weekly';
    }

    if (
        average >= 12 &&
        average <= 18
    ) {
        return 'fortnightly';
    }

    return 'unknown';
}


/* ------------------------------------------------------------
   ÉCRITURE AUTOMATIQUE SÉCURISÉE
   ------------------------------------------------------------ */

const PLANNING_AUTOMATED_LABELS = new Set([
    'Perm suiv',
    'TLT',
    'RTT',
    'AP',
    'AP2',
    'Urg.',
    'Renf.'
]);

function planningAssign(
    ws,
    row,
    col,
    value
) {

    /*
     * RÈGLE ABSOLUE :
     * l'automatisation ne peut écrire QUE les libellés du planning.
     * Jamais 0, 1, true, false ou un résultat de formule.
     */
    const label = String(value ?? '').trim();

    if (!PLANNING_AUTOMATED_LABELS.has(label)) {
        console.warn('PlannASS : attribution automatique refusée :', value);
        return false;
    }

    const cell = ws.getCell(row, col);

    /* Ne jamais écraser une saisie Excel existante. */
    if (clean(cellText(cell))) {
        return false;
    }

    cell.value = label;
    cell._plannassAutomated = true;
    cell.fill = {
        type: 'pattern',
        pattern: 'solid',
        fgColor: { argb: 'FFD8B4FE' }
    };
    cell.font = {
        ...(cell.font || {}),
        bold: true,
        color: { argb: 'FF4C1D95' }
    };
    automatedCells.add(`${row}:${col}`);
    state.dirty = true;

    return true;
}

function cleanBadAutomatedPlanningValues(ws, people, dates) {
    let cleaned = 0;

    for (const person of people) {
        for (const dateInfo of dates) {
            const cell = ws.getCell(person.row, dateInfo.col);
            const raw = cellText(cell).trim();
            const key = `${person.row}:${dateInfo.col}`;
            const wasAutomated = cell._plannassAutomated || automatedCells.has(key);

            /*
             * Les 0/1 ne sont jamais des libellés de planning.
             * On les retire donc lorsqu'ils occupent une vraie cellule
             * de planning, y compris lorsqu'ils viennent d'un ancien
             * moteur qui n'avait pas posé le marqueur _plannassAutomated.
             *
             * On ne touche PAS aux formules : elles appartiennent aux
             * statistiques/compteurs et non aux cellules d'affectation.
             */
            const isNumericPlanningValue =
                raw !== '' &&
                /^[-+]?\d+(?:[.,]\d+)?$/.test(raw) &&
                !cell.formula;

            if (isNumericPlanningValue && (wasAutomated || raw === '0' || raw === '1')) {
                cell.value = null;
                cell._plannassAutomated = false;
                automatedCells.delete(key);
                cleaned++;
            }
        }
    }

    if (cleaned) state.dirty = true;
    return cleaned;
}


/* ------------------------------------------------------------
   CHOIX ÉQUITABLE
   ------------------------------------------------------------ */

function chooseBalancedPerson(
    ws,
    people,
    dateInfo,
    type,
    excludedRows = new Set()
) {

    const available =
        people.filter(person => {

            if (
                excludedRows.has(
                    person.row
                )
            ) {
                return false;
            }

            if (
                !personAvailable(
                    ws,
                    person,
                    dateInfo
                )
            ) {
                return false;
            }

            if (
                personUnavailableForDay(
                    ws,
                    person,
                    dateInfo
                )
            ) {
                return false;
            }

            /*
             * Pas d'AP/AP2 le jour de Perm suiv.
             */

            if (
                (
                    type === 'AP' ||
                    type === 'AP2'
                ) &&
                isPerm(
                    planningCellValue(
                        ws,
                        person.row,
                        dateInfo.col
                    )
                )
            ) {
                return false;
            }

            return true;
        });

    if (!available.length) {
        return null;
    }

    /*
     * Équilibrage :
     * 1. moins de missions de ce type
     * 2. moins de missions globales
     * 3. ordre aléatoire léger pour éviter
     *    de toujours donner au même en cas d'égalité.
     */

    const score =
        person => {

            const a = person.assignments;
            const specific =
                type === 'AP' ? a.ap :
                type === 'AP2' ? a.ap2 :
                type === 'Urg.' ? a.urg : a.renf;

            const total = a.ap + a.ap2 + a.urg + a.renf;

            // Lissage mensuel : on évite de remettre une mission
            // à la même personne sur des jours trop rapprochés et
            // on pénalise une personne déjà chargée cette semaine.
            let recent = 0;
            let sameWeek = 0;
            let sameWeekday = 0;
            for (const d of dates) {
                if (d.date >= dateInfo.date) break;
                const v = planningCellValue(ws, person.row, d.col);
                if (!v) continue;
                const t = typeOf(v);
                if (!['ap','ap2','urg','renf'].includes(t)) continue;
                const delta = Math.round((dateInfo.date - d.date) / 86400000);
                if (delta <= 3) recent++;
                if (delta <= 7) sameWeek++;
                if (d.weekday === dateInfo.weekday) sameWeekday++;
            }

            return (
                specific * 1000 +
                total * 100 +
                recent * 80 +
                sameWeek * 20 +
                sameWeekday * 5
            );
        };

    available.sort(
        (a, b) => {

            const difference =
                score(a) -
                score(b);

            if (
                difference !== 0
            ) {
                return difference;
            }

            return (
                a.row -
                b.row
            );
        }
    );

    return available[0];
}


/* ------------------------------------------------------------
   MISE À JOUR DU COMPTEUR
   ------------------------------------------------------------ */

function updatePersonCounter(
    person,
    type
) {

    if (type === 'AP') {
        person.assignments.ap++;
    }

    if (type === 'AP2') {
        person.assignments.ap2++;
    }

    if (type === 'Urg.') {
        person.assignments.urg++;
    }

    if (type === 'Renf.') {
        person.assignments.renf++;
    }
}


/* ------------------------------------------------------------
   APPLICATION DES PERM SUIV
   ------------------------------------------------------------ */

function automatePerm(
    ws,
    people,
    dates
) {

    let count = 0;

    for (const person of people) {

        const weekday =
            detectPermWeekday(
                ws,
                person,
                dates
            );

        /*
         * Si aucune Perm suiv n'existe,
         * on ne devine PAS le jour.
         */

        if (weekday === null) {
            continue;
        }

        for (const dateInfo of dates) {

            if (
                dateInfo.weekday !==
                weekday
            ) {
                continue;
            }

            if (
                !planningIsBlank(
                    ws,
                    person.row,
                    dateInfo.col
                )
            ) {
                continue;
            }

            if (
                personUnavailableForDay(
                    ws,
                    person,
                    dateInfo
                )
            ) {
                continue;
            }

            if (
                planningAssign(
                    ws,
                    person.row,
                    dateInfo.col,
                    'Perm suiv'
                )
            ) {
                count++;
            }
        }
    }

    return count;
}


/* ------------------------------------------------------------
   APPLICATION TLT
   ------------------------------------------------------------ */

function automateTLT(
    ws,
    people,
    dates
) {

    let count = 0;

    for (const person of people) {

        const every15 =
            detectEvery15Days(
                ws,
                person,
                dates,
                isTLT
            );

        if (!every15) {
            continue;
        }

        const existing =
            dates.filter(item =>
                isTLT(
                    planningCellValue(
                        ws,
                        person.row,
                        item.col
                    )
                )
            );

        if (!existing.length) {
            continue;
        }

        const last =
            existing[
                existing.length - 1
            ];

        for (const dateInfo of dates) {

            if (
                dateInfo.date <=
                last.date
            ) {
                continue;
            }

            const days =
                Math.round(
                    (
                        dateInfo.date -
                        last.date
                    ) /
                    86400000
                );

            if (
                days < 12 ||
                days > 18
            ) {
                continue;
            }

            if (
                !planningIsBlank(
                    ws,
                    person.row,
                    dateInfo.col
                )
            ) {
                continue;
            }

            if (
                personUnavailableForDay(
                    ws,
                    person,
                    dateInfo
                )
            ) {
                continue;
            }

            if (
                planningAssign(
                    ws,
                    person.row,
                    dateInfo.col,
                    'TLT'
                )
            ) {
                count++;
                break;
            }
        }
    }

    return count;
}


/* ------------------------------------------------------------
   APPLICATION RTT
   ------------------------------------------------------------ */

function automateRTT(
    ws,
    people,
    dates
) {

    let count = 0;

    for (const person of people) {

        const existing =
            dates.filter(item =>
                isRTT(
                    planningCellValue(
                        ws,
                        person.row,
                        item.col
                    )
                )
            );

        if (!existing.length) {
            continue;
        }

        const frequency =
            detectRTTFrequency(
                ws,
                person,
                dates
            );

        const last =
            existing[
                existing.length - 1
            ];

        const targetDays =
            frequency === 'weekly'
                ? 7
                : frequency === 'fortnightly'
                    ? 14
                    : null;

        if (!targetDays) {
            continue;
        }

        for (const dateInfo of dates) {

            if (
                dateInfo.date <=
                last.date
            ) {
                continue;
            }

            const days =
                Math.round(
                    (
                        dateInfo.date -
                        last.date
                    ) /
                    86400000
                );

            if (
                Math.abs(
                    days -
                    targetDays
                ) > 2
            ) {
                continue;
            }

            if (
                !planningIsBlank(
                    ws,
                    person.row,
                    dateInfo.col
                )
            ) {
                continue;
            }

            if (
                personUnavailableForDay(
                    ws,
                    person,
                    dateInfo
                )
            ) {
                continue;
            }

            if (
                planningAssign(
                    ws,
                    person.row,
                    dateInfo.col,
                    'RTT'
                )
            ) {
                count++;
                break;
            }
        }
    }

    return count;
}


/* ------------------------------------------------------------
   AP MATIN
   ------------------------------------------------------------ */

function automateAP(
    ws,
    people,
    dates
) {

    let count = 0;

    for (const dateInfo of dates) {

        /*
         * Un AP chaque jour.
         */

        const already =
            people.some(person =>
                isAP(
                    planningCellValue(
                        ws,
                        person.row,
                        dateInfo.col
                    )
                )
            );

        if (already) {
            continue;
        }

        /*
         * On exclut les personnes en Perm suiv.
         */

        const excluded =
            new Set();

        people.forEach(person => {

            if (
                isPerm(
                    planningCellValue(
                        ws,
                        person.row,
                        dateInfo.col
                    )
                )
            ) {
                excluded.add(
                    person.row
                );
            }
        });

        const person =
            chooseBalancedPerson(
                ws,
                people,
                dateInfo,
                'AP',
                excluded
            );

        if (!person) {
            continue;
        }

        if (
            planningAssign(
                ws,
                person.row,
                dateInfo.col,
                'AP'
            )
        ) {

            updatePersonCounter(
                person,
                'AP'
            );

            count++;
        }
    }

    return count;
}


/* ------------------------------------------------------------
   AP APRÈS-MIDI
   ------------------------------------------------------------ */

function automateAP2(
    ws,
    people,
    dates
) {

    let count = 0;

    for (const dateInfo of dates) {

        /*
         * Mardi = pas d'AP2.
         * JS :
         * 0 dimanche
         * 1 lundi
         * 2 mardi
         */

        if (
            dateInfo.weekday === 2
        ) {
            continue;
        }

        const already =
            people.some(person => {
                const afternoonRow = getAfternoonRow(person.row);
                return (
                    isAP2(
                        planningCellValue(
                            ws,
                            afternoonRow || person.row,
                            dateInfo.col
                        )
                    ) ||
                    // Compatibilité avec un ancien planning où AP2 aurait
                    // exceptionnellement été placé sur la ligne principale.
                    isAP2(
                        planningCellValue(
                            ws,
                            person.row,
                            dateInfo.col
                        )
                    )
                );
            });

        if (already) {
            continue;
        }

        const excluded =
            new Set();

        people.forEach(person => {

            if (
                isPerm(
                    planningCellValue(
                        ws,
                        person.row,
                        dateInfo.col
                    )
                )
            ) {
                excluded.add(
                    person.row
                );
            }
        });

        const person =
            chooseBalancedPerson(
                ws,
                people,
                dateInfo,
                'AP2',
                excluded
            );

        if (!person) {
            continue;
        }

        const targetRow = getAfternoonRow(person.row);
        if (!targetRow) {
            continue;
        }

        if (
            planningAssign(
                ws,
                targetRow,
                dateInfo.col,
                'AP2'
            )
        ) {

            updatePersonCounter(
                person,
                'AP2'
            );

            count++;
        }
    }

    return count;
}


/* ------------------------------------------------------------
   URGENCES
   ------------------------------------------------------------ */

function automateUrgences(
    ws,
    people,
    dates
) {

    let count = 0;

    for (const dateInfo of dates) {

        const already =
            people.some(person =>
                isUrg(
                    planningCellValue(
                        ws,
                        person.row,
                        dateInfo.col
                    )
                )
            );

        if (already) {
            continue;
        }

        const person =
            chooseBalancedPerson(
                ws,
                people,
                dateInfo,
                'Urg.'
            );

        if (!person) {
            continue;
        }

        if (
            planningAssign(
                ws,
                person.row,
                dateInfo.col,
                'Urg.'
            )
        ) {

            updatePersonCounter(
                person,
                'Urg.'
            );

            count++;
        }
    }

    return count;
}


/* ------------------------------------------------------------
   RENFORTS
   ------------------------------------------------------------ */

function automateRenforts(
    ws,
    people,
    dates
) {

    let count = 0;

    for (const dateInfo of dates) {

        const already =
            people.some(person =>
                isRenf(
                    planningCellValue(
                        ws,
                        person.row,
                        dateInfo.col
                    )
                )
            );

        if (already) {
            continue;
        }

        const person =
            chooseBalancedPerson(
                ws,
                people,
                dateInfo,
                'Renf.'
            );

        if (!person) {
            continue;
        }

        if (
            planningAssign(
                ws,
                person.row,
                dateInfo.col,
                'Renf.'
            )
        ) {

            updatePersonCounter(
                person,
                'Renf.'
            );

            count++;
        }
    }

    return count;
}


/* ------------------------------------------------------------
   CALCUL DES EFFECTIFS
   ------------------------------------------------------------ */

function calculateDailyStaff(
    ws,
    people,
    dates
) {

    const alerts = [];

    for (const dateInfo of dates) {

        let present = 0;
        let absent = 0;
        let formations = 0;
        let unavailable = 0;

        people.forEach(person => {

            const value =
                planningCellValue(
                    ws,
                    person.row,
                    dateInfo.col
                );

            if (
                isAbsence(value)
            ) {
                absent++;
                return;
            }

            /*
             * FORMATION :
             * elle est indisponible mais NE COMPTE PAS
             * comme une absence.
             */

            if (
                isFormation(value)
            ) {
                formations++;
                return;
            }

            if (
                isUnavailable(value)
            ) {
                unavailable++;
                return;
            }

            present++;
        });

        if (
            present < PLANNASS.demiEffectif
        ) {

            alerts.push({
                date: dateInfo.date,
                col: dateInfo.col,
                present,
                absent,
                formations,
                unavailable
            });
        }
    }

    return alerts;
}


/* ------------------------------------------------------------
   COLORATION ABSENCE / FORMATION
   ------------------------------------------------------------ */

function applyPlanningColors(ws) {

    for (
        let row = 2;
        row <= ws.rowCount;
        row++
    ) {

        for (
            let col = 2;
            col <= ws.columnCount;
            col++
        ) {

            const cell =
                ws.getCell(
                    row,
                    col
                );

            const value =
                planningNormalize(
                    cellText(cell)
                );

            if (!value) {
                continue;
            }

            /*
             * JAUNE = ABSENCE
             */

            if (
                isAbsence(value)
            ) {

                cell.fill = {
                    type: 'pattern',
                    pattern: 'solid',
                    fgColor: {
                        argb: 'FFFFFF00'
                    }
                };

                cell.font = {
                    ...(cell.font || {}),
                    bold: true,
                    color: {
                        argb: 'FF705600'
                    }
                };

                continue;
            }

            /*
             * ORANGE = FORMATION
             *
             * Elle est volontairement séparée
             * de l'absence.
             */

            if (
                isFormation(value)
            ) {

                cell.fill = {
                    type: 'pattern',
                    pattern: 'solid',
                    fgColor: {
                        argb: 'FFFFD59A'
                    }
                };

                cell.font = {
                    ...(cell.font || {}),
                    bold: true,
                    color: {
                        argb: 'FF8A4F00'
                    }
                };

                continue;
            }

            /*
             * PAS DISPO
             */

            if (
                isUnavailable(value)
            ) {

                cell.fill = {
                    type: 'pattern',
                    pattern: 'solid',
                    fgColor: {
                        argb: 'FFE5E7EB'
                    }
                };

                cell.font = {
                    ...(cell.font || {}),
                    bold: true,
                    color: {
                        argb: 'FF59636E'
                    }
                };
            }
        }
    }
}


/* ------------------------------------------------------------
   ALERTES DEMI-EFFECTIF
   ------------------------------------------------------------ */

function showStaffAlerts(alerts) {

    if (!alerts.length) {

        notice(
            `✅ Demi-effectif respecté : au moins ${PLANNASS.demiEffectif} ASS présentes chaque jour.`,
            'success'
        );

        return;
    }

    const first =
        alerts[0];

    const date =
        first.date.toLocaleDateString(
            'fr-FR'
        );

    notice(
        `⚠️ Demi-effectif non atteint le ${date} : ${first.present} présente${first.present > 1 ? 's' : ''} / ${PLANNASS.demiEffectif} nécessaires.`,
        'error'
    );
}


/* ------------------------------------------------------------
   STATISTIQUES PAR PERSONNE
   ------------------------------------------------------------ */

function calculatePlanningStats(
    ws,
    people,
    dates
) {

    const totals = {
        ap: 0,
        ap2: 0,
        urg: 0,
        renf: 0,
        absence: 0,
        formation: 0
    };

    people.forEach(person => {

        dates.forEach(dateInfo => {

            const value =
                planningCellValue(
                    ws,
                    person.row,
                    dateInfo.col
                );

            if (isAP(value)) {
                totals.ap++;
            }

            if (isAP2(value)) {
                totals.ap2++;
            }

            if (isUrg(value)) {
                totals.urg++;
            }

            if (isRenf(value)) {
                totals.renf++;
            }

            if (isAbsence(value)) {
                totals.absence++;
            }

            /*
             * IMPORTANT :
             * Formation est séparée.
             */

            if (isFormation(value)) {
                totals.formation++;
            }
        });
    });

    return totals;
}


/* ------------------------------------------------------------
   AUTOMATISATION PRINCIPALE
   ------------------------------------------------------------ */

function automate() {

    if (!requireAdmin() || locked) return;

    if (!state.workbook || !state.worksheet) {
        notice('⚠️ Ouvre d’abord le planning.', 'error');
        return;
    }

    workbook = state.workbook;

    // La feuille 2 est UNIQUEMENT le modèle de référence. Si elle est
    // sélectionnée, on automatise la feuille 1 pour éviter d'écraser le
    // modèle historique.
    const sheet2 = workbook.worksheets[1] || null;
    const ws = (sheet2 && state.worksheet === sheet2)
        ? (workbook.worksheets[0] || null)
        : state.worksheet;

    if (!ws) {
        notice('⚠️ Aucune feuille de planning à automatiser.', 'error');
        return;
    }

    state.worksheet = ws;
    activeWorksheet = ws;

    // Le moteur officiel utilise TOUJOURS la détection de dates moderne.
    // Les colonnes 5, 6, 7... sont reconstruites à partir de 01/10/2026.
    dates = detectPlanningDateColumns(ws);

    if (!dates.length) {
        notice(
            '⚠️ Aucune date détectée. La cellule contenant la date complète doit être au format JJ/MM/AAAA.',
            'error'
        );
        return;
    }

    // autoFill est le moteur équilibré : il apprend Feuil2, respecte
    // les contraintes et répartit les missions avec rotation mensuelle.
    return autoFill(true);
}

/* ============================================================
   DOUBLONS
   ============================================================ */

function consolidate() {

    if (
        !requireAdmin() ||
        state.locked ||
        !state.worksheet
    ) {
        return;
    }

    const ws =
        state.worksheet;

    const firstByName =
        new Map();

    const duplicates = [];

    for (
        let row = 2;
        row <= ws.rowCount;
        row++
    ) {

        const name =
            clean(
                cellText(
                    ws.getCell(row, 1)
                )
            );

        if (!name) continue;

        const key =
            name.toLocaleLowerCase(
                'fr-FR'
            );

        if (!firstByName.has(key)) {

            firstByName.set(
                key,
                row
            );

            continue;
        }

        const first =
            firstByName.get(key);

        for (
            let col = 2;
            col <= ws.columnCount;
            col++
        ) {

            const target =
                ws.getCell(
                    first,
                    col
                );

            const source =
                ws.getCell(
                    row,
                    col
                );

            if (
                !clean(cellText(target)) &&
                clean(cellText(source))
            ) {

                target.value =
                    source.value;

                target.style =
                    JSON.parse(
                        JSON.stringify(
                            source.style || {}
                        )
                    );
            }
        }

        duplicates.push(row);
    }

    /*
     * Suppression du bas vers le haut.
     */
    duplicates
        .sort((a, b) => b - a)
        .forEach(row => {
            ws.spliceRows(row, 1);
        });

    if (duplicates.length) {
        state.dirty = true;
    }

    render();

    notice(
        duplicates.length
            ? `${duplicates.length} doublon${duplicates.length > 1 ? 's' : ''} supprimé${duplicates.length > 1 ? 's' : ''}.`
            : 'Aucun doublon détecté.',
        'success'
    );
}

/* ============================================================
   COPIE DE FEUILLE
   ============================================================ */

function copyWorksheet(source, target) {

    source.eachRow(
        {
            includeEmpty: true
        },
        (sourceRow, rowNumber) => {

            const targetRow =
                target.getRow(
                    rowNumber
                );

            targetRow.height =
                sourceRow.height;

            targetRow.hidden =
                sourceRow.hidden;

            sourceRow.eachCell(
                {
                    includeEmpty: true
                },
                (sourceCell, colNumber) => {

                    const targetCell =
                        targetRow.getCell(
                            colNumber
                        );

                    targetCell.value =
                        sourceCell.value &&
                        typeof sourceCell.value === 'object'
                            ? JSON.parse(
                                JSON.stringify(
                                    sourceCell.value
                                )
                            )
                            : sourceCell.value;

                    targetCell.style =
                        JSON.parse(
                            JSON.stringify(
                                sourceCell.style || {}
                            )
                        );

                    if (sourceCell.numFmt) {
                        targetCell.numFmt =
                            sourceCell.numFmt;
                    }
                }
            );
        }
    );

    for (
        let col = 1;
        col <= source.columnCount;
        col++
    ) {

        target.getColumn(col).width =
            source.getColumn(col).width;

        target.getColumn(col).hidden =
            source.getColumn(col).hidden;
    }

    if (source.model?.merges) {

        for (
            const range of source.model.merges
        ) {

            try {
                target.mergeCells(range);
            } catch (e) {
                /* Fusion déjà existante */
            }
        }
    }

    target.views =
        JSON.parse(
            JSON.stringify(
                source.views || []
            )
        );

    target.pageSetup =
        JSON.parse(
            JSON.stringify(
                source.pageSetup || {}
            )
        );
}

/* ============================================================
   AJOUTER UNE FEUILLE
   ============================================================ */

function addSheet() {

    if (
        !requireAdmin() ||
        !state.workbook
    ) {
        return;
    }

    let name =
        prompt(
            'Nom de la nouvelle feuille :',
            `Feuille ${state.workbook.worksheets.length + 1}`
        );

    name = clean(name);

    if (!name) return;

    if (
        state.workbook.getWorksheet(name)
    ) {

        notice(
            'Une feuille porte déjà ce nom.',
            'error'
        );

        return;
    }

    state.worksheet =
        state.workbook.addWorksheet(
            name
        );

    state.dirty = true;

    render();

    notice(
        `Feuille « ${name} » ajoutée.`,
        'success'
    );
}

/* ============================================================
   RENOMMER LA FEUILLE ACTIVE
   ============================================================ */
function renameActiveSheet(){
    if (!requireAdmin() || locked || !state.workbook || !state.worksheet) return;

    const currentName = state.worksheet.name || 'Feuille';
    const proposed = window.prompt('Nouveau nom de la feuille :', currentName);
    if (proposed === null) return;

    const name = String(proposed).trim();
    if (!name) {
        notice('Le nom de la feuille ne peut pas être vide.', 'error');
        return;
    }
    if (name.length > 31) {
        notice('Un nom de feuille Excel ne peut pas dépasser 31 caractères.', 'error');
        return;
    }
    if (/[\\\/\?\*\[\]:]/.test(name)) {
        notice('Le nom contient un caractère interdit par Excel.', 'error');
        return;
    }
    const existing = state.workbook.getWorksheet(name);
    if (existing && existing !== state.worksheet) {
        notice(`Une feuille « ${name} » existe déjà.`, 'error');
        return;
    }

    const oldName = currentName;
    state.worksheet.name = name;
    activeWorksheet = state.worksheet;
    workbook = state.workbook;
    state.dirty = true;

    renderWorkbook();
    render();
    scheduleLocalSave();
    notice(`✓ Feuille « ${oldName} » renommée en « ${name} ».`, 'success');
}

/* ============================================================
   RENOMMER LE FICHIER EXCEL À L'EXPORT
   ============================================================ */
function renameExportFile(){
    if (!state.workbook) {
        notice('Aucun fichier Excel ouvert.', 'error');
        return;
    }

    const current = (state.exportFileName || state.file?.name || 'planning')
        .replace(/\.(xlsx|xlsm)$/i, '');
    const proposed = window.prompt('Nom du fichier Excel à l’export (sans extension) :', current);
    if (proposed === null) return;

    let name = String(proposed).trim();
    if (!name) {
        notice('Le nom du fichier ne peut pas être vide.', 'error');
        return;
    }
    // Caractères interdits Windows/Excel pour un nom de fichier.
    name = name.replace(/[<>:"/\\|?*]/g, '-').replace(/[. ]+$/, '');
    if (!name) {
        notice('Nom de fichier invalide.', 'error');
        return;
    }

    state.exportFileName = name;
    state.dirty = true;
    if ($('fileName')) $('fileName').textContent = `${name}.xlsx`;
    scheduleLocalSave();
    notice(`✓ Le fichier sera exporté sous « ${name}.xlsx ».`, 'success');
}

/* ============================================================
   DUPLICATION
   ============================================================
   La duplication porte TOUJOURS sur la feuille actuellement sélectionnée.
   Son nom n'a aucune importance : « & », « Octobre », « Feuille 1 », etc.
   ============================================================ */
function duplicateActiveSheet(){

    /*
     * IMPORTANT : le reste de l'application travaille avec state.workbook
     * et state.worksheet. L'ancienne version utilisait les anciennes
     * variables globales workbook / activeWorksheet sans les resynchroniser.
     * Résultat : on pouvait créer une nouvelle feuille mais le rendu se
     * faisait sur une référence vide et la copie apparaissait vide.
     */
    if (
        !requireAdmin() ||
        locked ||
        !state.workbook ||
        !state.worksheet
    ) {
        return;
    }

    workbook = state.workbook;
    activeWorksheet = state.worksheet;

    const source = state.worksheet;
    const base = source.name + ' - copie';

    let name = base;
    let index = 2;

    while (workbook.getWorksheet(name)) {
        name = `${base} ${index++}`;
    }

    // On propose le nom, mais l'utilisateur peut le modifier immédiatement.
    const requestedName = window.prompt(
        `Nom de la copie de « ${source.name} » :`,
        name
    );
    if (requestedName === null) return;

    name = String(requestedName).trim();
    if (!name) {
        notice('Le nom de la copie ne peut pas être vide.', 'error');
        return;
    }
    if (name.length > 31 || /[\\\/\?\*\[\]:]/.test(name)) {
        notice('Nom de feuille invalide : 1 à 31 caractères, sans \/ \ ? * [ ] :', 'error');
        return;
    }
    if (workbook.getWorksheet(name)) {
        notice(`Une feuille « ${name} » existe déjà.`, 'error');
        return;
    }

    const copy = workbook.addWorksheet(name);

    /* ========================================================
       CELLULES + VALEURS + FORMULES + STYLES
       ======================================================== */
    let maxUsedColumn = 0;

    /*
     * NE PAS utiliser eachRow({includeEmpty:true}) / eachCell({includeEmpty:true})
     * ici. Sur certaines feuilles Excel importées, ExcelJS peut reconstruire
     * une ligne avec un cellCount/dimension invalide et produire -Infinity.
     * Le simple getCell(-Infinity) provoque alors :
     *   "-Infinity is out of bounds"
     *
     * On parcourt donc uniquement les lignes/cellules réellement présentes
     * dans les structures internes d'ExcelJS. Cela évite complètement les
     * colonnes fantômes et les dimensions corrompues.
     */
    const sourceRows = Array.isArray(source._rows)
        ? source._rows
        : [];

    sourceRows.forEach((sourceRow, rowIndex) => {
        if (!sourceRow) return;

        const rowNumber = Number(sourceRow.number) || (rowIndex + 1);
        if (!Number.isFinite(rowNumber) || rowNumber < 1) return;

        const targetRow = copy.getRow(rowNumber);

        if (Number.isFinite(Number(sourceRow.height))) {
            targetRow.height = sourceRow.height;
        }
        if (typeof sourceRow.hidden === 'boolean') {
            targetRow.hidden = sourceRow.hidden;
        }
        if (Number.isFinite(Number(sourceRow.outlineLevel))) {
            targetRow.outlineLevel = sourceRow.outlineLevel;
        }

        const sourceCells = Array.isArray(sourceRow._cells)
            ? sourceRow._cells
            : [];

        sourceCells.forEach(sourceCell => {
            if (!sourceCell) return;

            const columnNumber = Number(sourceCell.col);

            if (
                !Number.isFinite(columnNumber) ||
                columnNumber < 1 ||
                columnNumber > 16384
            ) {
                return;
            }

            maxUsedColumn = Math.max(maxUsedColumn, columnNumber);

            const targetCell = targetRow.getCell(columnNumber);

            // Copier la valeur/formule sans partager la référence d'objet.
            const value = sourceCell.value;
            if (value && typeof value === 'object') {
                try {
                    targetCell.value = JSON.parse(JSON.stringify(value));
                } catch (e) {
                    targetCell.value = value;
                }
            } else {
                targetCell.value = value;
            }

            // Copie du style complet uniquement s'il existe réellement.
            if (sourceCell.style) {
                try {
                    targetCell.style = JSON.parse(JSON.stringify(sourceCell.style));
                } catch (e) {}
            }

            if (sourceCell.numFmt) {
                targetCell.numFmt = sourceCell.numFmt;
            }

            if (sourceCell.protection) {
                try {
                    targetCell.protection = JSON.parse(
                        JSON.stringify(sourceCell.protection)
                    );
                } catch (e) {}
            }

            if (sourceCell.alignment) {
                try {
                    targetCell.alignment = JSON.parse(
                        JSON.stringify(sourceCell.alignment)
                    );
                } catch (e) {}
            }

            if (sourceCell.font) {
                try {
                    targetCell.font = JSON.parse(JSON.stringify(sourceCell.font));
                } catch (e) {}
            }

            if (sourceCell.fill) {
                try {
                    targetCell.fill = JSON.parse(JSON.stringify(sourceCell.fill));
                } catch (e) {}
            }

            if (sourceCell.border) {
                try {
                    targetCell.border = JSON.parse(JSON.stringify(sourceCell.border));
                } catch (e) {}
            }
        });
    });

    /* ========================================================
       COLONNES
       ======================================================== */
    // ExcelJS peut retourner une valeur invalide (ex. -Infinity) pour
    // columnCount sur certaines feuilles importées. Ne jamais transmettre
    // cette valeur à getColumn(), sinon ExcelJS lève "-Infinity is out of bounds".
    const maxColumn = Math.min(
        16384,
        Math.max(0, Number.isFinite(maxUsedColumn) ? maxUsedColumn : 0)
    );

    for (let columnNumber = 1; columnNumber <= maxColumn; columnNumber++) {
        let sourceColumn;
        let targetColumn;

        try {
            sourceColumn = source.getColumn(columnNumber);
            targetColumn = copy.getColumn(columnNumber);
        } catch (error) {
            console.warn('Colonne ignorée pendant la duplication :', columnNumber, error);
            continue;
        }

        if (Number.isFinite(Number(sourceColumn.width))) {
            targetColumn.width = sourceColumn.width;
        }
        if (typeof sourceColumn.hidden === 'boolean') {
            targetColumn.hidden = sourceColumn.hidden;
        }
        if (Number.isFinite(Number(sourceColumn.outlineLevel))) {
            targetColumn.outlineLevel = sourceColumn.outlineLevel;
        }

        if (sourceColumn.style) {
            try {
                targetColumn.style = JSON.parse(JSON.stringify(sourceColumn.style));
            } catch (e) {}
        }
    }

    /* ========================================================
       FUSIONS
       ======================================================== */
    (source.model?.merges || []).forEach(range => {
        try {
            copy.mergeCells(range);
        } catch (error) {
            console.warn('Fusion copiée ignorée :', range, error);
        }
    });

    /* ========================================================
       AFFICHAGE / IMPRESSION / EN-TÊTES
       ======================================================== */
    copy.views = JSON.parse(JSON.stringify(source.views || []));
    copy.pageSetup = JSON.parse(JSON.stringify(source.pageSetup || {}));
    copy.headerFooter = JSON.parse(JSON.stringify(source.headerFooter || {}));
    copy.properties = JSON.parse(JSON.stringify(source.properties || {}));

    /*
     * La nouvelle feuille devient réellement la feuille active dans tout
     * le programme, pas uniquement dans l'ancien renderer.
     */
    state.worksheet = copy;
    activeWorksheet = copy;
    workbook = state.workbook;
    state.dirty = true;

    // Recalage complet des références utilisées par les anciens modules.
    dates = [];
    selectedCell = null;
    selectedExcelCell = null;
    mergeStartCell = null;
    mergeEndCell = null;

    renderWorkbook();
    render();
    scheduleLocalSave();

    notice(
        `✓ Feuille « ${source.name} » dupliquée sous « ${name} » avec son contenu.`,
        'success'
    );
}

/* ============================================================
   IMPORTER UNE FEUILLE
   ============================================================ */

function importSheet() {

    if (
        !requireAdmin() ||
        !state.workbook
    ) {
        return;
    }

    const input =
        document.createElement('input');

    input.type = 'file';
    input.accept = '.xlsx,.xlsm';

    input.onchange = async () => {

        const file =
            input.files?.[0];

        if (!file) return;

        try {

            const imported =
                new ExcelJS.Workbook();

            await imported.xlsx.load(
                await file.arrayBuffer()
            );

            const source =
                imported.worksheets[0];

            if (!source) {
                throw new Error(
                    'Aucune feuille trouvée.'
                );
            }

            let name =
                source.name ||
                'Feuille importée';

            let index = 2;

            while (
                state.workbook.getWorksheet(
                    name
                )
            ) {

                name =
                    `${source.name} (${index++})`;
            }

            const target =
                state.workbook.addWorksheet(
                    name
                );

            copyWorksheet(
                source,
                target
            );

            state.worksheet =
                target;

            state.dirty = true;

            render();

            notice(
                `Feuille « ${name} » importée.`,
                'success'
            );

        } catch (error) {

            notice(
                `Import impossible : ${error?.message || error}`,
                'error'
            );
        }
    };

    input.click();
}

/* ============================================================
   VERROUILLAGE
   ============================================================ */

function toggleLock() {

    if (!requireAdmin()) return;

    state.locked =
        !state.locked;

    const lockState = document.getElementById('lockState');
    if (lockState) {
        lockState.textContent =
            state.locked
                ? 'Planning verrouillé'
                : 'Planning déverrouillé';
    }

    render();

    notice(
        state.locked
            ? 'Planning verrouillé.'
            : 'Planning déverrouillé.',
        'success'
    );
}

/* ============================================================
   EXPORT EXCEL
   ============================================================ */

async function download() {

    if (!state.workbook) {

        notice(
            'Aucun fichier Excel ouvert.',
            'error'
        );

        return;
    }

    try {

        notice(
            'Préparation du fichier Excel…'
        );

        if (!state.workbook.calcProperties) {
            state.workbook.calcProperties = {};
        }

        state.workbook.calcProperties.fullCalcOnLoad =
            true;

        state.workbook.calcProperties.forceFullCalc =
            true;

        state.workbook.calcProperties.calcMode =
            'auto';

        const buffer =
            await state.workbook.xlsx.writeBuffer();

        const blob =
            new Blob(
                [buffer],
                {
                    type:
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                }
            );

        const url =
            URL.createObjectURL(blob);

        const link =
            document.createElement('a');

        link.href = url;

        const exportBaseName = (
            state.exportFileName ||
            state.file?.name ||
            'planning'
        ).replace(/\.(xlsx|xlsm)$/i, '');

        link.download = exportBaseName + '_automatise.xlsx';

        document.body.appendChild(link);

        link.click();

        link.remove();

        setTimeout(
            () => URL.revokeObjectURL(url),
            1000
        );

        state.dirty = false;

        if ($('saveState')) {
            $('saveState').textContent =
                'Export Excel terminé';
        }

        notice(
            'Fichier Excel généré avec succès.',
            'success'
        );

    } catch (error) {

        notice(
            `Export impossible : ${error?.message || error}`,
            'error'
        );
    }
}

/* ============================================================
   OUVERTURE DU FICHIER
   ============================================================ */

async function openFile() {

    if (!state.file) return;

    try {

        if (!window.ExcelJS) {
            throw new Error(
                'ExcelJS n’est pas disponible.'
            );
        }

        const workbook =
            new ExcelJS.Workbook();

        await workbook.xlsx.load(
            await state.file.arrayBuffer()
        );

        if (!workbook.worksheets.length) {
            throw new Error(
                'Aucune feuille trouvée.'
            );
        }

        state.workbook =
            workbook;

        state.worksheet =
            workbook.worksheets[0];

        state.added = 0;
        state.dirty = false;
        state.selected = null;

        syncLegacyEngine();

        $('home').style.display =
            'none';

        $('app').style.display =
            'block';

        render();

        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });

        notice(
            `Fichier « ${state.file.name} » ouvert avec succès.`,
            'success'
        );

    } catch (error) {

        notice(
            `Impossible de lire le fichier : ${error?.message || error}`,
            'error'
        );
    }
}

/* ============================================================
   SIDEBAR
   ============================================================ */


/* ============================================================
   AUTOMATISATION GLOBALE — VERSION ROBUSTE
   Cette fonction est volontairement globale : le bouton de la
   barre latérale peut donc toujours l'appeler.
   ============================================================ */
// Le bouton Automatiser utilise le moteur complet ci-dessus.
window.automate = automate;

async function startNewFile(){
    try{
        localStorage.removeItem('planningState');
        localStorage.removeItem(LOCAL_STORAGE_KEY);

        if(window.indexedDB){
            const db = await openLocalWorkbookDb();
            await new Promise((resolve, reject) => {
                const transaction = db.transaction(LOCAL_WORKBOOK_STORE, 'readwrite');
                transaction.objectStore(LOCAL_WORKBOOK_STORE).delete('current');
                transaction.oncomplete = resolve;
                transaction.onerror = () => reject(transaction.error);
            });
            db.close();
        }

        workbook = null;
        activeWorksheet = null;
        state.workbook = null;
        state.worksheet = null;
        state.file = null;
        state.selected = null;
        state.dirty = false;
        dates = [];
        neutralized = new Set();
        automatedCells.clear();

        const fileInput = document.getElementById('file');
        if(fileInput) fileInput.value = '';
        if($('fileName')) $('fileName').textContent = 'Aucun fichier sélectionné';
        if($('open')) $('open').disabled = true;
        $('home').style.display = '';
        $('app').style.display = 'none';
        window.scrollTo({top: 0, behavior: 'smooth'});
        notice('Vous pouvez importer un nouveau planning.', 'success');
    }catch(error){
        notice(`Impossible de préparer un nouveau fichier : ${error?.message || error}`, 'error');
    }
}


function sidebarAction(action) {

    const actions = {

        excel: toggleExcelMode,

        formulas: toggleFormulaMode,

        localSave: saveLocalNow,

        automate: () => {
            // Toujours utiliser le nouveau moteur d'automatisation,
            // celui qui détecte 01/10/2026 puis 5,6,7...30.
            if (typeof window.automate === 'function') {
                window.automate();
            }
        },

        duplicates: consolidate,

        add: addSheet,

        duplicate: duplicateActiveSheet,
        renameSheet: renameActiveSheet,
        renameFile: renameExportFile,

        import: importSheet,

        lock: toggleLock,
        addPerson: addPerson,
        neutralize: neutralizePerson,
        deletePerson: deletePerson,
        reactivate: reactivatePerson,

        download: download,

        new: startNewFile
    };

    if (typeof actions[action] === 'function') {
        try {
            const result = actions[action]();
            // Certaines actions sont asynchrones (sauvegarde/export/import).
            // Les erreurs sont récupérées ici au lieu de laisser le bouton
            // sembler inactif au navigateur.
            if(result && typeof result.catch === 'function'){
                result.catch(error => {
                    console.error('Action PlannASS échouée :', action, error);
                    notice(`Action « ${action} » impossible : ${error?.message || error}`, 'error');
                });
            }
        } catch(error){
            console.error('Action PlannASS échouée :', action, error);
            notice(`Action « ${action} » impossible : ${error?.message || error}`, 'error');
        }
    }
}

/* ============================================================
   FICHIER
   ============================================================ */

const fileInput =
    $('file');

if (fileInput) {

    fileInput.addEventListener(
        'change',
        event => {

            state.file =
                event.target.files?.[0] ||
                null;

            state.exportFileName = state.file?.name || '';

            if ($('fileName')) {

                $('fileName').textContent =
                    state.file?.name ||
                    'Aucun fichier sélectionné';
            }

            if ($('open')) {
                $('open').disabled =
                    !state.file;
            }
        }
    );
}

/* ============================================================
   OUVERTURE
   ============================================================ */

$('open')?.addEventListener(
    'click',
    openFile
);

document.getElementById('prevDay')?.addEventListener('click', previousDay);
document.getElementById('nextDay')?.addEventListener('click', nextDay);
document.getElementById('dateSelect')?.addEventListener('change', event => {
    goToDay(Number(event.target.value));
});

/* ============================================================
   FORMULE BAR
   ============================================================ */

$('formulaInput')?.addEventListener(
    'keydown',
    event => {

        if (event.key === 'Enter') {

            event.preventDefault();

            commitFormula();
        }
    }
);

$('formulaInput')?.addEventListener(
    'blur',
    () => {

        if (
            state.selected &&
            state.isAdmin &&
            !state.locked
        ) {
            commitFormula();
        }
    }
);

/* ============================================================
   DRAG & DROP
   ============================================================ */

const drop =
    $('dropZone');

if (drop) {

    [
        'dragenter',
        'dragover'
    ].forEach(type => {

        drop.addEventListener(
            type,
            event => {

                event.preventDefault();

                drop.classList.add(
                    'dragover'
                );
            }
        );
    });

    [
        'dragleave',
        'drop'
    ].forEach(type => {

        drop.addEventListener(
            type,
            event => {

                event.preventDefault();

                drop.classList.remove(
                    'dragover'
                );
            }
        );
    });

    drop.addEventListener(
        'drop',
        event => {

            const file =
                event.dataTransfer.files?.[0];

            if (!file) return;

            if (
                !/\.(xlsx|xlsm)$/i.test(
                    file.name
                )
            ) {

                notice(
                    'Format non pris en charge. Utilisez .xlsx ou .xlsm.',
                    'error'
                );

                return;
            }

            state.file = file;
            state.exportFileName = file.name || '';

            if ($('fileName')) {
                $('fileName').textContent =
                    file.name;
            }

            if ($('open')) {
                $('open').disabled = false;
            }
        }
    );
}

/* ============================================================
   RACCOURCIS CLAVIER
   ============================================================ */

document.addEventListener(
    'keydown',
    event => {

        if (
            (event.ctrlKey ||
                event.metaKey) &&
            event.key.toLowerCase() === 's'
        ) {

            event.preventDefault();

            if (state.workbook) {
                download();
            }
        }

        if (event.key === 'Escape') {

            document
                .querySelectorAll(
                    '.excel-editing'
                )
                .forEach(
                    element =>
                        element.classList.remove(
                            'excel-editing'
                        )
                );
        }
    }
);

</script>
</body>
</html>

